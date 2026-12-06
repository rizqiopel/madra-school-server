<?php

namespace Tests\Feature\Administration;

use App\Enums\UserRole;
use App\Models\LetterRequest;
use App\Models\LetterTemplate;
use App\Models\SchoolAgenda;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterRequestAndAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_request_letter_and_operator_approves_into_pdf(): void
    {
        $this->seed(LetterDefaultsSeeder::class);

        $studentUser = User::factory()->create(['role' => UserRole::Siswa->value]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'nama' => 'Muhammad Farhan']);
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $template = LetterTemplate::query()->where('code', 'SK-AKTIF-SISWA')->firstOrFail();

        $this->actingAs($studentUser)
            ->post('/administration/letter-requests', [
                'template_id' => $template->id,
                'purpose' => 'Beasiswa Prestasi',
            ])
            ->assertRedirect();

        $req = LetterRequest::query()->firstOrFail();
        $this->assertSame('pending', $req->status);
        $this->assertSame($student->id, $req->student_id);

        // Operator approves -> issues outgoing letter
        $this->actingAs($operator)
            ->post("/administration/letter-requests/{$req->id}/approve")
            ->assertRedirect();

        $req->refresh();
        $this->assertSame('approved', $req->status);
        $this->assertNotNull($req->outgoing_letter_id);

        // Student can download their issued PDF
        $this->actingAs($studentUser)
            ->get("/administration/outgoing-letters/{$req->outgoing_letter_id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_agenda_visibility_filters_by_role(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $teacher = User::factory()->create(['role' => UserRole::Teacher->value]);
        $siswa = User::factory()->create(['role' => UserRole::Siswa->value]);

        SchoolAgenda::query()->create([
            'title' => 'Upacara Bendera',
            'category' => 'kegiatan_madrasah',
            'start_at' => now()->addDays(2),
            'visibility' => 'all',
        ]);
        SchoolAgenda::query()->create([
            'title' => 'Rapat Dewan Guru',
            'category' => 'rapat',
            'start_at' => now()->addDays(3),
            'visibility' => 'staff_only',
        ]);
        SchoolAgenda::query()->create([
            'title' => 'Rapat Pimpinan & TU',
            'category' => 'rapat',
            'start_at' => now()->addDays(4),
            'visibility' => 'leaders_only',
        ]);

        // Siswa only sees 'all'
        $this->actingAs($siswa)
            ->get('/administration/agendas')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('agendas', 1));

        // Teacher sees 'all' + 'staff_only'
        $this->actingAs($teacher)
            ->get('/administration/agendas')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('agendas', 2));

        // Operator sees all 3
        $this->actingAs($operator)
            ->get('/administration/agendas')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('agendas', 3));

        // Siswa cannot create agenda
        $this->actingAs($siswa)
            ->post('/administration/agendas', [
                'title' => 'Ilegal',
                'category' => 'rapat',
                'start_at' => now()->addDay()->toDateTimeString(),
                'visibility' => 'all',
            ])
            ->assertForbidden();
    }
}
