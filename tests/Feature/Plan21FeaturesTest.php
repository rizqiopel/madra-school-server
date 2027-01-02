<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassEnrollment;
use App\Models\OutgoingLetter;
use App\Models\SchoolClass;
use App\Models\SchoolProfile;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\AppUpdateService;
use App\Services\LetterNumberingService;
use App\Services\LetterPdfService;
use App\Services\ModuleConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class Plan21FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_detail_displays_active_class_rombel_and_homeroom_teacher(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-20',
            'is_active' => true,
        ]);
        $teacher = Teacher::query()->create([
            'nip' => '198001012010011001',
            'nama' => 'Ustadz Ahmad',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $class = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '7A',
            'tingkat' => '7',
            'jurusan' => 'Tahfidz',
            'wali_kelas_id' => $teacher->id,
        ]);
        $student = Student::query()->create([
            'nisn' => '0099887766',
            'nama' => 'Fatimah Az-Zahra',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2014-05-10',
            'status' => 'aktif',
        ]);
        ClassEnrollment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class->id,
            'student_id' => $student->id,
        ]);

        $this->actingAs($admin)
            ->get(route('master.students.show', $student))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('master/students/show')
                ->where('activeEnrollment.class_name', '7A')
                ->where('activeEnrollment.tingkat', '7')
                ->where('activeEnrollment.jurusan', 'Tahfidz')
                ->where('activeEnrollment.wali_kelas', 'Ustadz Ahmad')
                ->where('activeEnrollment.is_active_period', true)
            );
    }

    public function test_admin_dashboard_includes_student_demographics_by_gender_grade_class_and_age(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-20',
            'is_active' => true,
        ]);
        $class7A = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '7A',
            'tingkat' => '7',
        ]);
        $class8A = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '8A',
            'tingkat' => '8',
        ]);

        $s1 = Student::query()->create([
            'nisn' => '1000000001',
            'nama' => 'Siswa L1',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subYears(13)->subMonths(2)->toDateString(),
            'status' => 'aktif',
        ]);
        $s2 = Student::query()->create([
            'nisn' => '1000000002',
            'nama' => 'Siswa P1',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(13)->subMonths(1)->toDateString(),
            'status' => 'aktif',
        ]);
        $s3 = Student::query()->create([
            'nisn' => '1000000003',
            'nama' => 'Siswa P2',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(14)->subMonths(3)->toDateString(),
            'status' => 'aktif',
        ]);

        ClassEnrollment::query()->create(['academic_period_id' => $period->id, 'class_id' => $class7A->id, 'student_id' => $s1->id]);
        ClassEnrollment::query()->create(['academic_period_id' => $period->id, 'class_id' => $class7A->id, 'student_id' => $s2->id]);
        ClassEnrollment::query()->create(['academic_period_id' => $period->id, 'class_id' => $class8A->id, 'student_id' => $s3->id]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('studentDemographics.total', 3)
                ->where('studentDemographics.male', 1)
                ->where('studentDemographics.female', 2)
                ->where('studentDemographics.by_grade.0.tingkat', '7')
                ->where('studentDemographics.by_grade.0.male', 1)
                ->where('studentDemographics.by_grade.0.female', 1)
                ->where('studentDemographics.by_class.0.class_name', '7A')
                ->where('studentDemographics.by_class.1.class_name', '8A')
                ->has('studentDemographics.by_age', 2)
            );
    }

    public function test_super_admin_can_toggle_modules_and_disabled_module_routes_are_blocked(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($guru)->get(route('system.modules.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('system.modules.index'))->assertOk();

        $payload = app(ModuleConfigService::class)->enabledMap();
        $payload['cbt'] = false;

        $this->actingAs($superAdmin)
            ->post(route('system.modules.update'), ['modules' => $payload])
            ->assertRedirect(route('system.modules.index'));

        $this->assertFalse(app(ModuleConfigService::class)->isEnabled('cbt'));

        $this->actingAs($superAdmin)
            ->get(route('cbt.exams.index'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }

    public function test_teaching_and_class_journals_crud_and_pdf_generation(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::query()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-07-13',
            'tanggal_selesai' => '2026-12-20',
            'is_active' => true,
        ]);
        $teacher = Teacher::query()->create([
            'nip' => '198505052010011002',
            'nama' => 'Guru Fiqih',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);
        $class = SchoolClass::query()->create([
            'academic_period_id' => $period->id,
            'nama' => '7B',
            'tingkat' => '7',
            'wali_kelas_id' => $teacher->id,
        ]);
        $subject = Subject::query()->create([
            'kode' => 'FQH',
            'nama' => 'Fiqih',
            'kkm' => 75,
        ]);
        $assignment = TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'teacher_id' => $teacher->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'hours_per_week' => 2,
        ]);

        $this->actingAs($admin)
            ->post(route('academic.teaching-journals.store'), [
                'teaching_assignment_id' => $assignment->id,
                'journal_date' => '2027-01-02',
                'meeting_number' => 1,
                'jam_ke' => '1-2',
                'topic' => 'Thaharah dan Wudhu',
                'activities' => 'Praktik wudhu',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('teaching_journals', [
            'teaching_assignment_id' => $assignment->id,
            'topic' => 'Thaharah dan Wudhu',
        ]);

        $this->actingAs($admin)
            ->get(route('academic.teaching-journals.pdf', ['teaching_assignment' => $assignment->id, 'section' => 'bundle']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->post(route('academic.class-journals.store'), [
                'class_id' => $class->id,
                'journal_date' => '2027-01-02',
                'jam_ke' => '1-2',
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'topic' => 'Thaharah',
                'teacher_present' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('class_journals', [
            'class_id' => $class->id,
            'topic' => 'Thaharah',
        ]);

        $this->actingAs($admin)
            ->get(route('academic.class-journals.pdf', ['school_class' => $class->id, 'section' => 'class_bundle']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_update_check_extracts_installer_asset_and_download_status_endpoint_works(): void
    {
        Cache::forget(AppUpdateService::CACHE_KEY);
        config(['nativephp.release_tag' => 'v0.1.1']);
        $admin = User::factory()->admin()->create();

        Http::fake([
            'api.github.com/*' => Http::response([
                [
                    'tag_name' => 'v0.2.0',
                    'name' => 'MADRA School Server v0.2.0',
                    'html_url' => 'https://github.com/rizqiopel/madra-school-server/releases/tag/v0.2.0',
                    'published_at' => '2027-01-02T08:00:00Z',
                    'draft' => false,
                    'prerelease' => false,
                    'assets' => [
                        [
                            'name' => 'MADRA.School.Server-0.2.0-setup.exe',
                            'browser_download_url' => 'https://github.com/rizqiopel/madra-school-server/releases/download/v0.2.0/MADRA.School.Server-0.2.0-setup.exe',
                            'size' => 198000000,
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-check', ['force' => 1]))
            ->assertOk()
            ->assertJson([
                'has_update' => true,
                'latest_version' => '0.2.0',
                'asset_name' => 'MADRA.School.Server-0.2.0-setup.exe',
                'asset_size' => 198000000,
            ]);

        $this->actingAs($admin)
            ->getJson(route('system.update-download.status'))
            ->assertOk()
            ->assertJsonStructure(['status', 'downloaded_bytes', 'total_bytes', 'percent']);
    }

    public function test_pma_12_2026_letter_numbering_and_pdf_rendering(): void
    {
        $admin = User::factory()->admin()->create();
        SchoolProfile::query()->create([
            'nama_sekolah' => 'MTsN 1 Contoh',
            'npsn' => '12345678',
            'nsm' => '121132010001',
            'jenjang' => 'MTs',
            'status_madrasah' => 'negeri',
            'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($admin)
            ->post(route('administration.templates.numbering.update'), [
                'format' => '{seq}/{kode_jabatan}/{klasifikasi}/{bulan}/{tahun}',
                'institution_code' => 'MTsN1',
                'position_code' => 'Ma.13.01',
                'document_type_code' => 'BA',
                'standard' => 'pma_2026',
                'paper_size' => 'F4',
                'sequence_padding' => 3,
                'sequence_start' => 1,
                'reset_mode' => 'yearly',
                'default_nature' => 'B',
            ])
            ->assertRedirect();

        $numbering = app(LetterNumberingService::class);
        $formatted = $numbering->formatOutgoingNumber(17, '2027-01-02', 'KP.01');
        $this->assertSame('017/Ma.13.01/KP.01/01/2027', $formatted);
        $this->assertSame('pma_2026', $numbering->letterStandard());
        $this->assertSame('F4', $numbering->paperSize());

        $letter = OutgoingLetter::query()->create([
            'letter_number' => $formatted,
            'sequence_number' => 17,
            'sequence_year' => 2027,
            'letter_date' => '2027-01-02',
            'recipient' => 'Kepala Kantor Kemenag',
            'subject' => 'Laporan Bulanan',
            'body_html' => '<p>Dengan hormat, bersama ini kami sampaikan laporan.</p>',
            'status' => 'issued',
            'created_by' => $admin->id,
        ]);

        $pdfService = app(LetterPdfService::class);
        $html = $pdfService->renderOutgoingLetterHtml($letter);
        $this->assertStringContainsString('Arial, Helvetica, sans-serif', $html);
        $this->assertStringContainsString('215mm 330mm', $html);
        $this->assertStringContainsString('Lampiran', $html);
        $this->assertStringContainsString('Yth. <strong>Kepala Kantor Kemenag</strong>', $html);

        $pdfBytes = $pdfService->renderOutgoingLetterPdf($letter);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
    }
}
