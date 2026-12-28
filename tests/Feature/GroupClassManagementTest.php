<?php

namespace Tests\Feature;

use App\Enums\ClassSessionStatus;
use App\Exceptions\SchedulingException;
use App\Models\Branch;
use App\Models\ClassSession;
use App\Models\Client;
use App\Models\GroupClass;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\DemoDataResetService;
use App\Services\GroupClassService;
use App\Services\TrainingSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupClassManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $coach;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->withProfile()->create();
        $this->coach = User::factory()->coach()->withProfile()->create();
        $this->branch = Branch::factory()->create();
        $this->coach->branches()->attach($this->branch);
    }

    /**
     * A class meeting tomorrow, 18:00–19:00, with sessions generated.
     */
    protected function makeClass(array $attributes = []): GroupClass
    {
        $tomorrow = today()->addDay();

        return app(GroupClassService::class)->save(null, array_merge([
            'name' => 'Pad Work',
            'branch_id' => $this->branch->id,
            'coach_user_id' => $this->coach->id,
            'capacity' => null,
            'starts_on' => today()->toDateString(),
            'ends_on' => null,
            'description' => null,
            'is_active' => true,
            'schedules' => [$tomorrow->isoWeekday() => ['start_time' => '18:00', 'end_time' => '19:00']],
        ], $attributes));
    }

    protected function tomorrowSession(GroupClass $class): ClassSession
    {
        return $class->classSessions()->whereDate('session_date', today()->addDay())->firstOrFail();
    }

    public function test_admin_creates_class_with_weekly_days_and_sessions_are_generated(): void
    {
        $weekday = today()->addDay()->isoWeekday();

        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'name' => 'Sparring Club',
            'branch_id' => $this->branch->id,
            'coach_user_id' => $this->coach->id,
            'capacity' => 10,
            'starts_on' => today()->toDateString(),
            'is_active' => '1',
            'days' => [
                $weekday => ['enabled' => '1', 'start_time' => '18:00', 'end_time' => '19:30'],
                ($weekday % 7) + 1 => ['enabled' => '1', 'start_time' => '07:00', 'end_time' => '08:00'],
            ],
        ])->assertRedirect();

        $class = GroupClass::query()->where('name', 'Sparring Club')->firstOrFail();
        $this->assertCount(2, $class->schedules);
        $this->assertGreaterThanOrEqual(16, $class->classSessions()->count());

        foreach (['index', 'show', 'edit'] as $page) {
            $this->actingAs($this->admin)
                ->get(route('admin.classes.'.$page, $page === 'index' ? [] : $class))
                ->assertOk();
        }
        $this->actingAs($this->admin)->get(route('admin.classes.create'))->assertOk();

        // Sessions are paginated; actions live in the shared dropdown.
        $this->actingAs($this->admin)->get(route('admin.classes.show', $class))
            ->assertSee('sessions_page=2', false)
            ->assertSee('Change coach')
            ->assertSee('Enroll client');
        $this->actingAs($this->admin)->get(route('admin.classes.show', [$class, 'sessions_page' => 2]))->assertOk();
    }

    public function test_coach_must_belong_to_class_branch_and_times_are_validated(): void
    {
        $outsider = User::factory()->coach()->withProfile()->create();
        $weekday = today()->addDay()->isoWeekday();

        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'name' => 'Wrong Coach',
            'branch_id' => $this->branch->id,
            'coach_user_id' => $outsider->id,
            'starts_on' => today()->toDateString(),
            'days' => [$weekday => ['enabled' => '1', 'start_time' => '18:00', 'end_time' => '19:00']],
        ])->assertSessionHasErrors('coach_user_id');

        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'name' => 'Bad Times',
            'branch_id' => $this->branch->id,
            'coach_user_id' => $this->coach->id,
            'starts_on' => today()->toDateString(),
            'days' => [$weekday => ['enabled' => '1', 'start_time' => '19:00', 'end_time' => '18:00']],
        ])->assertSessionHasErrors();

        $this->assertDatabaseCount('group_classes', 0);
    }

    public function test_enrollment_withdrawal_and_capacity(): void
    {
        $class = $this->makeClass(['capacity' => 1]);
        [$first, $second] = Client::factory()->count(2)->create();

        $this->actingAs($this->admin)
            ->post(route('admin.classes.enrollments.store', $class), ['client_id' => $first->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('admin.classes.enrollments.store', $class), ['client_id' => $second->id])
            ->assertSessionHasErrors('client_id');

        $enrollment = $class->enrollments()->firstOrFail();
        $this->actingAs($this->admin)->post(route('admin.classes.enrollments.withdraw', [$class, $enrollment]));
        $this->assertFalse($enrollment->fresh()->isActive());

        $this->actingAs($this->admin)
            ->post(route('admin.classes.enrollments.store', $class), ['client_id' => $second->id])
            ->assertSessionHasNoErrors();

        // A client can join several classes.
        $other = $this->makeClass(['name' => 'Morning', 'schedules' => [today()->addDay()->isoWeekday() => ['start_time' => '07:00', 'end_time' => '08:00']]]);
        app(GroupClassService::class)->enroll($other, $second);
        $this->assertSame(2, $second->classEnrollments()->count());
    }

    public function test_conflicts_between_classes_and_private_sessions_are_prevented(): void
    {
        $class = $this->makeClass();
        $client = Client::factory()->create();
        app(GroupClassService::class)->enroll($class, $client);
        $date = today()->addDay()->toDateString();
        $sessions = app(TrainingSessionService::class);

        // Private session for the enrolled client during class time.
        try {
            $sessions->assertNoClientOverlap($client->id, $date, '18:30', '19:30');
            $this->fail('Client conflict not detected.');
        } catch (SchedulingException $e) {
            $this->assertSame('client_id', $e->field);
        }

        // Private session for the class coach during class time.
        $this->expectException(SchedulingException::class);
        $sessions->assertNoCoachOverlap($this->coach->id, $date, '18:00', '19:00');
    }

    public function test_class_cannot_be_enrolled_or_scheduled_over_private_sessions(): void
    {
        $client = Client::factory()->create();
        $date = today()->addDay()->toDateString();
        TrainingSession::factory()->create([
            'client_id' => $client->id,
            'coach_user_id' => User::factory()->coach()->create()->id,
            'session_date' => $date,
            'start_time' => '18:00:00',
            'end_time' => '19:00:00',
        ]);

        $class = $this->makeClass();

        $this->actingAs($this->admin)
            ->post(route('admin.classes.enrollments.store', $class), ['client_id' => $client->id])
            ->assertSessionHasErrors('client_id');

        // Coach busy with a private session: a new class at that time is rejected.
        TrainingSession::factory()->create([
            'coach_user_id' => $this->coach->id,
            'session_date' => $date,
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
        ]);

        $this->expectException(SchedulingException::class);
        $this->makeClass(['name' => 'Early', 'schedules' => [today()->addDay()->isoWeekday() => ['start_time' => '07:30', 'end_time' => '08:30']]]);
    }

    public function test_session_cancel_restore_and_substitute_coach(): void
    {
        $class = $this->makeClass();
        $occurrence = $this->tomorrowSession($class);
        $substitute = User::factory()->coach()->withProfile()->create();
        $substitute->branches()->attach($this->branch);

        $this->actingAs($this->admin)->post(route('admin.class-sessions.cancel', $occurrence));
        $this->assertSame(ClassSessionStatus::Cancelled, $occurrence->fresh()->status);

        $this->actingAs($this->admin)->post(route('admin.class-sessions.restore', $occurrence));
        $this->assertSame(ClassSessionStatus::Scheduled, $occurrence->fresh()->status);

        $this->actingAs($this->admin)
            ->put(route('admin.class-sessions.coach', $occurrence), ['coach_user_id' => $substitute->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($substitute->id, $occurrence->fresh()->coach_user_id);
        $this->assertTrue($occurrence->fresh()->isSubstitute());

        $this->actingAs($this->coach)->post(route('admin.class-sessions.cancel', $occurrence))->assertForbidden();
    }

    public function test_attendance_by_admin_and_assigned_coach_only(): void
    {
        $class = $this->makeClass(['starts_on' => today()->subWeek()->toDateString()]);
        $client = Client::factory()->create();
        app(GroupClassService::class)->enroll($class, $client);
        $occurrence = ClassSession::query()->create([
            'group_class_id' => $class->id,
            'coach_user_id' => $this->coach->id,
            'session_date' => today()->toDateString(),
            'start_time' => '06:00:00',
            'end_time' => '06:30:00',
        ]);

        $this->actingAs($this->coach)->get(route('class-sessions.attendance.edit', $occurrence))
            ->assertOk()
            ->assertSee($client->full_name);

        $this->actingAs($this->coach)
            ->put(route('class-sessions.attendance.update', $occurrence), ['attendance' => [$client->id => 'present']])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('class_attendances', ['class_session_id' => $occurrence->id, 'client_id' => $client->id, 'status' => 'present']);

        $this->actingAs($this->admin)
            ->put(route('class-sessions.attendance.update', $occurrence), ['attendance' => [$client->id => 'absent']]);
        $this->assertDatabaseHas('class_attendances', ['client_id' => $client->id, 'status' => 'absent']);

        $otherCoach = User::factory()->coach()->withProfile()->create();
        $this->actingAs($otherCoach)->get(route('class-sessions.attendance.edit', $occurrence))->assertForbidden();

        // Future sessions cannot have attendance yet.
        $this->actingAs($this->admin)
            ->put(route('class-sessions.attendance.update', $this->tomorrowSession($class)), ['attendance' => [$client->id => 'present']])
            ->assertSessionHas('error');
    }

    public function test_classes_appear_in_admin_and_coach_schedules(): void
    {
        $class = $this->makeClass();
        $tomorrow = today()->addDay()->toDateString();

        $this->actingAs($this->admin)
            ->get(route('admin.schedule.index', ['date' => $tomorrow]))
            ->assertOk()
            ->assertSee('Pad Work');

        $this->actingAs($this->admin)
            ->get(route('admin.schedule.index', ['view' => 'week', 'date' => $tomorrow]))
            ->assertOk()
            ->assertSee('Pad Work');

        $this->actingAs($this->coach)
            ->get(route('coach.schedule.index', ['period' => 'tomorrow']))
            ->assertOk()
            ->assertSee('Pad Work');

        $this->actingAs($this->coach)->get(route('coach.dashboard'))->assertOk();
    }

    public function test_deactivation_warns_and_keeps_sessions_and_enrollments(): void
    {
        $class = $this->makeClass();
        $client = Client::factory()->create();
        app(GroupClassService::class)->enroll($class, $client);
        $sessionCount = $class->classSessions()->count();

        $class->loadCount(['activeEnrollments', 'upcomingSessions']);
        $this->assertStringContainsString('1 active enrollment', $class->deactivationWarning());
        $this->assertStringContainsString('1 active class enrollment', $client->deactivationWarning());
        $this->assertStringContainsString('upcoming class session', $this->coach->deactivationWarning());
        $this->assertStringContainsString('1 active class', $this->branch->deactivationWarning());

        $this->actingAs($this->admin)->post(route('admin.classes.deactivate', $class));

        $this->assertFalse($class->fresh()->is_active);
        $this->assertSame($sessionCount, $class->classSessions()->scheduled()->count());
        $this->assertTrue($class->enrollments()->firstOrFail()->isActive());

        foreach ([route('admin.clients.index'), route('admin.coaches.index'), route('admin.branches.index'), route('admin.clients.show', $client)] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
    }

    public function test_time_picker_renders_existing_values_and_disables_unselected_days(): void
    {
        $weekday = today()->addDay()->isoWeekday();
        $class = $this->makeClass(['schedules' => [$weekday => ['start_time' => '18:10', 'end_time' => '19:00']]]);

        $html = $this->actingAs($this->admin)->get(route('admin.classes.edit', $class))->assertOk()->getContent();

        $this->assertStringContainsString('<option value="18:10" selected>6:10 PM</option>', $html);
        $this->assertStringContainsString('<option value="19:00" selected>7:00 PM</option>', $html);
        $this->assertStringContainsString('Custom time…', $html);
        $this->assertMatchesRegularExpression('/name="days\['.(($weekday % 7) + 1).'\]\[start_time\]"[^>]*disabled/', $html);

        $this->actingAs($this->admin)->get(route('admin.schedule.sessions.create'))
            ->assertOk()
            ->assertSee('name="start_time"', false)
            ->assertSee('6:15 AM')
            ->assertDontSee('type="time" name="start_time"', false);
    }

    public function test_demo_reset_clears_class_tables(): void
    {
        $class = $this->makeClass();
        app(GroupClassService::class)->enroll($class, Client::factory()->create());

        app(DemoDataResetService::class)->reset();

        foreach (['group_classes', 'group_class_schedules', 'class_enrollments', 'class_sessions', 'class_attendances'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }
}
