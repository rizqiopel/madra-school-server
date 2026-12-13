<?php

namespace Tests\Feature\Cbt;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\CbtExam;
use App\Models\CbtExamAnswer;
use App\Models\CbtExamAttempt;
use App\Models\LmsAssignment;
use App\Models\LmsMaterial;
use App\Models\LmsSubmission;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\QuestionExcelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CbtAndLmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_bank_excel_template_and_import(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Teacher->value]);
        $subject = Subject::query()->create(['kode' => 'FQH', 'nama' => 'Fiqih', 'kelompok' => 'agama', 'kkm' => 75]);

        $bank = QuestionBank::query()->create([
            'title' => 'Bank Soal Fiqih 7',
            'subject_id' => $subject->id,
            'grade_level' => '7',
            'created_by' => $teacher->id,
        ]);

        $templatePath = app(QuestionExcelService::class)->generateTemplateXlsx();
        $result = app(QuestionExcelService::class)->importFromXlsx($bank, $templatePath);
        @unlink($templatePath);

        $this->assertSame(3, $result['imported']);
        $this->assertSame(3, Question::query()->where('question_bank_id', $bank->id)->count());
    }

    public function test_full_cbt_exam_flow_with_token_autosave_violation_and_grading(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Teacher->value]);
        $studentUser = User::factory()->create(['role' => UserRole::Siswa->value]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'nama' => 'Umar Faruq', 'status' => 'aktif']);
        $subject = Subject::query()->create(['kode' => 'MTK', 'nama' => 'Matematika', 'kelompok' => 'umum', 'kkm' => 75]);

        $bank = QuestionBank::query()->create([
            'title' => 'UTS Matematika',
            'subject_id' => $subject->id,
            'created_by' => $teacher->id,
        ]);

        $qMc = Question::query()->create([
            'question_bank_id' => $bank->id,
            'type' => 'multiple_choice',
            'question_text' => '2 + 3 = ?',
            'options_json' => [
                ['key' => 'A', 'text' => '4'],
                ['key' => 'B', 'text' => '5'],
            ],
            'correct_answer' => 'B',
            'points' => 10,
            'order_index' => 1,
        ]);

        $qEssay = Question::query()->create([
            'question_bank_id' => $bank->id,
            'type' => 'essay',
            'question_text' => 'Jelaskan rumus luas segitiga!',
            'correct_answer' => '1/2 x alas x tinggi',
            'points' => 20,
            'order_index' => 2,
        ]);

        $this->actingAs($teacher)
            ->post('/cbt/exams', [
                'title' => 'UTS Matematika Kelas 7',
                'question_bank_id' => $bank->id,
                'subject_id' => $subject->id,
                'duration_minutes' => 45,
                'token' => 'MADRA1',
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'show_result_immediately' => true,
                'max_tab_switches' => 3,
                'status' => 'published',
            ])
            ->assertRedirect();

        $exam = CbtExam::query()->firstOrFail();

        // Wrong token rejected
        $this->actingAs($studentUser)
            ->post("/cbt/exams/{$exam->id}/start", ['token' => 'SALAH'])
            ->assertSessionHasErrors('token');

        // Right token starts attempt
        $this->actingAs($studentUser)
            ->post("/cbt/exams/{$exam->id}/start", ['token' => 'MADRA1'])
            ->assertRedirect("/cbt/exams/{$exam->id}/take");

        $attempt = CbtExamAttempt::query()->firstOrFail();

        // Auto-save answers
        $this->actingAs($studentUser)
            ->postJson("/cbt/attempts/{$attempt->id}/answer", [
                'question_id' => $qMc->id,
                'answer_text' => 'B',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($studentUser)
            ->postJson("/cbt/attempts/{$attempt->id}/answer", [
                'question_id' => $qEssay->id,
                'answer_text' => 'Setengah dikali alas dikali tinggi.',
            ])
            ->assertOk();

        // Record tab switch violation
        $this->actingAs($studentUser)
            ->postJson("/cbt/attempts/{$attempt->id}/violation", ['reason' => 'Pindah tab'])
            ->assertOk()
            ->assertJson(['tab_switch_count' => 1]);

        // Submit exam -> MC auto-graded (10), status submitted waiting essay grading
        $this->actingAs($studentUser)
            ->post("/cbt/attempts/{$attempt->id}/submit")
            ->assertRedirect('/cbt/exams');

        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->assertEquals(10.0, $attempt->auto_score);
        $this->assertSame(1, $attempt->tab_switch_count);

        // Teacher grades essay
        $essayAnswer = CbtExamAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $qEssay->id)
            ->firstOrFail();

        $this->actingAs($teacher)
            ->post("/cbt/answers/{$essayAnswer->id}/grade", ['score_awarded' => 18])
            ->assertRedirect();

        $attempt->refresh();
        $this->assertSame('graded', $attempt->status);
        $this->assertEquals(28.0, $attempt->total_score);

        // Export results Excel
        $exportRes = $this->actingAs($teacher)
            ->get("/cbt/exams/{$exam->id}/results/export");
        $exportRes->assertOk();
        $this->assertStringContainsString("hasil-cbt-{$exam->id}.xlsx", (string) $exportRes->headers->get('content-disposition'));
    }

    public function test_lms_materials_and_assignment_submission_grading(): void
    {
        $teacher = User::factory()->create(['role' => UserRole::Teacher->value]);
        $studentUser = User::factory()->create(['role' => UserRole::Siswa->value]);
        $student = Student::factory()->create(['user_id' => $studentUser->id, 'nama' => 'Aisyah', 'status' => 'aktif']);
        $subject = Subject::query()->create(['kode' => 'ARB', 'nama' => 'Bahasa Arab', 'kelompok' => 'agama', 'kkm' => 75]);

        // Guru harus punya penugasan mengajar pada kelas & mapel tersebut.
        $period = AcademicPeriod::factory()->active()->create();
        $class = SchoolClass::factory()->create(['academic_period_id' => $period->id, 'nama' => '7A', 'tingkat' => '7']);
        $teacherProfile = Teacher::factory()->create(['user_id' => $teacher->id]);
        TeachingAssignment::query()->create([
            'academic_period_id' => $period->id,
            'class_id' => $class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacherProfile->id,
        ]);
        $student->enrollments()->create(['class_id' => $class->id, 'academic_period_id' => $period->id]);

        // Upload LMS Material
        $this->actingAs($teacher)
            ->post('/lms/materials', [
                'title' => 'Bab 1 Mufradat',
                'subject_id' => $subject->id,
                'class_id' => $class->id,
                'content' => 'Pelajari kosakata halaman 1-10.',
                'file' => UploadedFile::fake()->create('bab1.pdf', 50, 'application/pdf'),
            ])
            ->assertRedirect();

        $material = LmsMaterial::query()->firstOrFail();
        $this->actingAs($studentUser)
            ->get("/lms/materials/{$material->id}/download")
            ->assertOk();

        // Create Assignment
        $this->actingAs($teacher)
            ->post('/lms/assignments', [
                'title' => 'Tugas Terjemah',
                'subject_id' => $subject->id,
                'class_id' => $class->id,
                'instructions' => 'Terjemahkan 5 kalimat.',
                'max_score' => 100,
            ])
            ->assertRedirect();

        $assignment = LmsAssignment::query()->firstOrFail();

        // Student submits assignment
        $this->actingAs($studentUser)
            ->post("/lms/assignments/{$assignment->id}/submit", [
                'submission_text' => 'Jawaban terjemahan saya.',
            ])
            ->assertRedirect();

        $submission = LmsSubmission::query()->firstOrFail();
        $this->assertSame($student->id, $submission->student_id);

        // Teacher grades submission
        $this->actingAs($teacher)
            ->post("/lms/submissions/{$submission->id}/grade", [
                'score' => 92,
                'feedback' => 'Sangat baik, pertahankan!',
            ])
            ->assertRedirect();

        $submission->refresh();
        $this->assertEquals(92.0, $submission->score);
        $this->assertSame('Sangat baik, pertahankan!', $submission->feedback);
    }
}
