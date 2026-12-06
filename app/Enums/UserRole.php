<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Headmaster = 'headmaster';
    case Operator = 'operator';
    case HeadOfAdministration = 'head_of_administration';
    case Teacher = 'teacher';
    case Treasurer = 'treasurer';
    case Staff = 'staff';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Headmaster => 'Kepala Madrasah',
            self::Operator => 'Operator Madrasah',
            self::HeadOfAdministration => 'Kepala Tata Usaha',
            self::Teacher => 'Guru / Wali Kelas',
            self::Treasurer => 'Bendahara',
            self::Staff => 'Staf Administrasi',
            self::Siswa => 'Siswa',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $role): array => ['value' => $role->value, 'label' => $role->label()],
            self::cases(),
        );
    }
}
