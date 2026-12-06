<?php

namespace Tests\Feature\System;

use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\User;
use App\Services\AuditService;
use Database\Seeders\DocumentCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AuditLogAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_records_audit_log_and_updates_last_login_at_and_redacts_secrets(): void
    {
        $user = User::factory()->superAdmin()->create(['username' => 'audit.admin']);

        $this->post(route('login.store'), [
            'username' => 'audit.admin',
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertNotNull($user->refresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'login',
            'module' => 'auth',
        ]);

        $log = app(AuditService::class)->record('update', 'users', $user, null, [
            'username' => 'audit.admin',
            'password' => 'super-secret',
        ]);

        $this->assertSame('[REDACTED]', $log->new_values['password']);
    }

    public function test_archive_upload_enforces_visibility_and_logs_download_and_soft_delete(): void
    {
        $this->seed(DocumentCategorySeeder::class);
        $category = DocumentCategory::query()->firstOrFail();

        $operator = User::factory()->operator()->create();
        $siswa = User::factory()->siswa()->create();

        $pdf = UploadedFile::fake()->create('sk-madrasah.pdf', 120, 'application/pdf');

        $this->actingAs($operator)
            ->post(route('archive.documents.store'), [
                'title' => 'SK Pengangkatan Guru 2026',
                'category_id' => $category->id,
                'document_number' => '001/SK/2026',
                'visibility' => 'restricted',
                'file' => $pdf,
            ])
            ->assertRedirect(route('archive.documents.index'));

        $doc = Document::query()->firstOrFail();
        $fullPath = storage_path('app/private/'.$doc->file_path);
        $this->assertFileExists($fullPath);

        // Siswa cannot download restricted archive documents
        $this->actingAs($siswa)->get(route('archive.documents.download', $doc))->assertForbidden();

        // Operator can download and delete (soft delete)
        $this->actingAs($operator)->get(route('archive.documents.download', $doc))->assertOk();
        $this->actingAs($operator)->delete(route('archive.documents.destroy', $doc))->assertRedirect(route('archive.documents.index'));

        $this->assertSoftDeleted('documents', ['id' => $doc->id]);
        $this->assertSame(3, AuditLog::query()->where('module', 'archive')->count());

        @File::delete($fullPath);
    }
}
