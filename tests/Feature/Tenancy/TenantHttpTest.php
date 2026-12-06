<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\RequireSchool;
use App\Models\School;
use App\Models\SchoolMember;
use App\Models\User;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TenantNote;
use Tests\TestCase;

/**
 * Tes ini memakai tumpukan middleware sungguhan (sesi, login, verifikasi email,
 * SetCurrentSchool, RequireSchool) lewat rute sementara yang hanya ada di tes.
 */
class TenantHttpTest extends TestCase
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

        $this->schoolA = School::factory()->create();
        $this->schoolB = School::factory()->create();
        $this->userA = $this->memberOf($this->schoolA);
        $this->userB = $this->memberOf($this->schoolB);

        Route::middleware(['web', 'auth', 'verified', RequireSchool::class])
            ->prefix('_test/notes')
            ->group(function () {
                Route::get('/', fn() => response()->json(
                    TenantNote::orderBy('id')->pluck('title')
                ));

                Route::get('/{note}', fn(TenantNote $note) => response()->json([
                    'title' => $note->title,
                ]));

                // Meniru programmer yang lalai: seluruh isi permintaan dimasukkan ke model.
                Route::post('/', function (Request $request) {
                    $note = TenantNote::create($request->all());

                    return response()->json(['school_id' => $note->school_id], 201);
                });
            });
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/_test/notes')->assertRedirect(route('login'));
    }

    public function test_user_without_a_school_gets_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/_test/notes')
            ->assertForbidden();
    }

    public function test_member_lists_only_their_schools_records(): void
    {
        $this->noteFor($this->schoolA, 'Catatan A1');
        $this->noteFor($this->schoolA, 'Catatan A2');
        $this->noteFor($this->schoolB, 'Catatan B');

        $this->actingAs($this->userA)
            ->getJson('/_test/notes')
            ->assertOk()
            ->assertExactJson(['Catatan A1', 'Catatan A2']);

        $this->actingAs($this->userB)
            ->getJson('/_test/notes')
            ->assertOk()
            ->assertExactJson(['Catatan B']);
    }

    public function test_member_can_open_their_own_record(): void
    {
        $note = $this->noteFor($this->schoolA, 'Catatan A');

        $this->actingAs($this->userA)
            ->getJson('/_test/notes/' . $note->id)
            ->assertOk()
            ->assertJson(['title' => 'Catatan A']);
    }

    public function test_record_of_another_school_returns_404_not_403(): void
    {
        $noteA = $this->noteFor($this->schoolA, 'Catatan A');
        $noteB = $this->noteFor($this->schoolB, 'Catatan B');

        // Pembanding positif: catatan milik sendiri harus bisa dibuka. Tanpa ini,
        // tes 404 di bawah bisa lulus karena alasan yang salah (semua catatan 404).
        $this->actingAs($this->userA)
            ->getJson('/_test/notes/' . $noteA->id)
            ->assertOk();

        // 404 (bukan 403) supaya keberadaan data sekolah lain tidak terbongkar.
        $this->actingAs($this->userA)
            ->getJson('/_test/notes/' . $noteB->id)
            ->assertNotFound();
    }

    public function test_school_id_in_the_request_body_is_ignored_on_create(): void
    {
        $this->actingAs($this->userA)
            ->postJson('/_test/notes', [
                'title' => 'Baru',
                'school_id' => $this->schoolB->id,
            ])
            ->assertCreated()
            ->assertJson(['school_id' => $this->schoolA->id]);
    }

    public function test_school_id_in_query_or_header_cannot_switch_the_school(): void
    {
        $this->noteFor($this->schoolA, 'Catatan A');
        $this->noteFor($this->schoolB, 'Catatan B');

        $this->actingAs($this->userA)
            ->withHeader('X-School-Id', (string) $this->schoolB->id)
            ->getJson('/_test/notes?school_id=' . $this->schoolB->id)
            ->assertOk()
            ->assertExactJson(['Catatan A']);
    }

    public function test_losing_membership_takes_effect_on_the_next_request(): void
    {
        $this->noteFor($this->schoolA, 'Catatan A');

        $this->actingAs($this->userA)->getJson('/_test/notes')->assertOk();

        // Pengguna dikeluarkan dari Sekolah A.
        $this->userA->schoolMember->delete();

        // Permintaan sungguhan selalu memuat pengguna dari awal; di tes kita meniru itu.
        $this->actingAs(User::find($this->userA->id))
            ->getJson('/_test/notes')
            ->assertForbidden();
    }
}
