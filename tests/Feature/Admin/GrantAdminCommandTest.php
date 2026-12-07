<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminRole;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class GrantAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_it_grants_a_role_to_a_verified_user(): void
    {
        $user = User::factory()->create(['email' => 'admin@contoh.test']);

        $this->artisan('app:grant-admin', ['email' => 'admin@contoh.test', 'role' => 'school_verifier'])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->hasRole(AdminRole::SchoolVerifier->value));
    }

    public function test_it_rejects_an_unknown_role(): void
    {
        $user = User::factory()->create(['email' => 'admin@contoh.test']);

        $this->artisan('app:grant-admin', ['email' => 'admin@contoh.test', 'role' => 'dewa'])
            ->assertExitCode(1);

        $this->assertCount(0, $user->fresh()->roles);
    }

    public function test_it_rejects_an_unknown_email(): void
    {
        $this->artisan('app:grant-admin', ['email' => 'tidak-ada@contoh.test', 'role' => 'super_admin'])
            ->assertExitCode(1);
    }

    public function test_it_refuses_an_unverified_email_without_the_flag(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'belum@contoh.test']);

        $this->artisan('app:grant-admin', ['email' => 'belum@contoh.test', 'role' => 'super_admin'])
            ->assertExitCode(1);

        $this->assertCount(0, $user->fresh()->roles);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_it_verifies_the_email_and_grants_the_role_with_the_flag(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'belum@contoh.test']);

        $this->artisan('app:grant-admin', [
            'email' => 'belum@contoh.test',
            'role' => 'super_admin',
            '--verify-email' => true,
        ])->assertExitCode(0);

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertTrue($user->fresh()->hasRole(AdminRole::SuperAdmin->value));
    }

    public function test_it_warns_when_the_user_is_also_a_school_member(): void
    {
        $user = User::factory()->create(['email' => 'campur@contoh.test']);

        SchoolMember::create([
            'school_id' => School::factory()->create()->id,
            'user_id' => $user->id,
            'role' => 'owner',
        ]);

        $this->artisan('app:grant-admin', ['email' => 'campur@contoh.test', 'role' => 'school_manager'])
            ->expectsOutputToContain('anggota sebuah sekolah')
            ->assertExitCode(0);
    }
}
