<?php

namespace Tests\Feature\Master;

use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class MasterExcelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_excel_template_and_export(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['nisn' => '0099887766', 'nama' => 'Siswa Ekspor']);

        $this->actingAs($admin)
            ->get(route('master.excel.template', 'students'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=template-students.xlsx');

        $this->actingAs($admin)
            ->get(route('master.excel.export', 'students'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('master.excel.export', 'teachers'))
            ->assertOk();
    }

    public function test_excel_preview_detects_row_errors_and_commit_imports_valid_rows(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['nisn' => '0011111111', 'nama' => 'Sudah Ada']);

        $tempPath = storage_path('framework/testing/import-students-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new Writer;
        $writer->openToFile($tempPath);
        $writer->addRow(Row::fromValues(['nisn', 'nism', 'nama', 'jenis_kelamin', 'status']));
        $writer->addRow(Row::fromValues(['0022222222', '121231730001260001', 'Siti Aminah', 'P', 'aktif']));
        $writer->addRow(Row::fromValues(['0011111111', '', 'Duplikat DB', 'L', 'aktif']));
        $writer->addRow(Row::fromValues(['0033333333', '', '', 'X', 'aktif']));
        $writer->close();

        $upload = new UploadedFile($tempPath, 'students.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewResponse = $this->actingAs($admin)
            ->postJson(route('master.excel.preview', 'students'), [
                'file' => $upload,
            ])
            ->assertOk()
            ->assertJsonPath('total', 3)
            ->assertJsonPath('valid_count', 1)
            ->assertJsonPath('error_count', 2);

        $validRows = $previewResponse->json('valid_rows');

        $this->actingAs($admin)
            ->post(route('master.excel.commit', 'students'), [
                'rows' => $validRows,
            ])
            ->assertRedirect(route('master.students.index'));

        $this->assertDatabaseHas('students', [
            'nisn' => '0022222222',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
        ]);

        File::delete($tempPath);
    }

    public function test_emis_multi_sheet_student_import_creates_classes_enrolls_students_and_links_guardians(): void
    {
        $admin = User::factory()->admin()->create();
        $period = AcademicPeriod::factory()->create([
            'tahun_ajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);

        $tempPath = storage_path('framework/testing/import-emis-students-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $emisHeaders = [
            'No',
            'Nama Lengkap',
            'NISN',
            'NIK',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Tingkat - Rombel',
            'Umur',
            'Status',
            'Jenis Kelamin',
            'Alamat',
            'No Telepon',
            'Kebutuhan Khusus',
            'Disabilitas',
            'Nomor KIP/PIP',
            'Nama Ayah Kandung',
            'Nama Ibu Kandung',
            'Nama Wali',
        ];

        $writer = new Writer;
        $writer->openToFile($tempPath);

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Kelas 8 - Kelas 8A');
        $writer->addRow(Row::fromValues($emisHeaders));
        $writer->addRow(Row::fromValues([
            1, 'Ahmad Fauzi', '3120000001', "'3504010101120001", 'TULUNGAGUNG', '2012-05-10',
            'Kelas 8 - Kelas 8A', '14 th, 7 bln', 'Aktif', 'Laki-laki', 'Desa Contoh', '6281234567890',
            'Tidak Ada', 'Tidak Ada', '', 'Budi Santoso', 'Siti Rahma', 'Budi Santoso',
        ]));

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Kelas 8 - Kelas 8B');
        $writer->addRow(Row::fromValues($emisHeaders));
        $writer->addRow(Row::fromValues([
            1, 'Aisyah Putri', '3120000002', "'3504010101120002", 'TULUNGAGUNG', '2012-08-15',
            'Kelas 8 - Kelas 8B', '14 th, 4 bln', 'Aktif', 'Perempuan', 'Desa Contoh 2', '0',
            'Tidak Ada', 'Tidak Ada', '', 'Hasan', 'Aminah', 'Paman Ali',
        ]));

        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Tanpa Kelas atau Rombel');
        $writer->addRow(Row::fromValues($emisHeaders));
        $writer->addRow(Row::fromValues([
            1, 'Rizki Pratama', '3120000003', "'3504010101120003", 'TULUNGAGUNG', '2012-10-26',
            'Kelas 8', '14 th, 1 bln', 'Aktif Tanpa Rombel', 'Laki-laki', 'Desa Contoh 3', '6285123456789',
            'Tidak Ada', 'Tidak Ada', '', 'Joko', 'Rina', 'Joko',
        ]));

        $writer->close();

        $upload = new UploadedFile($tempPath, 'Daftar_Siswa.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->actingAs($admin)
            ->postJson(route('master.excel.preview', 'students'), ['file' => $upload])
            ->assertOk()
            ->assertJsonPath('detected_format', 'emis')
            ->assertJsonPath('sheets_read', 3)
            ->assertJsonPath('total', 3)
            ->assertJsonPath('valid_count', 3)
            ->assertJsonPath('error_count', 0);

        $this->assertEqualsCanonicalizing(['Kelas 8A', 'Kelas 8B'], $preview->json('classes_detected'));

        $this->actingAs($admin)
            ->post(route('master.excel.commit', 'students'), [
                'rows' => $preview->json('valid_rows'),
            ])
            ->assertRedirect(route('master.students.index'));

        // Verify students & apostrophe/phone sanitization
        $student1 = Student::query()->where('nisn', '3120000001')->firstOrFail();
        $this->assertSame('3504010101120001', $student1->nik);
        $this->assertSame('L', $student1->jenis_kelamin);
        $this->assertSame(2, $student1->guardians()->count()); // Ayah & Ibu (Wali == Ayah not duplicated)

        $student2 = Student::query()->where('nisn', '3120000002')->firstOrFail();
        $this->assertNull($student2->telepon); // "0" normalized to null
        $this->assertSame(3, $student2->guardians()->count()); // Ayah, Ibu, Wali (distinct)

        $student3 = Student::query()->where('nisn', '3120000003')->firstOrFail();
        $this->assertSame('aktif', $student3->status);
        $this->assertSame(0, $student3->enrollments()->count()); // Tanpa Kelas atau Rombel

        // Verify auto-created classes & enrollments
        $class8A = SchoolClass::query()->where('academic_period_id', $period->id)->where('nama', 'Kelas 8A')->firstOrFail();
        $class8B = SchoolClass::query()->where('academic_period_id', $period->id)->where('nama', 'Kelas 8B')->firstOrFail();
        $this->assertSame('Kelas 8', $class8A->tingkat);
        $this->assertDatabaseHas('class_enrollments', [
            'student_id' => $student1->id,
            'class_id' => $class8A->id,
            'academic_period_id' => $period->id,
        ]);
        $this->assertDatabaseHas('class_enrollments', [
            'student_id' => $student2->id,
            'class_id' => $class8B->id,
            'academic_period_id' => $period->id,
        ]);

        File::delete($tempPath);
    }

    public function test_emis_multi_sheet_gtk_import_reads_guru_and_tendik_sheets(): void
    {
        $admin = User::factory()->admin()->create();

        $tempPath = storage_path('framework/testing/import-emis-gtk-'.uniqid().'.xlsx');
        File::ensureDirectoryExists(dirname($tempPath));

        $writer = new Writer;
        $writer->openToFile($tempPath);

        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Guru');
        $writer->addRow(Row::fromValues([
            'Nama Lengkap', 'NIK', 'NUPTK', 'Status Kepegawaian', 'NIP', 'Jenis Kelamin',
            'Tempat Lahir', 'Tanggal Lahir', 'Nomor Handphone', 'Email',
            'Email Akun Madrasah Digital', 'Password Awal', 'Tugas', 'Mata Pelajaran', 'Penempatan', 'Total JTM',
        ]));
        $writer->addRow(Row::fromValues([
            'Ustadz Ahmad, S.Pd.', "'3504010101850001", "'1234567890123456", 'Non PNS', '', 'Laki-laki',
            'TULUNGAGUNG', '1985-06-27', "'6281234567890", 'ahmad@example.com',
            'ahmad@madrasah.kemenag.go.id', 'Secret123#', 'Wali Kelas', '', 'Satminkal', '24',
        ]));

        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Tenaga Kependidikan');
        $writer->addRow(Row::fromValues([
            'Nama Lengkap', 'NIK', 'NUPTK', 'Status Kepegawaian', 'NIP', 'Jenis Kelamin',
            'Tempat Lahir', 'Tanggal Lahir', 'Nomor Handphone', 'Email',
            'Email Akun Madrasah Hebat', 'Tugas', 'Total JTM',
        ]));
        $writer->addRow(Row::fromValues([
            'Siti Operator', "'3504010101900002", '', 'Non PNS', '', 'Perempuan',
            'TULUNGAGUNG', '1990-11-18', "'6285712345678", 'siti@example.com',
            'siti@madrasah.kemenag.go.id', '', '',
        ]));

        $writer->close();

        $upload = new UploadedFile($tempPath, 'Daftar_GTK.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->actingAs($admin)
            ->postJson(route('master.excel.preview', 'teachers'), ['file' => $upload])
            ->assertOk()
            ->assertJsonPath('detected_format', 'emis')
            ->assertJsonPath('sheets_read', 2)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('valid_count', 2)
            ->assertJsonPath('error_count', 0);

        $this->actingAs($admin)
            ->post(route('master.excel.commit', 'teachers'), [
                'rows' => $preview->json('valid_rows'),
            ])
            ->assertRedirect(route('master.teachers.index'));

        $guru = Teacher::query()->where('nik', '3504010101850001')->firstOrFail();
        $this->assertSame('1234567890123456', $guru->nuptk);
        $this->assertSame('Non-ASN', $guru->jenis_kepegawaian);
        $this->assertSame('guru', $guru->kategori_gtk);
        $this->assertSame('Wali Kelas', $guru->jabatan);
        $this->assertSame('6281234567890', $guru->telepon);

        $tendik = Teacher::query()->where('nik', '3504010101900002')->firstOrFail();
        $this->assertSame('tenaga_kependidikan', $tendik->kategori_gtk);
        $this->assertSame('Tenaga Kependidikan', $tendik->jabatan);
        $this->assertSame('P', $tendik->jenis_kelamin);

        File::delete($tempPath);
    }
}
