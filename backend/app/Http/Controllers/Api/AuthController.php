<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\AuditLog;
use App\Models\RefreshToken;
use App\Models\User;
use App\Models\Wallet;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;
    private const ACCESS_TOKEN_MINUTES = 15;
    private const REFRESH_TOKEN_DAYS = 30;

    public function __construct(private TotpService $totp)
    {
    }

    public function register(RegisterRequest $request)
    {
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->validated(),
                'uuid' => Str::uuid(),
            ]);

            $user->assignRole('USER');

            Wallet::create([
                'uuid' => Str::uuid(),
                'user_id' => $user->id,
                'balance' => 0,
            ]);

            return $user;
        });

        $this->audit($user->id, 'REGISTER', $request, ['email' => $user->email]);

        return response()->json([
            'message' => 'Usuario registrado correctamente',
            'user' => [
                'uuid' => $user->uuid,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        // RF-02: cuenta bloqueada temporalmente
        if ($user && $user->is_blocked && $user->blocked_until && now()->lessThan($user->blocked_until)) {
            return response()->json([
                'message' => 'Cuenta bloqueada temporalmente. Intenta de nuevo mas tarde.',
            ], 423);
        }

        // Si el bloqueo temporal ya expiro, se libera automaticamente
        if ($user && $user->is_blocked && $user->blocked_until && now()->greaterThanOrEqualTo($user->blocked_until)) {
            $user->update(['is_blocked' => false, 'blocked_until' => null, 'failed_attempts' => 0]);
        }

        if (!$user || !Hash::check($request->password, $user->password)) {
            if ($user) {
                $this->registerFailedAttempt($user);
            }

            $this->audit($user?->id, 'LOGIN_FAILED', $request, ['email' => $request->email]);

            return response()->json(['message' => 'Credenciales incorrectas'], 401);
        }

        // Login/password correctos: resetea contador de fallos
        $user->update(['failed_attempts' => 0]);

        // RF-03: si el usuario tiene MFA activo, no se emite token todavia.
        if ($user->mfa_enabled) {
            $ticket = Str::uuid()->toString();

            cache()->put("mfa_ticket:{$ticket}", $user->id, now()->addMinutes(5));

            $this->audit($user->id, 'LOGIN_MFA_PENDING', $request, ['email' => $user->email]);

            return response()->json([
                'message' => 'Se requiere codigo TOTP',
                'mfa_required' => true,
                'mfa_ticket' => $ticket,
                'expira_en' => 300,
            ]);
        }

        return $this->issueTokens($user, $request);
    }

    /**
     * RF-03 / endpoint: POST /auth/mfa/verify
     * Recibe el mfa_ticket emitido por login() + el codigo TOTP, y si es valido
     * emite los tokens finales.
     */
    public function mfaVerify(Request $request)
    {
        $request->validate([
            'mfa_ticket' => ['required', 'string'],
            'totp_code' => ['required', 'string'],
        ]);

        $userId = cache()->get("mfa_ticket:{$request->mfa_ticket}");

        if (!$userId) {
            return response()->json(['message' => 'Ticket invalido o expirado'], 422);
        }

        $user = User::findOrFail($userId);

        if (!$this->totp->verify($user->totp_secret, $request->totp_code)) {
            $this->audit($user->id, 'MFA_VERIFY_FAILED', $request);
            return response()->json(['message' => 'Codigo TOTP invalido'], 422);
        }

        cache()->forget("mfa_ticket:{$request->mfa_ticket}");

        return $this->issueTokens($user, $request);
    }

    /**
     * RF-03 / endpoint: POST /auth/mfa/enable
     * Genera un secreto TOTP nuevo (aun no activo) y la URI para el QR.
     */
    public function mfaEnable(Request $request)
    {
        $user = $request->user();
        $secret = $this->totp->generateSecret();

        // Se guarda el secreto pero mfa_enabled sigue en false hasta /auth/mfa/confirm
        $user->update(['totp_secret' => $secret]);

        return response()->json([
            'secret' => $secret,
            'otpauth_uri' => $this->totp->getOtpAuthUri($secret, $user->email),
        ]);
    }

    /**
     * Confirma la activacion de MFA verificando un primer codigo TOTP valido.
     */
    public function mfaConfirm(Request $request)
    {
        $request->validate(['totp_code' => ['required', 'string']]);

        $user = $request->user();

        if (!$user->totp_secret || !$this->totp->verify($user->totp_secret, $request->totp_code)) {
            return response()->json(['message' => 'Codigo TOTP invalido'], 422);
        }

        $user->update(['mfa_enabled' => true]);

        $this->audit($user->id, 'MFA_ENABLED', $request);

        return response()->json(['message' => 'MFA activado correctamente']);
    }

    /**
     * RS-07: rota el refresh token y detecta reuso (revoca toda la familia).
     */
    public function refresh(Request $request)
    {
        $request->validate(['refresh_token' => ['required', 'string']]);

        $hash = hash('sha256', $request->refresh_token);
        $stored = RefreshToken::where('token_hash', $hash)->first();

        if (!$stored) {
            return response()->json(['message' => 'Refresh token invalido'], 401);
        }

        if ($stored->revoked) {
            // Reuso detectado: se revoca toda la familia de tokens (posible robo de token)
            RefreshToken::where('family_id', $stored->family_id)->update(['revoked' => true]);
            $this->audit($stored->user_id, 'REFRESH_TOKEN_REUSE_DETECTED', $request);

            return response()->json(['message' => 'Sesion invalidada por seguridad, vuelve a iniciar sesion'], 401);
        }

        if (now()->greaterThan($stored->expires_at)) {
            return response()->json(['message' => 'Refresh token expirado'], 401);
        }

        $user = User::findOrFail($stored->user_id);

        DB::transaction(function () use ($stored) {
            $stored->update(['revoked' => true]);
        });

        return $this->issueTokens($user, $request, $stored->family_id);
    }

    public function logout(Request $request)
    {
        $user = $request->user();

        $user->currentAccessToken()->delete();
        RefreshToken::where('user_id', $user->id)->update(['revoked' => true]);

        $this->audit($user->id, 'LOGOUT', $request);

        return response()->json(['message' => 'Sesion cerrada correctamente']);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => [
                'uuid' => $request->user()->uuid,
                'full_name' => $request->user()->full_name,
                'ci' => $request->user()->ci,
                'phone' => $request->user()->phone,
                'email' => $request->user()->email,
                'mfa_enabled' => $request->user()->mfa_enabled,
                'roles' => $request->user()->getRoleNames(),
            ],
        ]);
    }

    private function registerFailedAttempt(User $user): void
    {
        $attempts = $user->failed_attempts + 1;

        $payload = ['failed_attempts' => $attempts];

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $payload['is_blocked'] = true;
            $payload['blocked_until'] = now()->addMinutes(self::LOCK_MINUTES);
            $payload['failed_attempts'] = 0;
        }

        $user->update($payload);
    }

    private function issueTokens(User $user, Request $request, ?string $familyId = null)
    {
        // Access token de vida corta (Sanctum), expiracion controlada via config('sanctum.expiration')
        $accessToken = $user->createToken(
            'securewallet-token',
            ['*'],
            now()->addMinutes(self::ACCESS_TOKEN_MINUTES)
        )->plainTextToken;

        $familyId = $familyId ?? Str::uuid()->toString();
        $plainRefreshToken = Str::random(64);

        RefreshToken::create([
            'uuid' => Str::uuid(),
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $plainRefreshToken),
            'family_id' => $familyId,
            'revoked' => false,
            'expires_at' => now()->addDays(self::REFRESH_TOKEN_DAYS),
        ]);

        $this->audit($user->id, 'LOGIN_SUCCESS', $request, ['email' => $user->email]);

        return response()->json([
            'message' => 'Inicio de sesion correcto',
            'access_token' => $accessToken,
            'refresh_token' => $plainRefreshToken,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_TOKEN_MINUTES * 60,
            'user' => [
                'uuid' => $user->uuid,
                'full_name' => $user->full_name,
                'email' => $user->email,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    private function audit(?int $userId, string $action, Request $request, array $data = []): void
    {
        AuditLog::create([
            'uuid' => Str::uuid(),
            'user_id' => $userId,
            'action' => $action,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'data' => $data,
        ]);
    }
}
