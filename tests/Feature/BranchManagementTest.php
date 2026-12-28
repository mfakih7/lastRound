<?php

namespace Tests\Feature;

use App\Enums\ClientPackageStatus;
use App\Models\Branch;
use App\Models\Client;
use App\Models\ClientPackage;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_deactivate_branch(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.branches.store'), ['name' => 'Downtown', 'phone' => '01 234 567', 'address' => 'Main St', 'is_active' => '1'])
            ->assertRedirect();

        $branch = Branch::query()->where('name', 'Downtown')->firstOrFail();
        $this->assertTrue($branch->is_active);

        $this->actingAs($admin)
            ->put(route('admin.branches.update', $branch), ['name' => 'Downtown Gym', 'is_active' => '1'])
            ->assertRedirect(route('admin.branches.show', $branch));
        $this->assertSame('Downtown Gym', $branch->fresh()->name);

        $this->actingAs($admin)->post(route('admin.branches.deactivate', $branch));
        $this->assertFalse($branch->fresh()->is_active);

        $this->actingAs($admin)->get(route('admin.branches.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Downtown Gym');

        $this->actingAs($admin)
            ->post(route('admin.branches.store'), ['name' => 'Downtown Gym'])
            ->assertSessionHasErrors('name');
    }

    public function test_branch_pages_and_forms_render(): void
    {
        $admin = User::factory()->admin()->withProfile()->create();
        $coach = User::factory()->coach()->withProfile()->create();
        $branch = Branch::factory()->create(['name' => 'East Side']);
        $coach->branches()->attach($branch);
        $client = Client::factory()->create(['preferred_branch_id' => $branch->id]);
        $session = TrainingSession::factory()->create(['client_id' => $client->id, 'coach_user_id' => $coach->id, 'branch_id' => $branch->id]);

        $this->actingAs($admin)->get(route('admin.branches.create'))->assertOk();

        foreach ([
            route('admin.branches.show', $branch),
            route('admin.branches.edit', $branch),
            route('admin.clients.create'),
            route('admin.clients.show', $client),
            route('admin.clients.edit', $client),
            route('admin.coaches.create'),
            route('admin.coaches.edit', $coach),
            route('admin.schedule.sessions.show', $session),
            route('admin.schedule.sessions.edit', $session),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertSee('East Side');
        }
    }

    public function test_linked_branch_cannot_be_deleted_but_unused_one_can(): void
    {
        $admin = User::factory()->admin()->create();
        $linked = Branch::factory()->create();
        $unused = Branch::factory()->create();
        Client::factory()->create(['preferred_branch_id' => $linked->id]);

        $this->actingAs($admin)->delete(route('admin.branches.destroy', $linked))->assertSessionHas('error');
        $this->assertModelExists($linked);

        $this->actingAs($admin)->delete(route('admin.branches.destroy', $unused))->assertRedirect(route('admin.branches.index'));
        $this->assertModelMissing($unused);
    }

    public function test_coach_cannot_access_branch_routes(): void
    {
        $coach = User::factory()->coach()->withProfile()->create();
        $branch = Branch::factory()->create();

        $this->actingAs($coach)->get(route('admin.branches.index'))->assertForbidden();
        $this->actingAs($coach)->post(route('admin.branches.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($coach)->post(route('admin.branches.deactivate', $branch))->assertForbidden();
    }

    public function test_client_preferred_branch_is_optional_validated_and_filterable(): void
    {
        $admin = User::factory()->admin()->create();
        $branch = Branch::factory()->create(['name' => 'North']);
        $inactive = Branch::factory()->inactive()->create();
        $payload = ['full_name' => 'Branch Client', 'phone' => '123', 'status' => 'active'];

        $this->actingAs($admin)->post(route('admin.clients.store'), $payload + ['preferred_branch_id' => $inactive->id])
            ->assertSessionHasErrors('preferred_branch_id');

        $this->actingAs($admin)->post(route('admin.clients.store'), $payload + ['preferred_branch_id' => $branch->id])
            ->assertRedirect();
        $client = Client::query()->where('full_name', 'Branch Client')->firstOrFail();
        $this->assertSame($branch->id, $client->preferred_branch_id);

        Client::factory()->create(['full_name' => 'No Branch Client']);

        $this->actingAs($admin)->get(route('admin.clients.index', ['branch_id' => $branch->id]))
            ->assertSee('Branch Client')
            ->assertDontSee('No Branch Client');

        // A branch deactivated later stays valid for the client that already has it.
        $branch->update(['is_active' => false]);
        $this->actingAs($admin)->put(route('admin.clients.update', $client), $payload + ['preferred_branch_id' => $branch->id])
            ->assertSessionHasNoErrors();
    }

    public function test_coach_can_be_assigned_to_multiple_branches(): void
    {
        $admin = User::factory()->admin()->create();
        [$a, $b] = Branch::factory()->count(2)->create();

        $this->actingAs($admin)->post(route('admin.coaches.store'), [
            'name' => 'Branch Coach',
            'username' => 'branchcoach',
            'password' => 'Secret-pass-123',
            'password_confirmation' => 'Secret-pass-123',
            'is_active' => '1',
            'is_available' => '1',
            'branch_ids' => [$a->id, $b->id],
        ])->assertRedirect();

        $coach = User::query()->where('username', 'branchcoach')->firstOrFail();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $coach->branches()->pluck('branches.id')->all());

        $this->actingAs($admin)->get(route('admin.coaches.index', ['branch_id' => $a->id]))->assertSee('Branch Coach');
        $this->actingAs($admin)->get(route('admin.coaches.show', $coach))->assertOk()->assertSee($a->name);

        $this->actingAs($admin)->put(route('admin.coaches.update', $coach), [
            'name' => 'Branch Coach',
            'username' => 'branchcoach',
            'is_active' => '1',
            'is_available' => '1',
        ])->assertRedirect();

        $this->assertSame(0, $coach->branches()->count());
    }

    public function test_private_session_branch_is_optional_preselected_and_filterable(): void
    {
        $admin = User::factory()->admin()->withProfile()->create();
        $coach = User::factory()->coach()->withProfile()->create();
        $branch = Branch::factory()->create(['name' => 'South Gym']);
        $client = Client::factory()->create(['preferred_branch_id' => $branch->id]);
        ClientPackage::factory()->for($client)->create(['status' => ClientPackageStatus::Active]);

        $this->actingAs($admin)
            ->get(route('admin.schedule.sessions.create', ['client_id' => $client->id]))
            ->assertOk()
            ->assertSee('<option value="'.$branch->id.'" selected', false);

        $base = [
            'client_id' => $client->id,
            'coach_user_id' => $coach->id,
            'session_date' => today()->addDay()->toDateString(),
            'start_time' => '18:00',
            'end_time' => '19:00',
        ];

        $this->actingAs($admin)->post(route('admin.schedule.sessions.store'), $base + ['branch_id' => $branch->id])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.schedule.sessions.store'), array_merge($base, ['start_time' => '20:00', 'end_time' => '21:00']))->assertRedirect();

        $withBranch = TrainingSession::query()->where('start_time', '18:00:00')->firstOrFail();
        $withoutBranch = TrainingSession::query()->where('start_time', '20:00:00')->firstOrFail();
        $this->assertSame($branch->id, $withBranch->branch_id);
        $this->assertNull($withoutBranch->branch_id);

        $this->actingAs($admin)
            ->get(route('admin.schedule.index', ['date' => $base['session_date'], 'branch_id' => $branch->id]))
            ->assertSee('18:00')
            ->assertDontSee('20:00 – 21:00');

        // Clearing the branch on edit is allowed.
        $this->actingAs($admin)->put(route('admin.schedule.sessions.update', $withBranch), $base + ['status' => 'pending', 'branch_id' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($withBranch->fresh()->branch_id);

        $inactive = Branch::factory()->inactive()->create();
        $this->actingAs($admin)->put(route('admin.schedule.sessions.update', $withBranch), $base + ['status' => 'pending', 'branch_id' => $inactive->id])
            ->assertSessionHasErrors('branch_id');
    }

    public function test_reset_demo_data_removes_branches(): void
    {
        User::factory()->admin()->create();
        Branch::factory()->create();

        $this->artisan('lastround:reset-demo-data', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('branches', 0);
    }
}
