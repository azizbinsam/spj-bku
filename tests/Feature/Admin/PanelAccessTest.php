<?php

namespace Tests\Feature\Admin;

use App\Enums\AdminPermission;
use App\Enums\AdminRole;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Admin\AdminRoleSynchronizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AdminRoleSynchronizer::sync();
    }

    private function adminWith(AdminRole $role, bool $verified = true): User
    {
        $user = $verified
            ? User::factory()->create()
            : User::factory()->unverified()->create();

        $user->assignRole($role->value);

        return $user;
    }

    private function schoolMember(string $role = 'owner'): User
    {
        $school = School::factory()->create();
        $user = User::factory()->create();

        SchoolMember::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'role' => $role,
        ]);

        return $user;
    }

    public function test_guest_is_sent_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirectContains('/admin/login');
    }

    public function test_school_owner_cannot_open_the_admin_panel(): void
    {
        // Peran tertinggi di sekolah pun tidak boleh masuk panel admin.
        $this->actingAs($this->schoolMember('owner'))
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_user_without_any_admin_role_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_every_admin_role_can_open_the_panel(): void
    {
        foreach (AdminRole::cases() as $role) {
            $this->actingAs($this->adminWith($role))
                ->get('/admin')
                ->assertSuccessful();
        }
    }

    public function test_admin_with_unverified_email_is_forbidden(): void
    {
        $this->actingAs($this->adminWith(AdminRole::SuperAdmin, verified: false))
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_school_user_has_none_of_the_admin_permissions(): void
    {
        $user = $this->schoolMember('owner');

        foreach (AdminPermission::cases() as $permission) {
            $this->assertFalse($user->can($permission->value), $permission->value);
        }
    }

    public function test_super_admin_has_every_permission(): void
    {
        $user = $this->adminWith(AdminRole::SuperAdmin);

        foreach (AdminPermission::cases() as $permission) {
            $this->assertTrue($user->can($permission->value), $permission->value);
        }
    }

    public function test_roles_have_only_their_intended_permissions(): void
    {
        $verifier = $this->adminWith(AdminRole::SchoolVerifier);
        $this->assertTrue($verifier->can(AdminPermission::SchoolsVerify->value));
        $this->assertFalse($verifier->can(AdminPermission::PaymentsVerify->value));
        $this->assertFalse($verifier->can(AdminPermission::EntitlementsManage->value));

        $payments = $this->adminWith(AdminRole::PaymentVerifier);
        $this->assertTrue($payments->can(AdminPermission::PaymentsVerify->value));
        $this->assertFalse($payments->can(AdminPermission::SchoolsVerify->value));

        $manager = $this->adminWith(AdminRole::SchoolManager);
        $this->assertTrue($manager->can(AdminPermission::SchoolsManage->value));
        $this->assertFalse($manager->can(AdminPermission::SchoolsVerify->value));
        $this->assertFalse($manager->can(AdminPermission::PaymentsVerify->value));

        $years = $this->adminWith(AdminRole::FiscalYearManager);
        $this->assertTrue($years->can(AdminPermission::FiscalYearsManage->value));
        $this->assertFalse($years->can(AdminPermission::SchoolsView->value));
        $this->assertFalse($years->can(AdminPermission::SystemManage->value));
    }

    public function test_syncing_roles_twice_does_not_create_duplicates(): void
    {
        AdminRoleSynchronizer::sync();
        AdminRoleSynchronizer::sync();

        $this->assertSame(count(AdminRole::cases()), Role::count());
        $this->assertSame(count(AdminPermission::cases()), Permission::count());
    }
}
