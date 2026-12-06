<?php

namespace Tests;

use App\Models\SchoolProfile;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected bool $withDefaultSchoolProfile = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->withDefaultSchoolProfile && Schema::hasTable('school_profiles') && SchoolProfile::current() === null) {
            SchoolProfile::query()->create([
                'nama_sekolah' => 'SMAN 1 MADRA Testing',
                'npsn' => '99999999',
                'jenjang' => 'SMA',
                'akreditasi' => 'A',
                'timezone' => 'Asia/Jakarta',
            ]);
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
