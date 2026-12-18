<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureVisaBotAdmin;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class VisaBotAdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $rawEmail = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');

        if ($rawEmail === '' || $password === '') {
            return response()->json([
                'status'  => false,
                'message' => 'Email dan password wajib diisi.',
            ], 422);
        }

        // Read-only email alias normalization (NEVER mutates or overwrites any password)
        $aliasMap = [
            'moch.yasin.alhidayah.id@gmail.com' => 'yasin@namiroh.com',
        ];
        $lookupEmail = isset($aliasMap[$rawEmail]) ? $aliasMap[$rawEmail] : $rawEmail;

        $user = User::whereRaw('LOWER(email) = ?', [$lookupEmail])->first();
        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'status'  => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if (!EnsureVisaBotAdmin::isAuthorizedUser($user)) {
            return response()->json([
                'status'  => false,
                'message' => 'Akun ini tidak memiliki hak akses Admin Visa Bot (khusus Owner, IT, Tim Visa, & CS).',
            ], 403);
        }

        $expiredAt = Carbon::now()->addHours(12);
        $token = $user->createToken('visa_bot_admin', ['*'], $expiredAt)->plainTextToken;
        $roles = EnsureVisaBotAdmin::getUserRoleNames($user);

        return response()->json([
            'status'       => true,
            'message'      => 'Login berhasil.',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'expires_at'   => $expiredAt->toDateTimeString(),
            'user'         => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'ket_role' => $user->ket_role,
                'roles'    => $roles,
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'status' => true,
            'user'   => [
                'id'       => $user->id,
                'name'     => $user->name,
                'email'    => $user->email,
                'ket_role' => $user->ket_role,
                'roles'    => EnsureVisaBotAdmin::getUserRoleNames($user),
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }
        return response()->json([
            'status'  => true,
            'message' => 'Logout berhasil.',
        ]);
    }
}
