<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BulkDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private function makeUser(): User
    {
        return User::create([
            'email' => 'bulk_' . Str::random(10) . '@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $permissions = [
            'dashboard-view',
            'user-view',
            'user-delete',
            'voter-view',
            'voter-delete',
            'candidate-view',
            'candidate-delete',
            'role-view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role = Role::findOrCreate('test-bulk-admin', 'web');
        $role->syncPermissions($permissions);

        $this->admin = $this->makeUser();
        $this->admin->assignRole($role);
    }

    public function test_sidebar_shows_voter_manager_and_hides_sb_admin_pro(): void
    {
        $response = $this->actingAs($this->admin)->get(route('app.user.index'));

        $response->assertOk();
        $response->assertSee('Voter Manager');
        $response->assertDontSee('SB Admin Pro');
        $response->assertDontSee('Upgrade to Pro!');
        $response->assertSee('id="sidebarToggle"', false);
    }

    public function test_user_show_renders_user_and_returns_404_for_missing_or_invalid_id(): void
    {
        $this->actingAs($this->admin)
            ->get(route('app.user.show', $this->admin->id))
            ->assertOk()
            ->assertSee($this->admin->email);

        $this->actingAs($this->admin)
            ->get(route('app.user.show', 999999))
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->get('/app/user/not-a-number')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->get('/app/role/999999')
            ->assertNotFound();
    }

    public function test_user_bulk_destroy_deletes_selected_users_and_skips_self(): void
    {
        $userA = $this->makeUser();
        $userB = $this->makeUser();

        $response = $this->actingAs($this->admin)
            ->delete(route('app.user.bulk-destroy'), [
                'ids' => [$this->admin->id, $userA->id, $userB->id],
            ]);

        $response->assertRedirect(route('app.user.index'));
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
        $this->assertDatabaseMissing('users', ['id' => $userA->id]);
        $this->assertDatabaseMissing('users', ['id' => $userB->id]);
    }

    public function test_voter_bulk_destroy_deletes_voters_and_linked_users(): void
    {
        $u1 = $this->makeUser();
        $u2 = $this->makeUser();
        $v1 = Voter::create(['user_id' => $u1->id, 'name' => 'Test Voter 1']);
        $v2 = Voter::create(['user_id' => $u2->id, 'name' => 'Test Voter 2']);

        $response = $this->actingAs($this->admin)
            ->delete(route('app.voter.bulk-destroy'), [
                'ids' => [$v1->id, $v2->id],
            ]);

        $response->assertRedirect(route('app.voter.index'));
        $this->assertDatabaseMissing('voters', ['id' => $v1->id]);
        $this->assertDatabaseMissing('voters', ['id' => $v2->id]);
        $this->assertDatabaseMissing('users', ['id' => $u1->id]);
        $this->assertDatabaseMissing('users', ['id' => $u2->id]);
    }

    public function test_candidate_bulk_destroy_deletes_and_normalizes_sort_order(): void
    {
        $baseOrder = (int) Candidate::max('sort_order');
        $c1 = Candidate::create(['name' => 'Bulk Cand 1', 'sort_order' => $baseOrder + 1]);
        $c2 = Candidate::create(['name' => 'Bulk Cand 2', 'sort_order' => $baseOrder + 2]);
        $c3 = Candidate::create(['name' => 'Bulk Cand 3', 'sort_order' => $baseOrder + 3]);

        $response = $this->actingAs($this->admin)
            ->delete(route('app.candidate.bulk-destroy'), [
                'ids' => [$c1->id, $c2->id],
            ]);

        $response->assertRedirect(route('app.candidate.index'));
        $this->assertDatabaseMissing('candidates', ['id' => $c1->id]);
        $this->assertDatabaseMissing('candidates', ['id' => $c2->id]);
        $this->assertDatabaseHas('candidates', ['id' => $c3->id]);

        $orders = Candidate::orderBy('sort_order')->pluck('sort_order')->all();
        $this->assertSame(range(1, count($orders)), $orders);
    }
}
