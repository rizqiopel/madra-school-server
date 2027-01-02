<?php

namespace Tests\Feature\Administration;

use App\Models\AcademicPeriod;
use App\Models\IncomingLetter;
use App\Models\LetterClassification;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\SystemSetting;
use App\Models\Teacher;
use App\Services\LetterNumberingService;
use App\Services\LetterTemplateService;
use Database\Seeders\LetterDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_letter_defaults_seeder_is_idempotent(): void
    {
        $this->seed(LetterDefaultsSeeder::class);
        $this->seed(LetterDefaultsSeeder::class);

        $this->assertSame(6, LetterClassification::query()->count());
        $this->assertSame(6, LetterTemplate::query()->count());
        $this->assertDatabaseHas('letter_classifications', ['code' => 'PP.00']);
        $this->assertDatabaseHas('letter_templates', ['code' => 'SK-AKTIF-SISWA', 'is_service_available' => true]);
    }

    public function test_letter_numbering_service_generates_sequential_numbers_and_resets_yearly(): void
    {
        $this->seed(LetterDefaultsSeeder::class);

        SchoolProfile::query()->update([
            'nama_sekolah' => 'MTsN 1 Contoh',
            'npsn' => '12345678',
            'jenjang' => 'MTs',
            'status_madrasah' => 'negeri',
            'timezone' => 'Asia/Jakarta',
        ]);

        $service = app(LetterNumberingService::class);
        $classification = LetterClassification::query()->where('code', 'PP.00')->firstOrFail();

        $agenda1 = $service->nextIncomingAgenda('2026-12-07');
        $this->assertSame(1, $agenda1['sequence']);
        $this->assertSame('SM/001/2026', $agenda1['agenda_number']);

        IncomingLetter::query()->create([
            'agenda_sequence' => $agenda1['sequence'],
            'agenda_year' => $agenda1['year'],
            'agenda_number' => $agenda1['agenda_number'],
            'letter_number' => '01/EXT/2026',
            'letter_date' => '2026-12-06',
            'received_date' => '2026-12-07',
            'sender' => 'Kemenag Kab',
            'subject' => 'Edaran Ujian',
        ]);

        $agenda2 = $service->nextIncomingAgenda('2026-12-08');
        $this->assertSame(2, $agenda2['sequence']);
        $this->assertSame('SM/002/2026', $agenda2['agenda_number']);

        $agendaNextYear = $service->nextIncomingAgenda('2027-01-02');
        $this->assertSame(1, $agendaNextYear['sequence']);
        $this->assertSame('SM/001/2027', $agendaNextYear['agenda_number']);

        $out1 = $service->nextOutgoingNumber($classification, '2026-12-07');
        $this->assertSame('001/MTSN/PP.00/XII/2026', $out1['letter_number']);

        OutgoingLetter::query()->create([
            'sequence_number' => $out1['sequence'],
            'sequence_year' => $out1['year'],
            'letter_number' => $out1['letter_number'],
            'letter_date' => '2026-12-07',
            'classification_id' => $classification->id,
            'recipient' => 'Wali Murid',
            'subject' => 'Undangan',
            'body_html' => '<p>Halo</p>',
            'status' => 'final',
        ]);

        $out2 = $service->nextOutgoingNumber($classification, '2026-12-09');
        $this->assertSame('002/MTSN/PP.00/XII/2026', $out2['letter_number']);

        $outNextYear = $service->nextOutgoingNumber($classification, '2027-01-05');
        $this->assertSame('001/MTSN/PP.00/I/2027', $outNextYear['letter_number']);
    }

    public function test_letter_template_service_renders_placeholders_and_sanitizes_html(): void
    {
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        $school = SchoolProfile::query()->create([
            'nama_sekolah' => 'MA Al-Hidayah',
            'nsm' => '131232010001',
            'npsn' => '20202020',
            'jenjang' => 'MA',
            'status_madrasah' => 'swasta',
            'nama_kepala_madrasah' => 'Drs. H. Ahmad Fauzi',
            'timezone' => 'Asia/Jakarta',
        ]);

        $student = Student::factory()->create([
            'nama' => 'Siti Aisyah',
            'nisn' => '0098765432',
            'nism' => '131232010001260001',
            'jenis_kelamin' => 'P',
        ]);

        $class = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => 'XI IPA 1',
            'tingkat' => '11',
        ]);

        $student->enrollments()->create([
            'class_id' => $class->id,
            'academic_period_id' => $period->id,
        ]);

        $teacher = Teacher::factory()->create([
            'nama' => 'Budi Santoso, S.Pd.',
            'nip' => '198501012010011001',
            'jabatan' => 'Guru Matematika',
        ]);

        $service = app(LetterTemplateService::class);
        $context = $service->buildContext($school, $student, $teacher, [
            'nomor_surat' => '001/MA/PP.00/XII/2026',
            'keperluan' => 'Persyaratan Beasiswa <script>alert(1)</script>',
        ]);

        $rendered = $service->renderHtml(
            '<p onclick="alert(1)">Siswa {{nama_siswa}} ({{kelas_siswa}}) di {{nama_madrasah}} untuk {{keperluan}}.</p><script>evil()</script>',
            $context,
        );

        $this->assertStringContainsString('Siti Aisyah', $rendered);
        $this->assertStringContainsString('XI IPA 1', $rendered);
        $this->assertStringContainsString('MA Al-Hidayah', $rendered);
        $this->assertStringNotContainsString('<script>', $rendered);
        $this->assertStringNotContainsString('onclick=', $rendered);
    }

    public function test_letter_numbering_supports_presets_academic_year_sequence_start_and_reset_mode(): void
    {
        $this->seed(LetterDefaultsSeeder::class);

        AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-18',
            'is_active' => true,
        ]);

        SchoolProfile::query()->update([
            'nama_sekolah' => 'MTsN 1 Contoh',
            'npsn' => '12345678',
            'jenjang' => 'MTs',
            'status_madrasah' => 'negeri',
            'timezone' => 'Asia/Jakarta',
        ]);

        SystemSetting::setValue('letter_number_format', '{sifat}-{seq}/{instansi}/{klasifikasi}/{bulan}/{tahun}');
        SystemSetting::setValue('letter_sequence_start', '15');
        SystemSetting::setValue('letter_sequence_reset', 'never');
        SystemSetting::setValue('letter_default_nature', 'P');

        $service = app(LetterNumberingService::class);
        $classification = LetterClassification::query()->where('code', 'PP.00')->firstOrFail();

        $presets = $service->presets();
        $this->assertCount(7, $presets);
        $this->assertSame('pma_2026', $presets[0]['key']);
        $this->assertContains('kemenag_kma', array_column($presets, 'key'));

        $first = $service->nextOutgoingNumber($classification, '2026-12-07');
        $this->assertSame(15, $first['sequence']);
        $this->assertSame('P-015/MTSN/PP.00/12/2026', $first['letter_number']);

        OutgoingLetter::query()->create([
            'sequence_number' => $first['sequence'],
            'sequence_year' => $first['year'],
            'letter_number' => $first['letter_number'],
            'letter_date' => '2026-12-07',
            'classification_id' => $classification->id,
            'recipient' => 'Wali Murid',
            'subject' => 'Undangan',
            'body_html' => '<p>Halo</p>',
            'status' => 'final',
        ]);

        $continued = $service->nextOutgoingNumber($classification, '2027-01-05');
        $this->assertSame(16, $continued['sequence']);
        $this->assertSame('P-016/MTSN/PP.00/01/2027', $continued['letter_number']);

        $academicFormat = $service->formatOutgoingNumber(
            sequence: 16,
            date: '2026-12-07',
            classificationCode: 'PP.00',
            formatOverride: '{seq}/{instansi}/{klasifikasi}/{tahun_ajaran}',
        );
        $this->assertSame('016/MTSN/PP.00/2026-2027', $academicFormat);

        SystemSetting::setValue('letter_sequence_reset', 'yearly');
        SystemSetting::setValue('letter_sequence_start', '1');

        $yearlyReset = $service->nextOutgoingNumber($classification, '2027-01-05');
        $this->assertSame(1, $yearlyReset['sequence']);
        $this->assertSame('P-001/MTSN/PP.00/01/2027', $yearlyReset['letter_number']);
    }
}
