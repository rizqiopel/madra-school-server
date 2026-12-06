<?php

namespace Tests\Feature\Administration;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\User;
use App\Services\LetterheadService;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutgoingLetterAndLetterheadTest extends TestCase
{
    use RefreshDatabase;

    public function test_letterhead_config_supports_swasta_baris3_and_negeri_preset(): void
    {
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $this->actingAs($operator)
            ->post('/administration/templates/letterhead', [
                'mode' => 'text',
                'preset' => 'swasta',
                'line1' => 'YAYASAN PENDIDIKAN ISLAM AL-HIDAYAH',
                'line2' => '',
                'institution_name' => 'MADRASAH ALIYAH AL-HIDAYAH',
                'line3' => 'SK Kemenkumham RI No. AHU-0012345.AH.01.04',
                'show_identity_line' => true,
                'identity_line' => 'NSM: 131232010001 | NPSN: 20202020 | Terakreditasi A',
                'address_line' => 'Jl. Raya Madrasah No. 1',
                'logo_layout' => 'both',
            ])
            ->assertRedirect();

        $config = app(LetterheadService::class)->getConfig();
        $this->assertSame('swasta', $config['preset']);
        $this->assertSame('YAYASAN PENDIDIKAN ISLAM AL-HIDAYAH', $config['line1']);
        $this->assertSame('MADRASAH ALIYAH AL-HIDAYAH', $config['institution_name']);
        $this->assertSame('SK Kemenkumham RI No. AHU-0012345.AH.01.04', $config['line3']);
        $this->assertSame('both', $config['logo_layout']);
    }

    public function test_operator_can_issue_outgoing_letter_generate_pdf_and_archive(): void
    {
        $this->seed(LetterDefaultsSeeder::class);

        SchoolProfile::query()->update([
            'nama_sekolah' => 'MTs Al-Falah',
            'jenjang' => 'MTs',
            'status_madrasah' => 'swasta',
        ]);

        $operator = User::factory()->create(['role' => UserRole::Operator->value]);
        $student = Student::factory()->create(['nama' => 'Ahmad Zaki']);
        $template = LetterTemplate::query()->where('code', 'SK-AKTIF-SISWA')->firstOrFail();

        $this->actingAs($operator)
            ->post('/administration/outgoing-letters', [
                'letter_date' => '2026-12-07',
                'classification_id' => $template->classification_id,
                'template_id' => $template->id,
                'student_id' => $student->id,
                'recipient' => 'Ahmad Zaki',
                'subject' => $template->subject_template,
                'body_html' => $template->body_template,
                'keperluan' => 'Pendaftaran Beasiswa PIP',
                'issue_now' => true,
            ])
            ->assertRedirect();

        $letter = OutgoingLetter::query()->firstOrFail();
        $this->assertSame('final', $letter->status);
        $this->assertNotNull($letter->letter_number);
        $this->assertStringContainsString('Ahmad Zaki', $letter->body_html);
        $this->assertStringContainsString('Pendaftaran Beasiswa PIP', $letter->body_html);

        // Download PDF
        $pdfResponse = $this->actingAs($operator)
            ->get("/administration/outgoing-letters/{$letter->id}/pdf");
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Archive to Digital Archive
        $this->actingAs($operator)
            ->post("/administration/outgoing-letters/{$letter->id}/archive")
            ->assertRedirect();

        $letter->refresh();
        $this->assertSame('archived', $letter->status);
        $this->assertNotNull($letter->archive_document_id);
        $this->assertSame(1, Document::query()->where('id', $letter->archive_document_id)->count());
    }
}
