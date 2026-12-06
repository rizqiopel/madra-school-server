<?php

namespace Tests\Feature\Administration;

use App\Enums\UserRole;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IncomingLetterAndDispositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_record_incoming_letter_and_headmaster_can_dispose_it(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $headmaster = User::factory()->create(['role' => UserRole::Headmaster->value]);
        $teacher = User::factory()->create(['role' => UserRole::Teacher->value]);
        $otherTeacher = User::factory()->create(['role' => UserRole::Teacher->value]);

        $file = UploadedFile::fake()->create('undangan.pdf', 100, 'application/pdf');

        $this->actingAs($operator)
            ->post('/administration/incoming-letters', [
                'letter_number' => 'B-100/Kk.10/2026',
                'letter_date' => '2026-12-05',
                'received_date' => '2026-12-07',
                'sender' => 'Kemenag Kabupaten',
                'subject' => 'Undangan Rakor Madrasah',
                'urgency' => 'penting',
                'file' => $file,
            ])
            ->assertRedirect();

        $letter = IncomingLetter::query()->firstOrFail();
        $this->assertSame('SM/001/2026', $letter->agenda_number);
        $this->assertNotNull($letter->file_path);

        // Headmaster creates disposition to teacher
        $this->actingAs($headmaster)
            ->post("/administration/incoming-letters/{$letter->id}/dispositions", [
                'to_user_ids' => [$teacher->id],
                'instruction' => 'Mohon hadiri rapat dan buat notulen.',
                'urgency' => 'segera',
                'due_date' => '2026-12-10',
            ])
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame('didisposisikan', $letter->status);

        $disposition = LetterDisposition::query()->firstOrFail();
        $this->assertSame($teacher->id, $disposition->to_user_id);

        // Unrelated teacher cannot update disposition
        $this->actingAs($otherTeacher)
            ->patch("/administration/dispositions/{$disposition->id}", [
                'status' => 'completed',
                'completion_note' => 'Bypass',
            ])
            ->assertForbidden();

        // Assigned teacher can view disposition sheet and complete disposition
        $this->actingAs($teacher)
            ->get("/administration/incoming-letters/{$letter->id}/disposition-sheet")
            ->assertOk()
            ->assertSee('Lembar Disposisi');

        $this->actingAs($teacher)
            ->patch("/administration/dispositions/{$disposition->id}", [
                'status' => 'completed',
                'completion_note' => 'Sudah dihadiri dan notulen diserahkan.',
            ])
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame('selesai', $letter->status);
    }

    public function test_siswa_cannot_access_incoming_letters_or_dispositions(): void
    {
        $siswa = User::factory()->create(['role' => UserRole::Siswa->value]);

        $this->actingAs($siswa)->get('/administration/incoming-letters')->assertForbidden();
        $this->actingAs($siswa)->get('/administration/dispositions')->assertForbidden();
    }
}
