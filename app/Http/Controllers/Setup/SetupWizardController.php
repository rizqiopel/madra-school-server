<?php

namespace App\Http\Controllers\Setup;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\StoreSetupRequest;
use App\Models\SchoolProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\DocumentCategorySeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class SetupWizardController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        if (SchoolProfile::current() !== null) {
            return redirect()->route(Auth::check() ? 'dashboard' : 'login');
        }

        return Inertia::render('setup/index', [
            'jenjangOptions' => ['RA', 'MI', 'MTs', 'MA', 'MAK'],
            'akreditasiOptions' => ['A', 'B', 'C', 'Belum Terakreditasi'],
            'statusOptions' => ['Negeri', 'Swasta'],
            'timezoneOptions' => [
                ['value' => 'Asia/Jakarta', 'label' => 'WIB — Asia/Jakarta (UTC+7)'],
                ['value' => 'Asia/Makassar', 'label' => 'WITA — Asia/Makassar (UTC+8)'],
                ['value' => 'Asia/Jayapura', 'label' => 'WIT — Asia/Jayapura (UTC+9)'],
            ],
        ]);
    }

    public function store(StoreSetupRequest $request): RedirectResponse
    {
        if (SchoolProfile::current() !== null) {
            return redirect()->route('login');
        }

        $validated = $request->validated();
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $dir = storage_path('app/public/uploads/logo');
            File::ensureDirectoryExists($dir);

            $file = $request->file('logo');
            $filename = 'madrasah-logo-'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $logoPath = 'uploads/logo/'.$filename;
        }

        $admin = DB::transaction(function () use ($validated, $logoPath): User {
            (new RolePermissionSeeder)->run();
            (new DocumentCategorySeeder)->run();

            SchoolProfile::query()->create([
                'nama_sekolah' => $validated['nama_sekolah'],
                'nsm' => $validated['nsm'] ?? null,
                'npsn' => $validated['npsn'],
                'jenjang' => $validated['jenjang'],
                'akreditasi' => $validated['akreditasi'] ?? null,
                'status_madrasah' => $validated['status_madrasah'] ?? 'Swasta',
                'alamat' => $validated['alamat'] ?? null,
                'telepon' => $validated['telepon'] ?? null,
                'timezone' => $validated['timezone'],
                'logo_path' => $logoPath,
            ]);

            SystemSetting::setValue('lan_port', '3001');
            SystemSetting::setValue('tunnel_enabled', '0');

            $admin = User::query()->create([
                'username' => $validated['admin_username'],
                'name' => $validated['admin_name'],
                'email' => $validated['admin_email'] ?? null,
                'password' => $validated['admin_password'],
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
            ]);

            $admin->syncRoles([UserRole::SuperAdmin]);

            return $admin;
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('status', 'Setup awal sekolah berhasil disimpan.');
    }
}
