<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountProvisioningService
{
    public const DEFAULT_TEACHER_PASSWORD = 'guru1234';

    /**
     * @return array{user: User, password: string}
     */
    public function provisionTeacher(Teacher $teacher, ?string $plainPassword = null): array
    {
        if ($teacher->user !== null) {
            return ['user' => $teacher->user, 'password' => ''];
        }

        $baseUsername = $teacher->nip ?: ($teacher->nuptk ?: Str::slug($teacher->nama, '.'));
        $username = $this->uniqueUsername($baseUsername !== '' ? $baseUsername : 'guru');
        $password = $plainPassword ?? self::DEFAULT_TEACHER_PASSWORD;

        $user = DB::transaction(function () use ($teacher, $username, $password): User {
            $user = User::query()->create([
                'username' => $username,
                'name' => $teacher->nama,
                'email' => null,
                'password' => $password,
                'role' => UserRole::Teacher,
                'is_active' => $teacher->status === 'aktif',
            ]);

            $user->syncRoles([UserRole::Teacher]);
            $teacher->update(['user_id' => $user->id]);

            return $user;
        });

        return ['user' => $user, 'password' => $password];
    }

    /**
     * @return array{user: User, password: string}
     */
    public function provisionStudent(Student $student, ?string $plainPassword = null): array
    {
        if ($student->user !== null) {
            return ['user' => $student->user, 'password' => ''];
        }

        $username = $this->uniqueUsername($student->nisn);
        $password = $plainPassword ?? (strlen($student->nisn) >= 8 ? $student->nisn : str_pad($student->nisn, 8, '0'));

        $user = DB::transaction(function () use ($student, $username, $password): User {
            $user = User::query()->create([
                'username' => $username,
                'name' => $student->nama,
                'email' => null,
                'password' => $password,
                'role' => UserRole::Siswa,
                'is_active' => $student->status === 'aktif',
            ]);

            $user->syncRoles([UserRole::Siswa]);
            $student->update(['user_id' => $user->id]);

            return $user;
        });

        return ['user' => $user, 'password' => $password];
    }

    public function provisionTeachersBulk(): int
    {
        $teachers = Teacher::query()
            ->whereNull('user_id')
            ->where('status', 'aktif')
            ->get();

        $created = 0;

        DB::transaction(function () use ($teachers, &$created): void {
            foreach ($teachers as $teacher) {
                $this->provisionTeacher($teacher);
                $created++;
            }
        });

        return $created;
    }

    public function provisionStudentsBulk(): int
    {
        $students = Student::query()
            ->whereNull('user_id')
            ->where('status', 'aktif')
            ->get();

        $created = 0;

        DB::transaction(function () use ($students, &$created): void {
            foreach ($students as $student) {
                $this->provisionStudent($student);
                $created++;
            }
        });

        return $created;
    }

    public function resetPassword(User $user, string $newPassword): void
    {
        $user->update([
            'password' => $newPassword,
        ]);
    }

    protected function uniqueUsername(string $base): string
    {
        $normalized = Str::lower(preg_replace('/[^a-zA-Z0-9._-]+/', '', $base) ?: 'user');
        $candidate = $normalized;
        $suffix = 1;

        while (User::query()->where('username', $candidate)->exists()) {
            $candidate = "{$normalized}{$suffix}";
            $suffix++;
        }

        return $candidate;
    }
}
