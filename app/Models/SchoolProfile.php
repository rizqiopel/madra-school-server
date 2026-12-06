<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama_sekolah
 * @property string $npsn
 * @property string $jenjang
 * @property string|null $akreditasi
 * @property string|null $alamat
 * @property string|null $telepon
 * @property string $timezone
 * @property string|null $logo_path
 */
#[Fillable([
    'nama_sekolah',
    'npsn',
    'jenjang',
    'akreditasi',
    'alamat',
    'telepon',
    'timezone',
    'logo_path',
])]
class SchoolProfile extends Model
{
    public static function current(): ?self
    {
        return self::query()->first();
    }
}
