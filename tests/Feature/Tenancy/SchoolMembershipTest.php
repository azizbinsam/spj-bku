<?php

namespace Tests\Feature\Tenancy;

use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolMembershipTest extends TestCase
{
    use RefreshDatabase;

    private function join(User $user, School $school, string $role = 'viewer'): SchoolMember
    {
        return SchoolMember::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'role' => $role,
        ]);
    }

    public function test_user_reaches_their_school_through_membership(): void
    {
        $user = User::factory()->create();
        $school = School::factory()->create();

        $this->join($user, $school, 'owner');

        $this->assertTrue($user->school->is($school));
        $this->assertTrue($school->users->contains($user));
    }

    public function test_user_without_membership_has_no_school(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->school);
    }

    public function test_database_rejects_one_user_in_two_schools(): void
    {
        $user = User::factory()->create();
        $this->join($user, School::factory()->create());

        $this->expectException(UniqueConstraintViolationException::class);

        $this->join($user, School::factory()->create());
    }

    public function test_user_can_join_another_school_after_leaving(): void
    {
        $user = User::factory()->create();
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $membership = $this->join($user, $schoolA);

        // Keluar dari Sekolah A: barisnya dihapus.
        $membership->delete();
        $this->assertNull($user->fresh()->school);

        // Bergabung ke Sekolah B.
        $this->join($user, $schoolB);
        $this->assertTrue($user->fresh()->school->is($schoolB));
    }

    public function test_deleting_a_school_removes_memberships_but_keeps_users(): void
    {
        $user = User::factory()->create();
        $school = School::factory()->create();
        $this->join($user, $school);

        $school->delete();

        $this->assertDatabaseCount('school_members', 0);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_deleting_a_user_removes_their_membership_but_keeps_the_school(): void
    {
        $user = User::factory()->create();
        $school = School::factory()->create();
        $this->join($user, $school);

        $user->delete();

        $this->assertDatabaseCount('school_members', 0);
        $this->assertDatabaseHas('schools', ['id' => $school->id]);
    }

    public function test_npsn_must_be_unique(): void
    {
        School::factory()->create(['npsn' => '12345678']);

        $this->expectException(UniqueConstraintViolationException::class);

        School::factory()->create(['npsn' => '12345678']);
    }

    public function test_schools_without_npsn_can_coexist(): void
    {
        School::factory()->create(['npsn' => null]);
        School::factory()->create(['npsn' => null]);

        $this->assertDatabaseCount('schools', 2);
    }

    public function test_new_school_starts_as_pending_and_cannot_set_status_by_mass_assignment(): void
    {
        $school = School::create([
            'name' => 'SDN Uji',
            'status' => School::STATUS_VERIFIED,
        ]);

        $this->assertSame(School::STATUS_PENDING, $school->fresh()->status);
        $this->assertFalse($school->fresh()->isVerified());
    }
}
