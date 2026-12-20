<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = User::query()->whereRaw('LOWER(email) = ?', [$credentials['email']])->first();

        if (! $user || ! $user->isStaff() || ! Hash::check($credentials['password'], $user->password)) {
            return $this->noStore(response()->json([
                'status' => 'error',
                'code' => 'unauthenticated',
                'message' => 'Autentikasi diperlukan atau kredensial tidak valid.',
            ], 401));
        }

        $expiresAt = now()->addMinutes(max(1, (int) config('sanctum.expiration', 480)));
        $token = $user->createToken('catalog-iq-staff', ['staff:access'], $expiresAt);

        return $this->noStore(response()->json([
            'status' => 'success',
            'data' => [
                'access_token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $expiresAt->toISOString(),
                'user' => UserResource::make($user)->resolve($request),
            ],
        ]));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->noStore(response()->json([
            'status' => 'success',
            'data' => UserResource::make($request->user())->resolve($request),
        ]));
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }

        if (! $token->delete()) {
            return $this->noStore(response()->json([
                'status' => 'error',
                'code' => 'token_revocation_failed',
                'message' => 'Token tidak dapat dicabut. Silakan coba kembali.',
            ], 500));
        }

        return $this->noStore(response()->json([
            'status' => 'success',
            'data' => ['message' => 'Berhasil logout.'],
        ]));
    }

    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response
            ->header('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache');
    }
}
