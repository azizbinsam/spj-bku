<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\RequireSchool;
use App\Http\Middleware\SetCurrentSchool;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CurrentSchoolTest extends TestCase
{
    use RefreshDatabase;

    private function requestFor(?User $user): Request
    {
        $request = Request::create('/dashboard');
        $request->setUserResolver(fn() => $user);

        return $request;
    }

    private function memberOf(School $school): User
    {
        $user = User::factory()->create();

        SchoolMember::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'role' => 'viewer',
        ]);

        return $user;
    }

    public function test_current_school_is_one_shared_instance_per_request(): void
    {
        // Menjaga pendaftaran 'scoped' di AppServiceProvider.
        $this->assertSame(app(CurrentSchool::class), app(CurrentSchool::class));
    }

    public function test_run_for_sets_the_school_and_restores_the_previous_one(): void
    {
        $current = app(CurrentSchool::class);
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $current->set($schoolA);

        $current->runFor($schoolB, function () use ($current, $schoolB) {
            $this->assertSame($schoolB->id, $current->id());
        });

        $this->assertSame($schoolA->id, $current->id());
    }

    public function test_run_for_restores_the_previous_school_even_when_an_error_happens(): void
    {
        $current = app(CurrentSchool::class);
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $current->set($schoolA);

        try {
            $current->runFor($schoolB, function () {
                throw new RuntimeException('gagal di tengah proses');
            });
        } catch (RuntimeException) {
            // diharapkan
        }

        $this->assertSame($schoolA->id, $current->id());
    }

    public function test_middleware_sets_the_school_of_the_logged_in_member(): void
    {
        $school = School::factory()->create();
        $user = $this->memberOf($school);

        app(SetCurrentSchool::class)->handle($this->requestFor($user), fn() => response('ok'));

        $this->assertSame($school->id, app(CurrentSchool::class)->id());
    }

    public function test_user_without_membership_has_no_current_school(): void
    {
        $user = User::factory()->create();

        app(SetCurrentSchool::class)->handle($this->requestFor($user), fn() => response('ok'));

        $this->assertFalse(app(CurrentSchool::class)->has());
    }

    public function test_guest_request_clears_any_leftover_school(): void
    {
        $current = app(CurrentSchool::class);
        $current->set(School::factory()->create());

        app(SetCurrentSchool::class)->handle($this->requestFor(null), fn() => response('ok'));

        $this->assertFalse($current->has());
    }

    public function test_require_school_blocks_users_without_a_school(): void
    {
        try {
            app(RequireSchool::class)->handle($this->requestFor(null), fn() => response('ok'));
            $this->fail('Seharusnya ditolak dengan status 403.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_require_school_allows_users_with_a_school(): void
    {
        app(CurrentSchool::class)->set(School::factory()->create());

        $response = app(RequireSchool::class)->handle($this->requestFor(null), fn() => response('ok'));

        $this->assertSame(200, $response->getStatusCode());
    }
}
