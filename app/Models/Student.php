<?php

namespace App\Models;

use App\Support\DurationFormatter;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $nisn
 * @property string|null $nism
 * @property string|null $nik
 * @property string $nama
 * @property string $jenis_kelamin
 * @property string|null $tempat_lahir
 * @property Carbon|null $tanggal_lahir
 * @property string|null $agama
 * @property string|null $alamat
 * @property string|null $telepon
 * @property Carbon|null $tanggal_masuk
 * @property string $status_masuk
 * @property string|null $foto_path
 * @property string $status
 * @property Carbon|null $tanggal_keluar
 * @property string|null $keterangan_keluar
 */
#[Fillable([
    'user_id',
    'nisn',
    'nism',
    'nik',
    'nama',
    'jenis_kelamin',
    'tempat_lahir',
    'tanggal_lahir',
    'agama',
    'alamat',
    'telepon',
    'tanggal_masuk',
    'status_masuk',
    'foto_path',
    'status',
    'tanggal_keluar',
    'keterangan_keluar',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date:Y-m-d',
            'tanggal_masuk' => 'date:Y-m-d',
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
     * @return HasMany<ClassEnrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(ClassEnrollment::class);
    }

    /**
     * @return BelongsToMany<Guardian, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'student_guardians')
            ->withPivot(['relationship', 'is_primary'])
            ->withTimestamps();
    }

    public function ageYears(): ?int
    {
        return DurationFormatter::ageYears($this->tanggal_lahir);
    }

    public function ageLabel(): ?string
    {
        return DurationFormatter::formatIndonesianDuration($this->tanggal_lahir);
    }
}
