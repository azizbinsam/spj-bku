<?php

namespace Tests\Feature\Tenancy;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TenantNote;
use Tests\Support\TenantNotePolicy;
use Tests\TestCase;

class TenantPolicyTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $userA;

    private User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('tenant_notes')) {
            Schema::create('tenant_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->timestamps();
            });
        }

        Gate::policy(TenantNote::class, TenantNotePolicy::class);

        $this->schoolA = School::factory()->create();
        $this->schoolB = School::factory()->create();
        $this->userA = $this->memberOf($this->schoolA);
        $this->userB = $this->memberOf($this->schoolB);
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

    private function noteFor(School $school, string $title): TenantNote
    {
        return app(CurrentSchool::class)->runFor(
            $school,
            fn() => TenantNote::create(['title' => $title])
        );
    }

    public function test_member_may_view_a_record_of_their_own_school(): void
    {
        $note = $this->noteFor($this->schoolA, 'A');

        $this->assertTrue(Gate::forUser($this->userA)->allows('view', $note));
    }

    public function test_member_may_not_view_a_record_of_another_school_even_if_it_was_loaded(): void
    {
        $noteB = $this->noteFor($this->schoolB, 'B');

        // Dimuat lewat jalur yang melewati scope, seolah-olah ada kode yang lalai.
        $loaded = TenantNote::allSchools()->findOrFail($noteB->id);

        $this->assertFalse(Gate::forUser($this->userA)->allows('view', $loaded));
        $this->assertTrue(Gate::forUser($this->userB)->allows('view', $loaded));
    }

    public function test_user_without_a_school_may_not_view_any_school_record(): void
    {
        $note = $this->noteFor($this->schoolA, 'A');

        $this->assertFalse(Gate::forUser(User::factory()->create())->allows('view', $note));
    }
}
