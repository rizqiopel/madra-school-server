<?php

namespace Tests\Feature\Master;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherAndStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_teacher_provision_account_and_reset_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('master.teachers.store'), [
                'nip' => '198501012010011001',
                'nuptk' => '1234567890123456',
                'nama' => 'Budi Santoso, S.Pd.',
                'telepon' => '081234567890',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('master.teachers.index'));

        $teacher = Teacher::query()->firstOrFail();

        $this->actingAs($admin)
            ->post(route('master.teachers.generate-account', $teacher))
            ->assertRedirect(route('master.teachers.index'));

        $teacher->refresh();
        $this->assertNotNull($teacher->user);
        $this->assertSame('198501012010011001', $teacher->user->username);
        $this->assertSame(UserRole::Teacher, $teacher->user->role);

        $this->actingAs($admin)
            ->post(route('master.teachers.reset-password', $teacher), [
                'password' => 'sandibaru123',
            ])
            ->assertRedirect(route('master.teachers.index'));

        $this->assertTrue(Hash::check('sandibaru123', $teacher->user->refresh()->password));
    }

    public function test_bulk_student_account_provisioning_creates_nisn_logins_and_blocks_duplicate_nisn(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['nisn' => '0012345678', 'nama' => 'Ani']);
        Student::factory()->create(['nisn' => '0012345679', 'nama' => 'Budi']);

        $this->actingAs($admin)
            ->post(route('master.students.generate-all-accounts'))
            ->assertRedirect(route('master.students.index'));

        $this->assertDatabaseHas('users', ['username' => '0012345678', 'role' => 'siswa']);
        $this->assertDatabaseHas('users', ['username' => '0012345679', 'role' => 'siswa']);

        $this->actingAs($admin)
            ->post(route('master.students.store'), [
                'nisn' => '0012345678',
                'nama' => 'Duplikat',
                'jenis_kelamin' => 'L',
                'status' => 'aktif',
            ])
            ->assertSessionHasErrors('nisn');
    }
}
