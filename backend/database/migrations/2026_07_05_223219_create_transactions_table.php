<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {

            $table->id();

            // UUID público
            $table->uuid('uuid')->unique();

            // Billeteras
            $table->foreignId('sender_wallet_id')
                ->nullable()
                ->constrained('wallets')
                ->nullOnDelete();

            $table->foreignId('receiver_wallet_id')
                ->nullable()
                ->constrained('wallets')
                ->nullOnDelete();

            // Tipo de movimiento
            $table->enum('type', [
                'TOPUP',
                'TRANSFER',
                'RECEIVE'
            ]);

            // Monto
            $table->decimal('amount', 12, 2);

            // Descripción
            $table->string('description')->nullable();

            // Estado de la transacción
            $table->enum('status', [
                'PENDING_CONFIRMATION',
                'COMPLETED',
                'CANCELLED',
                'EXPIRED'
            ])->default('PENDING_CONFIRMATION');

            // Saldo resultante
            $table->decimal('result_balance', 12, 2)->default(0);

            // Fecha de expiración de la confirmación
            $table->timestamp('expires_at')->nullable();

            // Clave de idempotencia
            $table->string('idempotency_key')->nullable()->unique();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};