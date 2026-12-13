<?php

namespace App\Http\Controllers\System;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\User;
use App\Services\UserRoleGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly UserRoleGuardService $roleGuard,
    ) {}

    public function index(Request $request): Response
    {
        $users = User::query()
            ->with([
                'roles:id,name',
                'teacher:id,user_id,nama,jabatan',
                'student:id,user_id,nama,nisn',
            ])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'username' => $user->username,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'roles' => $user->roleSlugs(),
                'is_active' => $user->is_active,
                'last_login_at' => $user->last_login_at?->format('Y-m-d H:i'),
                'teacher_id' => $user->teacher?->id,
                'linked_profile' => $user->teacher
                    ? "Guru/Tendik: {$user->teacher->nama}".($user->teacher->jabatan ? " ({$user->teacher->jabatan})" : '')
                    : ($user->student ? "Siswa: {$user->student->nama} ({$user->student->nisn})" : null),
            ]);

        $teachers = Teacher::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'user_id', 'nama', 'jabatan', 'email'])
            ->map(fn (Teacher $teacher): array => [
                'id' => $teacher->id,
                'user_id' => $teacher->user_id,
                'nama' => $teacher->nama,
                'jabatan' => $teacher->jabatan,
                'email' => $teacher->email,
            ]);

        return Inertia::render('system/users/index', [
            'users' => $users,
            'teachers' => $teachers,
            'roleOptions' => UserRole::options(),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
            'email' => $request->filled('email') ? Str::lower(trim((string) $request->input('email'))) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]+$/', 'min:3', 'max:80', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['sometimes', 'boolean'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'roles.required' => 'Pilih minimal satu peran (role).',
        ]);

        DB::transaction(function () use ($validated): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'password' => $validated['password'],
                'role' => $validated['roles'][0],
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $user->syncRoles($validated['roles']);

            if (! empty($validated['teacher_id'])) {
                Teacher::query()
                    ->whereKey($validated['teacher_id'])
                    ->whereNull('user_id')
                    ->update(['user_id' => $user->id]);
            }
        });

        return redirect()
            ->route('system.users.index')
            ->with('status', "Pengguna {$validated['name']} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
            'email' => $request->filled('email') ? Str::lower(trim((string) $request->input('email'))) : null,
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9._-]+$/', 'min:3', 'max:80', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['required', 'boolean'],
            'teacher_id' => ['nullable', 'integer', 'exists:teachers,id'],
        ]);

        if ($request->user()?->id === $user->id && ! $validated['is_active']) {
            return redirect()
                ->route('system.users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($this->roleGuard->wouldRemoveLastSuperAdmin($user, $validated['roles'], (bool) $validated['is_active'])) {
            return redirect()
                ->route('system.users.index')
                ->with('error', 'Tidak dapat menurunkan atau menonaktifkan super admin aktif terakhir. Tambahkan super admin lain terlebih dahulu.');
        }

        DB::transaction(function () use ($user, $validated): void {
            $user->update([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'is_active' => (bool) $validated['is_active'],
            ]);

            $user->syncRoles($validated['roles']);

            if (array_key_exists('teacher_id', $validated)) {
                Teacher::query()
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $validated['teacher_id'] ?? 0)
                    ->update(['user_id' => null]);

                if (! empty($validated['teacher_id'])) {
                    Teacher::query()
                        ->whereKey($validated['teacher_id'])
                        ->where(function ($q) use ($user): void {
                            $q->whereNull('user_id')->orWhere('user_id', $user->id);
                        })
                        ->update(['user_id' => $user->id]);
                }
            }
        });

        return redirect()
            ->route('system.users.index')
            ->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user->update(['password' => $validated['password']]);

        return redirect()
            ->route('system.users.index')
            ->with('status', "Kata sandi untuk {$user->name} berhasil direset.");
    }
}
