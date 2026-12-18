<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $nama_sekolah
 * @property string|null $nsm
 * @property string $npsn
 * @property string $jenjang
 * @property string|null $akreditasi
 * @property string $status_madrasah
 * @property string|null $nama_kepala_madrasah
 * @property int|null $headmaster_teacher_id
 * @property string|null $alamat
 * @property string|null $desa
 * @property string|null $kecamatan
 * @property string|null $kabupaten
 * @property string|null $provinsi
 * @property string|null $kode_pos
 * @property string|null $telepon
 * @property string|null $email
 * @property string $timezone
 * @property string|null $logo_path
 */
#[Fillable([
    'nama_sekolah',
    'nsm',
    'npsn',
    'jenjang',
    'akreditasi',
    'status_madrasah',
    'nama_kepala_madrasah',
    'headmaster_teacher_id',
    'alamat',
    'desa',
    'kecamatan',
    'kabupaten',
    'provinsi',
    'kode_pos',
    'telepon',
    'email',
    'timezone',
    'logo_path',
])]
class SchoolProfile extends Model
{
    public static function current(): ?self
    {
        return self::query()->first();
    }

    /**
     * @return BelongsTo<Teacher, $this>
     */
    public function headmaster(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'headmaster_teacher_id');
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return route('institution.logo', ['v' => $this->updated_at->timestamp ?? 1]);
    }

    public function fullAddress(): ?string
    {
        $parts = array_values(array_filter([
            $this->alamat,
            $this->desa,
            $this->kecamatan ? 'Kec. '.$this->kecamatan : null,
            $this->kabupaten,
            $this->provinsi,
            $this->kode_pos,
        ], fn (?string $value): bool => $value !== null && trim($value) !== ''));

        if ($parts === []) {
            return null;
        }

        return implode(', ', $parts);
    }
}
