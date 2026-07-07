<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users()
    {
        return response()->json(
            User::select('uuid', 'full_name', 'ci', 'phone', 'email', 'is_blocked', 'blocked_until', 'created_at')
                ->latest()
                ->paginate(10)
        );
    }

    public function block(Request $request, string $uuid)
    {
        $request->validate([
            'is_blocked' => ['required', 'boolean'],
        ]);

        $user = User::where('uuid', $uuid)->firstOrFail();

        $user->update([
            'is_blocked' => $request->is_blocked,
            'blocked_until' => $request->is_blocked ? now()->addMinutes(15) : null,
        ]);

        return response()->json([
            'message' => $request->is_blocked ? 'Usuario bloqueado' : 'Usuario desbloqueado',
            'user' => $user,
        ]);
    }

    public function auditLogs()
    {
        return response()->json(
            AuditLog::with('user:id,full_name,email')
                ->latest()
                ->paginate(10)
        );
    }
}