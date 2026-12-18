<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnsureVisaBotAdmin
{
    public static function getUserRoleNames($user)
    {
        if (!$user || !isset($user->id)) {
            return [];
        }
        try {
            return DB::table('role_users')
                ->join('master_role_users', 'role_users.role_id', '=', 'master_role_users.id')
                ->where('role_users.user_id', $user->id)
                ->pluck('master_role_users.nama_role')
                ->map(function ($r) {
                    return strtolower(trim((string) $r));
                })
                ->unique()
                ->values()
                ->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function isAuthorizedUser($user)
    {
        if (!$user) {
            return false;
        }

        $email = strtolower(trim((string) ($user->email ?? '')));
        $ketRole = strtolower(trim((string) ($user->ket_role ?? '')));

        $allowedEmails = [
            'yasin@namiroh.com',
            'owner@avcgroupindonesia.com',
            'raiza@namiroh.com',
            'raiza.rifqi@gmail.com',
            'hikmah@mail.com',
        ];
        if (in_array($email, $allowedEmails, true)) {
            return true;
        }

        // Allow Owner, IT, Visa division, and CS Umum based on ket_role
        if ($ketRole !== '' && preg_match('/\b(owner|it|visa|cs|admin)\b/i', $ketRole)) {
            return true;
        }

        // Check RBAC roles in role_users -> master_role_users
        $roles = self::getUserRoleNames($user);
        foreach ($roles as $role) {
            if (in_array($role, ['owner', 'it', 'cs', 'visa', 'visa-admin', 'keuangan-visa', 'admin', 'superadmin'], true)) {
                return true;
            }
            if (strpos($role, 'visa') !== false || strpos($role, 'owner') !== false || preg_match('/\bcs\b/', $role)) {
                return true;
            }
        }

        return false;
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        if (!self::isAuthorizedUser($user)) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak. Panel ini khusus untuk Owner, IT, Tim Visa, dan CS.',
            ], 403);
        }

        return $next($request);
    }
}
