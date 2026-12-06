<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard_with_school_stats(): void
    {
        $admin = User::factory()->admin()->create();
        AcademicPeriod::factory()->active()->create(['tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil']);
        Teacher::factory()->count(2)->create();
        Student::factory()->count(3)->create();
        Subject::factory()->count(4)->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('activePeriod.tahun_ajaran', '2026/2027')
                ->where('stats.teachers', 2)
                ->where('stats.students', 3)
                ->where('stats.subjects', 4)
                ->has('lan.url')
            );
    }
}
