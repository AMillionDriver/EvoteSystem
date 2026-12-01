<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessControlEscalationTest extends TestCase
{
    use DatabaseTransactions;

    private User $voterUser;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('dashboard-view', 'web');
        $voterRole = Role::findOrCreate('voter', 'web');
        $voterRole->syncPermissions(['dashboard-view']);

        $this->voterUser = User::create([
            'email' => 'esc_' . Str::random(8) . '@test.t',
            'password' => bcrypt('12345678'),
        ]);
        $this->voterUser->assignRole($voterRole);
    }

    public function test_voter_can_access_dashboard_only(): void
    {
        $this->actingAs($this->voterUser)
            ->get(route('app.dashboard'))
            ->assertOk();
    }

    public function test_voter_cannot_escalate_privileges_to_admin_endpoints(): void
    {
        $adminEndpoints = [
            ['GET', route('app.user.index')],
            ['GET', route('app.user.create')],
            ['POST', route('app.user.store')],
            ['DELETE', route('app.user.bulk-destroy')],
            ['GET', route('app.voter.index')],
            ['DELETE', route('app.voter.bulk-destroy')],
            ['GET', route('app.candidate.index')],
            ['POST', route('app.candidate.store')],
            ['DELETE', route('app.candidate.bulk-destroy')],
            ['GET', route('app.role.index')],
            ['POST', route('app.role.store')],
        ];

        foreach ($adminEndpoints as [$method, $uri]) {
            $response = $this->actingAs($this->voterUser)->call($method, $uri, [
                'ids' => [1],
                'email' => 'hacker@evil.test',
                'role' => 'admin',
            ]);

            $response->assertForbidden();
        }
    }

    public function test_tampered_session_cookie_is_rejected(): void
    {
        $response = $this->withCookie('laravel_session', base64_encode('{"iv":"fake","value":"tampered","mac":"invalid"}'))
            ->get(route('app.dashboard'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
