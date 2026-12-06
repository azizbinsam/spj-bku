<?php

namespace Tests\Feature\Tenancy;

use App\Models\School;
use App\Support\Tenancy\CurrentSchool;
use App\Support\Tenancy\TenantViolationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TenantNote;
use Tests\TestCase;

class TenantScopeTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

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
    }

    private function actingAsSchool(School $school, callable $callback): mixed
    {
        return app(CurrentSchool::class)->runFor($school, $callback);
    }

    private function noteFor(School $school, string $title): TenantNote
    {
        return $this->actingAsSchool($school, fn() => TenantNote::create(['title' => $title]));
    }

    public function test_it_fails_closed_when_there_is_no_current_school(): void
    {
        $this->noteFor($this->schoolA, 'Catatan A');

        // Di luar konteks sekolah mana pun, tidak ada data yang terlihat.
        $this->assertSame(0, TenantNote::count());
        $this->assertNull(TenantNote::first());
    }

    public function test_each_school_only_sees_its_own_records(): void
    {
        $noteA = $this->noteFor($this->schoolA, 'A');
        $noteB = $this->noteFor($this->schoolB, 'B');

        $this->actingAsSchool($this->schoolA, function () use ($noteA) {
            $this->assertSame(1, TenantNote::count());
            $this->assertTrue(TenantNote::first()->is($noteA));
        });

        $this->actingAsSchool($this->schoolB, function () use ($noteB) {
            $this->assertSame(1, TenantNote::count());
            $this->assertTrue(TenantNote::first()->is($noteB));
        });
    }

    public function test_record_of_another_school_is_not_found(): void
    {
        $noteA = $this->noteFor($this->schoolA, 'A');
        $noteB = $this->noteFor($this->schoolB, 'B');

        $this->actingAsSchool($this->schoolA, function () use ($noteA, $noteB) {
            // Pembanding positif: data milik sendiri tetap ditemukan.
            $this->assertNotNull(TenantNote::find($noteA->id));

            $this->assertNull(TenantNote::find($noteB->id));

            $this->expectException(ModelNotFoundException::class);
            TenantNote::findOrFail($noteB->id);
        });
    }

    public function test_new_record_gets_the_current_school_automatically(): void
    {
        $note = $this->noteFor($this->schoolA, 'X');

        $this->assertSame($this->schoolA->id, $note->school_id);
    }

    public function test_school_id_sent_by_a_user_is_ignored(): void
    {
        $note = $this->actingAsSchool($this->schoolA, fn() => TenantNote::create([
            'title' => 'X',
            'school_id' => $this->schoolB->id,
        ]));

        $this->assertSame($this->schoolA->id, $note->school_id);
    }

    public function test_cannot_save_a_record_for_another_school_while_in_a_school_context(): void
    {
        $this->expectException(TenantViolationException::class);

        $this->actingAsSchool($this->schoolA, function () {
            $note = new TenantNote(['title' => 'X']);
            $note->school_id = $this->schoolB->id;
            $note->save();
        });
    }

    public function test_cannot_create_without_school_context_or_explicit_school_id(): void
    {
        $this->expectException(TenantViolationException::class);

        TenantNote::create(['title' => 'X']);
    }

    public function test_explicit_school_id_is_allowed_outside_a_school_context(): void
    {
        // Jalur resmi untuk kode server tepercaya (admin, perintah konsol).
        $note = new TenantNote(['title' => 'Dari admin']);
        $note->school_id = $this->schoolA->id;
        $note->save();

        $this->assertDatabaseHas('tenant_notes', [
            'title' => 'Dari admin',
            'school_id' => $this->schoolA->id,
        ]);
    }

    public function test_school_id_cannot_be_changed_after_creation(): void
    {
        $note = $this->noteFor($this->schoolA, 'X');

        $this->expectException(TenantViolationException::class);

        $this->actingAsSchool($this->schoolA, function () use ($note) {
            $note->school_id = $this->schoolB->id;
            $note->save();
        });
    }

    public function test_cannot_update_or_delete_a_record_of_another_school(): void
    {
        $noteB = $this->noteFor($this->schoolB, 'B');

        // Dimuat lewat jalur khusus, seolah-olah ada kode yang lalai.
        $loaded = TenantNote::allSchools()->findOrFail($noteB->id);

        $this->actingAsSchool($this->schoolA, function () use ($loaded) {
            try {
                $loaded->update(['title' => 'Diubah']);
                $this->fail('Perubahan data sekolah lain seharusnya ditolak.');
            } catch (TenantViolationException) {
                $this->assertTrue(true);
            }

            try {
                $loaded->delete();
                $this->fail('Penghapusan data sekolah lain seharusnya ditolak.');
            } catch (TenantViolationException) {
                $this->assertTrue(true);
            }
        });

        $this->assertDatabaseHas('tenant_notes', ['id' => $noteB->id, 'title' => 'B']);
    }

    public function test_all_schools_is_an_explicit_bypass(): void
    {
        $this->noteFor($this->schoolA, 'A');
        $this->noteFor($this->schoolB, 'B');

        $this->assertSame(2, TenantNote::allSchools()->count());
        $this->assertSame(0, TenantNote::count());
    }
}
