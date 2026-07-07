<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use App\Services\TotpService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);

        $totp = new TotpService();

        // --- ADMIN ---
        $admin = User::firstOrCreate(
            ['email' => 'admin@test.com'],
            [
                'uuid' => Str::uuid(),
                'full_name' => 'Administrador',
                'ci' => '99999999',
                'phone' => '79999999',
                'password' => Hash::make('Admin123@45'),
            ]
        );
        $admin->assignRole('ADMIN');
        Wallet::firstOrCreate(['user_id' => $admin->id], ['uuid' => Str::uuid(), 'balance' => 0]);

        // --- USER 1 (sin MFA, saldo inicial para poder probar transferencias) ---
        $user1 = User::firstOrCreate(
            ['email' => 'user1@test.com'],
            [
                'uuid' => Str::uuid(),
                'full_name' => 'Usuario Uno',
                'ci' => '11111111',
                'phone' => '71111111',
                'password' => Hash::make('User123@45'),
            ]
        );
        $user1->assignRole('USER');
        Wallet::firstOrCreate(['user_id' => $user1->id], ['uuid' => Str::uuid(), 'balance' => 1000]);

        // --- USER 2 (con MFA de prueba activado, secreto fijo para poder cargarlo a mano) ---
        $mfaSecret = 'JBSWY3DPEHPK3PXP'; // secreto de prueba fijo, cargable manualmente en Google Authenticator
        $user2 = User::firstOrCreate(
            ['email' => 'user2@test.com'],
            [
                'uuid' => Str::uuid(),
                'full_name' => 'Usuario Dos',
                'ci' => '22222222',
                'phone' => '72222222',
                'password' => Hash::make('User223@45'),
                'totp_secret' => $mfaSecret,
                'mfa_enabled' => true,
            ]
        );
        $user2->assignRole('USER');
        Wallet::firstOrCreate(['user_id' => $user2->id], ['uuid' => Str::uuid(), 'balance' => 1000]);

        $this->command?->info('Seed listo. user2@test.com tiene MFA activo con secreto: '.$mfaSecret);
        $this->command?->info('Cargalo manualmente en Google Authenticator (Ingresar clave de configuracion, tipo basado en tiempo).');
    }
}
