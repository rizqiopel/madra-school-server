<?php

namespace Tests\Feature\Administration;

use App\Enums\UserRole;
use App\Models\Document;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\LetterheadService;
use App\Services\LetterPdfService;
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

    public function test_operator_can_configure_custom_numbering_presets_and_settings(): void
    {
        $this->seed(LetterDefaultsSeeder::class);
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $this->actingAs($operator)
            ->post('/administration/templates/numbering', [
                'format' => '{sifat}-{seq}/{instansi}/{klasifikasi}/{bulan}/{tahun}',
                'institution_code' => 'MA-CONTOH',
                'sequence_padding' => 4,
                'sequence_start' => 10,
                'reset_mode' => 'never',
                'default_nature' => 'P',
            ])
            ->assertRedirect();

        $this->assertSame('{sifat}-{seq}/{instansi}/{klasifikasi}/{bulan}/{tahun}', SystemSetting::getValue('letter_number_format'));
        $this->assertSame('MA-CONTOH', SystemSetting::getValue('letter_institution_code'));
        $this->assertSame('4', SystemSetting::getValue('letter_sequence_padding'));
        $this->assertSame('10', SystemSetting::getValue('letter_sequence_start'));
        $this->assertSame('never', SystemSetting::getValue('letter_sequence_reset'));
        $this->assertSame('P', SystemSetting::getValue('letter_default_nature'));

        $this->actingAs($operator)
            ->get('/administration/templates')
            ->assertOk();
    }

    public function test_operator_can_issue_manual_number_and_reject_duplicate_manual_number(): void
    {
        $this->seed(LetterDefaultsSeeder::class);
        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $this->actingAs($operator)
            ->post('/administration/outgoing-letters', [
                'letter_date' => '2026-12-16',
                'recipient' => 'Kepala Kantor Kemenag',
                'subject' => 'Permohonan Audiensi',
                'body_html' => '<p>Dengan hormat, kami mengajukan audiensi.</p>',
                'sifat_code' => 'P',
                'numbering_mode' => 'manual',
                'custom_letter_number' => 'B-099/MA-KHUSUS/XII/2026',
                'issue_now' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $letter = OutgoingLetter::query()->where('letter_number', 'B-099/MA-KHUSUS/XII/2026')->firstOrFail();
        $this->assertNull($letter->sequence_number);
        $this->assertSame('final', $letter->status);

        $this->actingAs($operator)
            ->post('/administration/outgoing-letters', [
                'letter_date' => '2026-12-16',
                'recipient' => 'Komite Madrasah',
                'subject' => 'Surat Duplikat',
                'body_html' => '<p>Tes duplikat.</p>',
                'numbering_mode' => 'manual',
                'custom_letter_number' => 'B-099/MA-KHUSUS/XII/2026',
                'issue_now' => true,
            ])
            ->assertSessionHasErrors('custom_letter_number');
    }

    public function test_outgoing_letter_supports_multiple_signers_footer_qr_without_number_and_bounded_date(): void
    {
        $this->seed(LetterDefaultsSeeder::class);

        SchoolProfile::query()->update([
            'nama_sekolah' => 'MTsN 1 Contoh',
            'jenjang' => 'MTs',
            'status_madrasah' => 'negeri',
            'kabupaten' => 'Kabupaten Hulu Sungai Selatan',
        ]);

        $operator = User::factory()->create(['role' => UserRole::Operator->value]);

        $this->actingAs($operator)
            ->post('/administration/outgoing-letters', [
                'letter_date' => '2026-12-16',
                'recipient' => 'Orang Tua / Wali Siswa',
                'subject' => 'Undangan Rapat Komite & Evaluasi',
                'body_html' => '<p>Mengharap kehadiran Bapak/Ibu dalam rapat evaluasi semester.</p>',
                'sifat_code' => 'P',
                'numbering_mode' => 'auto',
                'number_format_override' => '{sifat}-{seq}/{instansi}/{klasifikasi}/{bulan}/{tahun}',
                'signers' => [
                    [
                        'prefix' => '',
                        'title' => 'Waka Kurikulum',
                        'name' => 'Drs. Ahmad',
                        'nip' => '197001012000011001',
                    ],
                    [
                        'prefix' => '',
                        'title' => 'Kepala Tata Usaha',
                        'name' => 'Siti Aminah, S.Pd.',
                        'nip' => '',
                    ],
                    [
                        'prefix' => 'Mengetahui,',
                        'title' => 'Kepala Madrasah',
                        'name' => 'H. Mahmud, M.Pd.',
                        'nip' => '196805051995031002',
                    ],
                ],
                'issue_now' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $letter = OutgoingLetter::query()->latest('id')->firstOrFail();
        $this->assertNotNull($letter->letter_number);
        $this->assertStringStartsWith('P-001/', $letter->letter_number);
        $this->assertIsArray($letter->metadata_json);
        $this->assertCount(3, $letter->metadata_json['signers']);

        $html = app(LetterPdfService::class)->renderOutgoingLetterHtml($letter);

        $this->assertStringContainsString('table-layout: fixed', $html);
        $this->assertStringContainsString('width: 32%; text-align: right;', $html);
        $this->assertStringContainsString('<td colspan="2">Penting</td>', $html);
        $this->assertStringContainsString('Hulu Sungai Selatan, 16 Desember 2026', $html);
        $this->assertStringContainsString('Drs. Ahmad', $html);
        $this->assertStringContainsString('Siti Aminah, S.Pd.', $html);
        $this->assertStringContainsString('Mengetahui,', $html);
        $this->assertStringContainsString('H. Mahmud, M.Pd.', $html);

        $footerStart = strpos($html, '<div class="page-footer">');
        $this->assertNotFalse($footerStart);
        $headerStart = strpos($html, '<table class="letterhead-table"');
        $this->assertNotFalse($headerStart);
        $footerHtml = substr($html, $footerStart, $headerStart - $footerStart);

        $this->assertStringContainsString('Verifikasi Dokumen Digital', $footerHtml);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $footerHtml);
        $this->assertStringNotContainsString((string) $letter->letter_number, $footerHtml);
        $this->assertStringNotContainsString('No:', $footerHtml);

        $pdfResponse = $this->actingAs($operator)
            ->get("/administration/outgoing-letters/{$letter->id}/pdf");
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', (string) $pdfResponse->getContent());

        // Uji update menjadi 2 penandatangan & edit nomor surat terbit
        $this->actingAs($operator)
            ->put("/administration/outgoing-letters/{$letter->id}", [
                'letter_date' => '2026-12-16',
                'letter_number' => 'P-001-REV/MTSN/UM.00/12/2026',
                'recipient' => 'Orang Tua / Wali Siswa',
                'subject' => 'Undangan Rapat Komite & Evaluasi',
                'body_html' => '<p>Mengharap kehadiran Bapak/Ibu dalam rapat evaluasi semester.</p>',
                'status' => 'final',
                'sifat_code' => 'S',
                'signers' => [
                    [
                        'prefix' => '',
                        'title' => 'Ketua Panitia',
                        'name' => 'Rahmat Hidayat, S.Pd.',
                        'nip' => '',
                    ],
                    [
                        'prefix' => 'Mengetahui,',
                        'title' => 'Kepala Madrasah',
                        'name' => 'H. Mahmud, M.Pd.',
                        'nip' => '196805051995031002',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertSame('P-001-REV/MTSN/UM.00/12/2026', $letter->letter_number);
        $this->assertCount(2, $letter->metadata_json['signers']);
        $updatedHtml = app(LetterPdfService::class)->renderOutgoingLetterHtml($letter);
        $this->assertStringContainsString('<td colspan="2">Segera</td>', $updatedHtml);
        $this->assertStringContainsString('Ketua Panitia,', $updatedHtml);
    }
}
