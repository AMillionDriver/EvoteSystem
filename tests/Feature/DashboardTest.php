<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Candidate;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\Vote;
use App\Models\VoteLog;
use App\Models\Voter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $voterUser;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('dashboard-view', 'web');
        $adminRole = Role::findOrCreate('admin', 'web');
        $adminRole->givePermissionTo('dashboard-view');

        $voterRole = Role::findOrCreate('voter', 'web');
        $voterRole->givePermissionTo('dashboard-view');

        $this->admin = User::create([
            'email' => 'dash_admin_' . Str::random(6) . '@app.com',
            'password' => bcrypt('password'),
        ]);
        $this->admin->assignRole($adminRole);

        $this->voterUser = User::create([
            'email' => 'dash_voter_' . Str::random(6) . '@app.com',
            'password' => bcrypt('password'),
        ]);
        $this->voterUser->assignRole($voterRole);
        Voter::create([
            'user_id' => $this->voterUser->id,
            'name' => 'Dashboard Test Voter',
            'has_voted' => false,
        ]);
    }

    public function test_admin_sees_kpis_charts_presence_and_vote_logs_and_activity_is_tracked(): void
    {
        $candidate = Candidate::create(['name' => 'Test Cand Dash', 'sort_order' => 99]);
        Vote::create(['candidate_id' => $candidate->id]);

        $voter = $this->voterUser->voter;
        $voter->update(['has_voted' => true, 'voted_at' => now()]);
        VoteLog::create([
            'voter_id' => $voter->id,
            'user_id' => $this->voterUser->id,
            'email' => $this->voterUser->email,
            'attempt_count' => 2,
            'status' => 'voted',
            'ip_address' => '103.10.20.30',
            'user_agent' => 'TestBrowser/1.0',
            'device_summary' => 'TestBrowser / OS',
            'fingerprint_hash' => hash('sha256', 'test-fp'),
            'fingerprint_meta' => ['screen' => '1920x1080'],
            'voted_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)->get(route('app.dashboard'));

        $response->assertOk();
        $response->assertSee('id="participationChart"', false);
        $response->assertSee('id="candidateVotesChart"', false);
        $response->assertSee('id="adminPresenceTable"', false);
        $response->assertSee('id="voteLogsTable"', false);
        $response->assertSee('id="systemActivityCard"', false);
        $response->assertSee($this->voterUser->email);
        $response->assertSee('103.10.20.30');

        $this->assertTrue(
            AdminActivityLog::where('user_id', $this->admin->id)
                ->where('route_name', 'app.dashboard')
                ->exists()
        );
    }

    public function test_presence_and_admin_logs_endpoints_enforce_admin_role(): void
    {
        $this->actingAs($this->admin)
            ->getJson(route('app.dashboard.presence'))
            ->assertOk()
            ->assertJsonStructure(['online_count', 'admins']);

        $this->actingAs($this->admin)
            ->getJson(route('app.dashboard.admin-logs', $this->admin->id))
            ->assertOk()
            ->assertJsonStructure(['user' => ['id', 'email'], 'logs']);

        $this->actingAs($this->voterUser)
            ->getJson(route('app.dashboard.presence'))
            ->assertForbidden();

        $this->actingAs($this->voterUser)
            ->getJson(route('app.dashboard.admin-logs', $this->admin->id))
            ->assertForbidden();
    }

    public function test_voter_dashboard_hides_admin_presence_and_audit_logs(): void
    {
        $response = $this->actingAs($this->voterUser)->get(route('app.dashboard'));

        $response->assertOk();
        $response->assertDontSee('id="adminPresenceTable"', false);
        $response->assertDontSee('id="voteLogsTable"', false);
        $response->assertDontSee('id="systemActivityCard"', false);
        $response->assertSee('You have not voted yet.');
    }

    public function test_system_activity_monitor_logs_requests_and_blocks_and_serves_admin_endpoint(): void
    {
        $this->actingAs($this->voterUser)
            ->withHeaders([
                'CF-Connecting-IP' => '203.0.113.55',
                'CF-Ray' => 'ray-test-123',
                'CF-IPCountry' => 'ID',
            ])
            ->get('/app/user')
            ->assertForbidden();

        $this->assertTrue(
            SystemLog::where('path', '/app/user')
                ->where('status_code', 403)
                ->where('category', 'security')
                ->where('ip_address', '203.0.113.55')
                ->where('cf_country', 'ID')
                ->where('cf_status', 'CF-Proxied')
                ->exists()
        );

        $this->actingAs($this->admin)
            ->getJson(route('app.dashboard.system-logs', ['filter' => 'security']))
            ->assertOk()
            ->assertJsonStructure(['stats' => ['total_requests', 'redirects', 'client_errors', 'blocked', 'errors'], 'logs']);

        $this->actingAs($this->voterUser)
            ->getJson(route('app.dashboard.system-logs'))
            ->assertForbidden();
    }
}
