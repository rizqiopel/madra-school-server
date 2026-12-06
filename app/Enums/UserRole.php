<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case KepalaSekolah = 'kepala_sekolah';
    case Guru = 'guru';
    case StafTu = 'staf_tu';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::KepalaSekolah => 'Kepala Sekolah',
            self::Guru => 'Guru',
            self::StafTu => 'Staf TU',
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
}
