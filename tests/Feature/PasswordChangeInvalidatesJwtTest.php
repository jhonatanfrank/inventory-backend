<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class PasswordChangeInvalidatesJwtTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_password_change_invalidates_old_tokens_but_allows_new_tokens(): void
    {
        $user = User::factory()->create();
        $oldToken = JWTAuth::fromUser($user);

        $this->withToken($oldToken)
            ->postJson('/api/auth/me')
            ->assertOk();

        $user->password = 'new-password';
        $user->save();

        $this->app['auth']->forgetGuards();

        $this->withToken($oldToken)
            ->postJson('/api/auth/me')
            ->assertUnauthorized();

        $newToken = JWTAuth::fromUser($user->fresh());

        $this->app['auth']->forgetGuards();

        $this->withToken($newToken)
            ->postJson('/api/auth/me')
            ->assertOk();
    }
}
