<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Http\Resources\Api\UserResource;

class AuthController extends Controller
{
    /**
     * Authenticate user and create token.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string|max:255',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang Anda berikan salah.'],
            ]);
        }

        if (! $user->is_active || ! $user->is_verified) {
            throw ValidationException::withMessages([
                'email' => ['Akun Anda belum aktif atau belum diverifikasi.'],
            ]);
        }

        return [
            'token' => $user->createToken($request->device_name ?: 'internal_api', ['*'], now()->addDays(30))->plainTextToken,
            'user' => new UserResource($user),
        ];
    }

    /**
     * Revoke the current user's token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil keluar.'
        ]);
    }

    /**
     * Get the authenticated user's profile.
     */
    public function me(Request $request)
    {
        return new UserResource($request->user());
    }
}
