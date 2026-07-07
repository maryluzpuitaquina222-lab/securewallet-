<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function index(Request $request)
    {
        $wallet = $request->user()->wallet;

        return response()->json([
            'uuid' => $wallet->uuid,
            'balance' => $wallet->balance,
        ]);
    }

    public function topup(Request $request)
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:5000'],
        ]);

        return DB::transaction(function () use ($request) {
            $wallet = $request->user()->wallet;

            $wallet->balance = $wallet->balance + $request->amount;
            $wallet->save();

            Transaction::create([
                'uuid' => Str::uuid(),
                'sender_wallet_id' => null,
                'receiver_wallet_id' => $wallet->id,
                'type' => 'TOPUP',
                'amount' => $request->amount,
                'description' => 'Recarga de saldo',
                'status' => 'COMPLETED',
                'result_balance' => $wallet->balance,
            ]);

            AuditLog::create([
                'uuid' => Str::uuid(),
                'user_id' => $request->user()->id,
                'action' => 'TOPUP',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'data' => [
                    'amount' => $request->amount,
                ],
            ]);

            return response()->json([
                'message' => 'Recarga realizada correctamente',
                'balance' => $wallet->balance,
            ]);
        });
    }
}