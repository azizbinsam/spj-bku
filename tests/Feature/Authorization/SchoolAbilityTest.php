<?php

namespace Tests\Feature\Authorization;

use App\Enums\AdminRole;
use App\Enums\SchoolAbility;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Admin\AdminRoleSynchronizer;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\TenantNote;
use Tests\TestCase;

class SchoolAbilityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Matriks yang diharapkan, ditulis TERPISAH dari kode aplikasi dan memakai teks
     * (bukan enum) dengan sengaja: perubahan tak sengaja pada matriks, atau
     * penggantian nama kemampuan, akan langsung terdeteksi oleh tes.
     */
    private const READ_ONLY = [
        'data.view',
        'documents.preview',
        'documents.download',
        'packages.view',
    ];

    private function expected(): array
    {
        return [
            'owner' => [
                ...self::READ_ONLY,
                'bku.import',
                'transactions.edit',
                'documents.upload',
                'payments.manage',
                'spj.generate',
                'packages.purchase',
                'school.profile.update',
                'members.manage',
            ],
            'principal' => self::READ_ONLY,
            'treasurer' => [
                ...self::READ_ONLY,
                'bku.import',
                'transactions.edit',
                'documents.upload',
                'payments.manage',
                'spj.generate',
                'packages.purchase',
            ],
            'operator' => [
                ...self::READ_ONLY,
                'bku.import',
                'transactions.edit',
                'documents.upload',
            ],
            'viewer' => self::READ_ONLY,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (! Schema::hasTable('tenant_notes')) {
            Schema::create('tenant_notes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->timestamps();
            });
        }
    }

    private function memberOf(School $school, string $role, string $status = 'active'): User
    {
        $user = User::factory()->create();

        SchoolMember::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'role' => $role,
            'status' => $status,
        ]);

        return $user;
    }

    public function test_each_role_gets_exactly_the_expected_abilities(): void
    {
        $school = School::factory()->create();

        foreach ($this->expected() as $role => $allowed) {
            $user = $this->memberOf($school, $role);

            foreach (SchoolAbility::cases() as $ability) {
                $this->assertSame(
                    in_array($ability->value, $allowed, true),
                    Gate::forUser($user)->allows($ability->value),
                    "Peran {$role} dan kemampuan {$ability->value}"
                );
            }
        }
    }

    public function test_the_expected_matrix_covers_every_ability(): void
    {
        // Jika kemampuan baru ditambahkan, tes ini memaksa matriks di atas diperbarui.
        $this->assertEqualsCanonicalizing(
            array_column(SchoolAbility::cases(), 'value'),
            $this->expected()['owner']
        );
    }

    public function test_user_without_membership_has_no_abilities(): void
    {
        $user = User::factory()->create();

        foreach (SchoolAbility::cases() as $ability) {
            $this->assertFalse(Gate::forUser($user)->allows($ability->value), $ability->value);
        }
    }

    public function test_unknown_role_value_gets_nothing(): void
    {
        $user = $this->memberOf(School::factory()->create(), 'dewa');

        foreach (SchoolAbility::cases() as $ability) {
            $this->assertFalse(Gate::forUser($user)->allows($ability->value), $ability->value);
        }
    }

    public function test_inactive_membership_gets_nothing(): void
    {
        $user = $this->memberOf(School::factory()->create(), 'owner', 'suspended');

        foreach (SchoolAbility::cases() as $ability) {
            $this->assertFalse(Gate::forUser($user)->allows($ability->value), $ability->value);
        }
    }

    public function test_admin_role_does_not_grant_school_abilities(): void
    {
        AdminRoleSynchronizer::sync();

        $admin = User::factory()->create();
        $admin->assignRole(AdminRole::SuperAdmin->value);

        foreach (SchoolAbility::cases() as $ability) {
            $this->assertFalse(Gate::forUser($admin)->allows($ability->value), $ability->value);
        }
    }

    public function test_guest_has_no_abilities(): void
    {
        foreach (SchoolAbility::cases() as $ability) {
            $this->assertFalse(Gate::allows($ability->value), $ability->value);
        }
    }

    public function test_ability_on_a_record_requires_the_same_school(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();
        $current = app(CurrentSchool::class);

        $noteA = $current->runFor($schoolA, fn() => TenantNote::create(['title' => 'A']));
        $noteB = $current->runFor($schoolB, fn() => TenantNote::create(['title' => 'B']));

        $treasurerA = $this->memberOf($schoolA, 'treasurer');
        $viewerA = $this->memberOf($schoolA, 'viewer');

        // Bendahara Sekolah A: boleh pada data A, tidak pada data B.
        $this->assertTrue(Gate::forUser($treasurerA)->allows('transactions.edit', $noteA));
        $this->assertFalse(Gate::forUser($treasurerA)->allows('transactions.edit', $noteB));

        // Viewer Sekolah A: tidak boleh mengedit, bahkan pada data sekolahnya sendiri.
        $this->assertFalse(Gate::forUser($viewerA)->allows('transactions.edit', $noteA));
    }

    public function test_ability_on_the_school_itself_requires_the_same_school(): void
    {
        $schoolA = School::factory()->create();
        $schoolB = School::factory()->create();

        $ownerA = $this->memberOf($schoolA, 'owner');

        $this->assertTrue(Gate::forUser($ownerA)->allows('school.profile.update', $schoolA));
        $this->assertFalse(Gate::forUser($ownerA)->allows('school.profile.update', $schoolB));
    }
}
