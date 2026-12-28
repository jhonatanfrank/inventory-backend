<?php

namespace App\Actions\Auth;

use App\Models\User;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class UpdateAuthenticatedUserProfileAction
{
    public function execute(User $user, array $data): array
    {
        $user->password = $data['password'];
        $user->save();
        $user->refresh();

        return [
            'user' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first(),
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'access_token' => JWTAuth::fromUser($user),
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ];
    }
}
