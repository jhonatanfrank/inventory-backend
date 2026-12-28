<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProfileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
    }

    public function test_authenticated_user_can_change_password_without_current_password_and_gets_a_new_token(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);
        $oldToken = JWTAuth::fromUser($user);

        $response = $this->withToken($oldToken)
            ->patchJson('/api/auth/profile', [
                'password' => 'New-password1!',
                'password_confirmation' => 'New-password1!',
                'name' => 'Nombre ignorado',
                'email' => 'ignored@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonPath('data.user.email', $user->email);

        $this->assertTrue(password_verify('New-password1!', $user->fresh()->password));
        $newToken = $response->json('data.access_token');
        $this->assertIsString($newToken);

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)
            ->postJson('/api/auth/me')
            ->assertUnauthorized();

        $this->app['auth']->forgetGuards();
        $this->withToken($newToken)
            ->postJson('/api/auth/me')
            ->assertOk();
    }

    public function test_profile_requires_a_confirmed_password_of_at_least_eight_characters(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        $this->withToken($token)
            ->patchJson('/api/auth/profile', [
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->withToken($token)
            ->patchJson('/api/auth/profile', [
                'password' => 'Long-enough1!',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password_confirmation');
    }

    public function test_profile_rejects_passwords_missing_an_uppercase_number_or_symbol(): void
    {
        $user = User::factory()->create();
        $token = JWTAuth::fromUser($user);

        foreach (['lowercase1!', 'Uppercase!', 'Uppercase1'] as $password) {
            $this->withToken($token)
                ->patchJson('/api/auth/profile', [
                    'password' => $password,
                    'password_confirmation' => $password,
                ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('password');
        }
    }
}
