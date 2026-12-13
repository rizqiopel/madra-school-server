<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AcademicPeriod;
use App\Models\SchoolClass;
use App\Models\TeachingAssignment;
use App\Models\User;

/**
 * Membatasi data akademik guru pada penugasan mengajar (teaching_assignments)
 * dan kelas yang ia jadikan wali kelas. Role administrasi melihat semua data.
 */
class TeacherScopeService
{
    /**
     * Role yang tidak dibatasi scope guru.
     *
     * @var list<UserRole>
     */
    private const BYPASS_ROLES = [
        UserRole::SuperAdmin,
        UserRole::Headmaster,
        UserRole::Operator,
        UserRole::HeadOfAdministration,
    ];

    /** @var array<string, list<int>> */
    private array $classCache = [];

    /** @var array<string, list<int>> */
    private array $subjectCache = [];

    /** @var array<string, list<int>> */
    private array $homeroomCache = [];

    /** @var array<string, list<int>> */
    private array $pairCache = [];

    public function bypasses(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::BYPASS_ROLES);
    }

    public function teacherId(?User $user): ?int
    {
        if ($user === null) {
            return null;
        }

        $teacherId = $user->teacher()->value('id');

        return is_numeric($teacherId) ? (int) $teacherId : null;
    }

    /**
     * @return list<int>|null Null berarti tanpa batasan (role administrasi).
     */
    public function allowedClassIds(?User $user, ?int $periodId = null): ?array
    {
        if ($this->bypasses($user)) {
            return null;
        }

        $teacherId = $this->teacherId($user);
        if ($teacherId === null) {
            return [];
        }

        $periodId = $this->resolvePeriodId($periodId);
        $key = "{$teacherId}:{$periodId}";

        if (! isset($this->classCache[$key])) {
            $assigned = $this->assignedPairs($teacherId, $periodId);
            $homeroom = $this->homeroomClassIds($user, $periodId);
            $this->classCache[$key] = $this->uniqueInts([
                ...array_column($assigned, 'class_id'),
                ...$homeroom,
            ]);
        }

        return $this->classCache[$key];
    }

    /**
     * @return list<int>|null Null berarti tanpa batasan (role administrasi).
     */
    public function taughtSubjectIds(?User $user, ?int $periodId = null): ?array
    {
        if ($this->bypasses($user)) {
            return null;
        }

        $teacherId = $this->teacherId($user);
        if ($teacherId === null) {
            return [];
        }

        $periodId = $this->resolvePeriodId($periodId);
        $key = "{$teacherId}:{$periodId}";

        if (! isset($this->subjectCache[$key])) {
            $this->subjectCache[$key] = $this->uniqueInts(array_column(
                $this->assignedPairs($teacherId, $periodId),
                'subject_id',
            ));
        }

        return $this->subjectCache[$key];
    }

    /**
     * @return list<int>
     */
    public function homeroomClassIds(?User $user, ?int $periodId = null): array
    {
        $teacherId = $this->teacherId($user);
        if ($teacherId === null) {
            return [];
        }

        $periodId = $this->resolvePeriodId($periodId);
        $key = "{$teacherId}:{$periodId}";

        if (! isset($this->homeroomCache[$key])) {
            $this->homeroomCache[$key] = array_values(SchoolClass::query()
                ->where('wali_kelas_id', $teacherId)
                ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all());
        }

        return $this->homeroomCache[$key];
    }

    public function canAccessClass(?User $user, int $classId, ?int $periodId = null): bool
    {
        $allowed = $this->allowedClassIds($user, $periodId);

        return $allowed === null || in_array($classId, $allowed, true);
    }

    public function isHomeroomOf(?User $user, int $classId, ?int $periodId = null): bool
    {
        return in_array($classId, $this->homeroomClassIds($user, $periodId), true);
    }

    public function canTeach(?User $user, int $classId, int $subjectId, ?int $periodId = null): bool
    {
        if ($this->bypasses($user)) {
            return true;
        }

        $teacherId = $this->teacherId($user);
        if ($teacherId === null) {
            return false;
        }

        $periodId = $this->resolvePeriodId($periodId);
        $key = "{$teacherId}:{$periodId}";

        if (! isset($this->pairCache[$key])) {
            $this->pairCache[$key] = array_map(
                fn (array $pair): int => $pair['class_id'] * 100000 + $pair['subject_id'],
                $this->assignedPairs($teacherId, $periodId),
            );
        }

        return in_array($classId * 100000 + $subjectId, $this->pairCache[$key], true);
    }

    /**
     * @return list<array{class_id: int, subject_id: int}>
     */
    private function assignedPairs(int $teacherId, int $periodId): array
    {
        return array_values(TeachingAssignment::query()
            ->where('teacher_id', $teacherId)
            ->when($periodId > 0, fn ($q) => $q->where('academic_period_id', $periodId))
            ->get(['class_id', 'subject_id'])
            ->map(fn (TeachingAssignment $ta): array => [
                'class_id' => (int) $ta->class_id,
                'subject_id' => (int) $ta->subject_id,
            ])
            ->all());
    }

    private function resolvePeriodId(?int $periodId): int
    {
        if ($periodId !== null && $periodId > 0) {
            return $periodId;
        }

        return (int) (AcademicPeriod::active()->id ?? 0);
    }

    /**
     * @param  array<int, mixed>  $values
     * @return list<int>
     */
    private function uniqueInts(array $values): array
    {
        $ints = array_map(fn ($value): int => (int) $value, $values);

        return array_values(array_unique($ints));
    }
}
