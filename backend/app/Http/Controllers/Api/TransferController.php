<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    public function __construct(private TotpService $totp)
    {
    }

    public function store(Request $request)
    {
        $request->validate([
            'destinatario' => ['required', 'string'],
            'monto' => ['required', 'numeric', 'min:1', 'max:5000'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $idempotencyKey = $request->header('Idempotency-Key');

        if (!$idempotencyKey) {
            return response()->json(['message' => 'El header Idempotency-Key es obligatorio'], 422);
        }

        $sender = $request->user();

        $receiver = User::where('email', $request->destinatario)
            ->orWhere('phone', $request->destinatario)
            ->first();

        if (!$receiver) {
            return response()->json(['message' => 'Destinatario no encontrado'], 404);
        }

        if ($receiver->id === $sender->id) {
            return response()->json(['message' => 'No puedes transferirte a ti mismo'], 422);
        }

        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();

        if ($existing) {
            return response()->json([
                'uuid' => $existing->uuid,
                'estado' => $existing->status,
                'requiere_totp' => $existing->amount > 500,
                'expira_en' => max(0, now()->diffInSeconds($existing->expires_at, false)),
            ], 200);
        }

        $wallet = $sender->wallet;

        if ($wallet->balance < $request->monto) {
            return response()->json(['message' => 'Saldo insuficiente'], 422);
        }

        $transaction = Transaction::create([
            'uuid' => Str::uuid(),
            'sender_wallet_id' => $wallet->id,
            'receiver_wallet_id' => $receiver->wallet->id,
            'type' => 'TRANSFER',
            'amount' => $request->monto,
            'description' => $request->descripcion ?? 'Transferencia',
            'status' => 'PENDING_CONFIRMATION',
            'result_balance' => $wallet->balance,
            'expires_at' => now()->addMinutes(10),
            'idempotency_key' => $idempotencyKey,
        ]);

        AuditLog::create([
            'uuid' => Str::uuid(),
            'user_id' => $sender->id,
            'action' => 'TRANSFER_CREATED',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'data' => [
                'to' => $receiver->email,
                'amount' => $request->monto,
            ],
        ]);

        return response()->json([
            'uuid' => $transaction->uuid,
            'estado' => 'PENDING_CONFIRMATION',
            'destinatario' => $receiver->full_name,
            'monto' => $transaction->amount,
            'requiere_totp' => $transaction->amount > 500,
            'expira_en' => 600,
        ], 201);
    }

    public function confirm(Request $request, string $uuid)
    {
        return DB::transaction(function () use ($request, $uuid) {
            $transaction = Transaction::where('uuid', $uuid)
                ->where('type', 'TRANSFER')
                ->lockForUpdate()
                ->firstOrFail();

            $senderWallet = $request->user()->wallet()->lockForUpdate()->first();

            if ($transaction->sender_wallet_id !== $senderWallet->id) {
                return response()->json(['message' => 'No autorizado'], 403);
            }

            if ($transaction->status === 'COMPLETED') {
                return response()->json([
                    'message' => 'La transferencia ya fue confirmada',
                    'balance' => $senderWallet->balance,
                ]);
            }

            if ($transaction->status === 'EXPIRED') {
                return response()->json([
                    'message' => 'La transferencia ya expiró'
                ], 422);
            }

            if ($transaction->expires_at && now()->greaterThan($transaction->expires_at)) {
                $transaction->update(['status' => 'EXPIRED']);

                return response()->json([
                    'message' => 'La transferencia expiró'
                ], 422);
            }

            if ($transaction->amount > 500) {
                if (!$request->filled('totp_code')) {
                    return response()->json([
                        'message' => 'Se requiere código TOTP para montos mayores a 500 Bs'
                    ], 422);
                }

                if (!$request->user()->mfa_enabled || !$this->totp->verify($request->user()->totp_secret, $request->totp_code)) {
                    return response()->json([
                        'message' => 'Código TOTP inválido'
                    ], 422);
                }
            }

            $receiverWallet = \App\Models\Wallet::where('id', $transaction->receiver_wallet_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($senderWallet->balance < $transaction->amount) {
                return response()->json(['message' => 'Saldo insuficiente'], 422);
            }

            $senderWallet->balance -= $transaction->amount;
            $senderWallet->save();

            $receiverWallet->balance += $transaction->amount;
            $receiverWallet->save();

            $transaction->update([
                'status' => 'COMPLETED',
                'result_balance' => $senderWallet->balance,
            ]);

            Transaction::create([
                'uuid' => Str::uuid(),
                'sender_wallet_id' => $senderWallet->id,
                'receiver_wallet_id' => $receiverWallet->id,
                'type' => 'RECEIVE',
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'status' => 'COMPLETED',
                'result_balance' => $receiverWallet->balance,
            ]);

            AuditLog::create([
                'uuid' => Str::uuid(),
                'user_id' => $request->user()->id,
                'action' => 'TRANSFER_CONFIRMED',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'data' => [
                    'transaction_uuid' => $transaction->uuid,
                    'amount' => $transaction->amount,
                ],
            ]);

            return response()->json([
                'message' => 'Transferencia confirmada correctamente',
                'transaction_uuid' => $transaction->uuid,
                'balance' => $senderWallet->balance,
            ]);
        });
    }

    public function history(Request $request)
    {
        $wallet = $request->user()->wallet;

        $transactions = Transaction::where(function ($query) use ($wallet) {
            $query->where('sender_wallet_id', $wallet->id)
                ->orWhere('receiver_wallet_id', $wallet->id);
        })
            ->latest()
            ->paginate(10);

        return response()->json($transactions);
    }
}