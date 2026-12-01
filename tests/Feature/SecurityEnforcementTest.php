<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityEnforcementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_login_page_includes_security_headers_and_turnstile_widget(): void
    {
        config()->set('services.turnstile.enabled', true);
        config()->set('services.turnstile.site_key', '1x00000000000000000000AA');

        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringContainsString('https://challenges.cloudflare.com', $csp);

        $response->assertSee('class="cf-turnstile"', false);
        $response->assertSee('Voter Manager');
        $response->assertSee('id="togglePassword"', false);
        $response->assertSee('name="remember"', false);
        $response->assertDontSee('forgot-password.html');
        $response->assertDontSee('register.html');
    }

    public function test_login_page_supports_indonesian_locale_switch(): void
    {
        $switchResponse = $this->from(route('login'))
            ->get(route('locale.switch', 'id'));

        $switchResponse->assertRedirect(route('login'));
        $switchResponse->assertCookie('app_locale', 'id');

        $response = $this->get(route('login'));
        $response->assertOk();
        $response->assertSee('Masuk ke Akun');
        $response->assertSee('Ingat Saya');
    }

    public function test_authenticated_topbar_and_app_pages_reflect_locale_cookie(): void
    {
        $user = User::create([
            'email' => 'i18n_' . \Illuminate\Support\Str::random(8) . '@example.com',
            'password' => bcrypt('secret123'),
        ]);
        \Spatie\Permission\Models\Permission::findOrCreate('dashboard-view', 'web');
        \Spatie\Permission\Models\Permission::findOrCreate('user-view', 'web');
        $role = \Spatie\Permission\Models\Role::findOrCreate('test-i18n-admin', 'web');
        $role->syncPermissions(['dashboard-view', 'user-view']);
        $user->assignRole($role);

        $dashResponse = $this->actingAs($user)
            ->withCookie('app_locale', 'id')
            ->get(route('app.dashboard'));

        $dashResponse->assertOk();
        $dashResponse->assertSee('Dasbor');
        $dashResponse->assertSee('Keluar');
        $dashResponse->assertSee('Pengguna');
        $dashResponse->assertSee(route('locale.switch', 'en'));
        $dashResponse->assertSee(route('locale.switch', 'id'));

        $userIndex = $this->actingAs($user)
            ->withCookie('app_locale', 'id')
            ->get(route('app.user.index'));

        $userIndex->assertOk();
        $userIndex->assertSee('Pengguna');
    }

    public function test_turnstile_blocks_login_when_verification_fails(): void
    {
        config()->set('services.turnstile.enabled', true);
        config()->set('services.turnstile.secret_key', '1x0000000000000000000000000000000AA');

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
        ]);

        $user = User::create([
            'email' => 'sec_' . Str::random(8) . '@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret123',
            'cf-turnstile-response' => 'invalid-token',
        ]);

        $response->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();
    }

    public function test_login_regenerates_session_when_turnstile_passes_and_logout_invalidates(): void
    {
        config()->set('services.turnstile.enabled', true);
        config()->set('services.turnstile.secret_key', '1x0000000000000000000000000000000AA');

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $user = User::create([
            'email' => 'sec_' . Str::random(8) . '@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->get(route('login'));
        $beforeLoginId = session()->getId();

        $loginResponse = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret123',
            'remember' => '1',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $loginResponse->assertRedirect(route('app.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($beforeLoginId, session()->getId());
        $this->assertNotNull($user->fresh()->remember_token);

        $afterLoginId = session()->getId();
        $logoutResponse = $this->post(route('logout'));

        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($afterLoginId, session()->getId());
    }

    public function test_login_route_throttles_after_five_attempts(): void
    {
        config()->set('services.turnstile.enabled', false);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => 'missing@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post(route('login.store'), [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
