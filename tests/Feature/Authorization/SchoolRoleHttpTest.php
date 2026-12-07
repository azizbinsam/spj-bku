<?php

namespace Tests\Feature\Authorization;

use App\Http\Middleware\RequireSchool;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\TenantNote;
use Tests\TestCase;

/**
 * Menguji izin per peran lewat permintaan HTTP sungguhan, memakai rute sementara
 * yang hanya ada di tes.
 */
class SchoolRoleHttpTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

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

        $this->school = School::factory()->create();

        Route::middleware(['web', 'auth', 'verified', RequireSchool::class])
            ->prefix('_test')
            ->group(function () {
                Route::get('notes', fn() => response()->json(
                    TenantNote::orderBy('id')->pluck('title')
                ))->middleware('can:data.view');

                Route::post('notes', fn(Request $request) => response()->json([
                    'school_id' => TenantNote::create($request->only('title'))->school_id,
                ], 201))->middleware('can:transactions.edit');

                Route::post('payments', fn() => response()->json(['ok' => true]))
                    ->middleware('can:payments.manage');

                Route::get('members', fn() => response()->json(['ok' => true]))
                    ->middleware('can:members.manage');
            });
    }

    private function as(string $role): User
    {
        $user = User::factory()->create();

        SchoolMember::create([
            'school_id' => $this->school->id,
            'user_id' => $user->id,
            'role' => $role,
        ]);

        return $user;
    }

    public function test_viewer_can_read_but_not_write(): void
    {
        $viewer = $this->as('viewer');

        $this->actingAs($viewer)->getJson('/_test/notes')->assertOk();
        $this->actingAs($viewer)->postJson('/_test/notes', ['title' => 'X'])->assertForbidden();
    }

    public function test_principal_can_read_but_not_write(): void
    {
        $principal = $this->as('principal');

        $this->actingAs($principal)->getJson('/_test/notes')->assertOk();
        $this->actingAs($principal)->postJson('/_test/notes', ['title' => 'X'])->assertForbidden();
    }

    public function test_operator_can_edit_but_not_manage_payments(): void
    {
        $operator = $this->as('operator');

        $this->actingAs($operator)
            ->postJson('/_test/notes', ['title' => 'Dari operator'])
            ->assertCreated()
            ->assertJson(['school_id' => $this->school->id]);

        $this->actingAs($operator)->postJson('/_test/payments')->assertForbidden();
    }

    public function test_treasurer_can_manage_payments_but_not_members(): void
    {
        $treasurer = $this->as('treasurer');

        $this->actingAs($treasurer)->postJson('/_test/payments')->assertOk();
        $this->actingAs($treasurer)->getJson('/_test/members')->assertForbidden();
    }

    public function test_owner_can_manage_members_and_everything_else(): void
    {
        $owner = $this->as('owner');

        $this->actingAs($owner)->getJson('/_test/members')->assertOk();
        $this->actingAs($owner)->postJson('/_test/payments')->assertOk();
        $this->actingAs($owner)->postJson('/_test/notes', ['title' => 'X'])->assertCreated();
    }

    public function test_user_without_a_school_is_blocked_before_any_ability_check(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/_test/notes')
            ->assertForbidden();
    }
}
