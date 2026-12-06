<?php

namespace App\Models;

use App\Support\DurationFormatter;
use Database\Factories\TeacherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $nip
 * @property string|null $nuptk
 * @property string|null $nik
 * @property string $nama
 * @property string|null $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property Carbon|null $tanggal_lahir
 * @property Carbon|null $tanggal_mulai_tugas
 * @property string|null $telepon
 * @property string|null $email
 * @property string|null $jenis_kepegawaian
 * @property string $kategori_gtk
 * @property string|null $jabatan
 * @property string|null $pendidikan
 * @property string|null $alamat
 * @property string|null $foto_path
 * @property string $status
 * @property Carbon|null $tanggal_keluar
 * @property string|null $keterangan_keluar
 */
#[Fillable([
    'user_id',
    'nip',
    'nuptk',
    'nik',
    'nama',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'tanggal_mulai_tugas',
    'telepon',
    'email',
    'jenis_kepegawaian',
    'kategori_gtk',
    'jabatan',
    'pendidikan',
    'alamat',
    'foto_path',
    'status',
    'tanggal_keluar',
    'keterangan_keluar',
])]
class Teacher extends Model
{
    /** @use HasFactory<TeacherFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_mulai_tugas' => 'date:Y-m-d',
            'tanggal_keluar' => 'date:Y-m-d',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<SchoolClass, $this>
     */
    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'wali_kelas_id');
    }

    /**
     * @return HasMany<EmployeeAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeAssignment::class);
    }

    public function ageYears(): ?int
    {
        return DurationFormatter::ageYears($this->tanggal_lahir);
    }

    public function ageLabel(): ?string
    {
        return DurationFormatter::formatIndonesianDuration($this->tanggal_lahir);
    }

    public function serviceDurationLabel(): ?string
    {
        $endDate = $this->status !== 'aktif' && $this->tanggal_keluar !== null
            ? $this->tanggal_keluar
            : null;

        return DurationFormatter::formatIndonesianDuration($this->tanggal_mulai_tugas, $endDate);
    }
}
