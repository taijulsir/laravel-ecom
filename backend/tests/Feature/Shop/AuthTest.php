<?php

namespace Tests\Feature\Shop;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $cookies = [];

    public function test_session_flow_is_csrf_protected_from_registration_to_logout(): void
    {
        config(['session.driver' => 'file']);
        $this->app['env'] = 'local';
        $payload = ['name' => 'Jane', 'email' => 'Jane@Example.com', 'password' => 'secret123', 'password_confirmation' => 'secret123'];

        $this->browse('GET', '/sanctum/csrf-cookie')->assertNoContent();

        $this->browse('POST', '/api/v1/auth/register', $payload, csrf: false)
            ->assertStatus(419)->assertJsonPath('code', 'csrf_mismatch');
        $this->assertDatabaseCount('users', 0);

        $anonymousSession = $this->cookies[config('session.cookie')];

        $this->browse('POST', '/api/v1/auth/register', $payload)
            ->assertCreated()->assertJsonPath('data.email', 'jane@example.com')->assertJsonPath('data.roles', []);
        $this->assertNotSame($anonymousSession, $this->cookies[config('session.cookie')]);

        $this->browse('GET', '/api/v1/auth/me')->assertOk()->assertJsonPath('data.name', 'Jane');
        $this->browse('POST', '/api/v1/auth/logout')->assertNoContent();
        $this->browse('GET', '/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');

        $this->browse('POST', '/api/v1/auth/login', ['email' => 'jane@example.com', 'password' => 'secret123'])->assertOk();
        $this->browse('GET', '/api/v1/auth/me')->assertOk();
    }

    public function test_login_rejects_bad_credentials_and_deactivated_accounts(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-password1'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $user->is_active = false;
        $user->save();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password1'])
            ->assertForbidden();
        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        $payload = ['email' => 'victim@example.com', 'password' => 'guess-again1'];

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/v1/auth/login', $payload)->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', $payload)
            ->assertTooManyRequests()->assertJsonPath('code', 'too_many_requests');
    }

    public function test_requests_outside_the_storefront_origin_cannot_start_a_session(): void
    {
        $user = User::factory()->create();

        $this->withHeader('Origin', 'https://attacker.example')
            ->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password1'])
            ->assertForbidden();
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create();
        $new = ['password' => 'another456', 'password_confirmation' => 'another456'];

        $this->actingAs($user)->putJson('/api/v1/profile/password', $new + ['current_password' => 'nope12345'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->actingAs($user)->putJson('/api/v1/profile/password', $new + ['current_password' => 'password1'])
            ->assertNoContent();
        $this->assertTrue(Hash::check('another456', $user->refresh()->password));
    }

    public function test_profile_update_cannot_take_another_users_email_or_escalate(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->patchJson('/api/v1/profile', ['email' => $other->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->actingAs($user)->patchJson('/api/v1/profile', ['name' => 'New Name', 'is_active' => false, 'roles' => ['Super Admin']])
            ->assertOk()->assertJsonPath('data.name', 'New Name')->assertJsonPath('data.roles', []);
        $this->assertTrue($user->refresh()->is_active);
    }

    // Behaves like a browser: only cookies carry over from one request to the next.
    private function browse(string $method, string $uri, array $data = [], bool $csrf = true): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->app['session']->forgetDrivers();

        $headers = $csrf && isset($this->cookies['XSRF-TOKEN']) ? ['X-XSRF-TOKEN' => $this->cookies['XSRF-TOKEN']] : [];
        $this->flushHeaders()->withHeader('Origin', 'http://localhost:5173');
        $this->withCredentials()->withUnencryptedCookies($this->cookies);

        $response = $this->json($method, $uri, $data, $headers);

        foreach ($response->headers->getCookies() as $cookie) {
            $this->cookies[$cookie->getName()] = (string) $cookie->getValue();
        }

        return $response;
    }
}
