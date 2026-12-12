<?php

namespace Tests\Feature\Ai;

use App\Enums\UserRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AuditLog;
use App\Models\SchoolAgenda;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AiConfigService;
use App\Services\AiPiiRedactor;
use App\Services\AiToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(UserRole $role): User
    {
        $user = User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
        $user->syncRoles([$role]);

        return $user;
    }

    public function test_ai_is_disabled_by_default_and_settings_encrypt_api_key(): void
    {
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);
        $siswa = $this->createUserWithRole(UserRole::Siswa);

        $configService = app(AiConfigService::class);
        $this->assertFalse($configService->isEnabled());

        $this->actingAs($siswa)->get('/system/ai')->assertForbidden();
        $this->actingAs($siswa)->get('/ai/assistant')->assertForbidden();

        $this->actingAs($admin)->get('/system/ai')->assertOk();

        $this->actingAs($admin)
            ->post('/system/ai', [
                'enabled' => true,
                'provider' => 'openai',
                'base_url' => 'https://api.openai.com/v1',
                'model' => 'gpt-4o-mini',
                'api_key' => 'sk-secret-madra-test-key-12345',
                'redact_pii' => true,
                'max_tokens' => 1024,
                'timeout' => 45,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($configService->isEnabled());

        $storedRaw = (string) SystemSetting::getValue(AiConfigService::SETTING_API_KEY);
        $this->assertNotSame('', $storedRaw);
        $this->assertNotSame('sk-secret-madra-test-key-12345', $storedRaw);
        $this->assertSame('sk-secret-madra-test-key-12345', $configService->decryptedApiKey());
    }

    public function test_pii_redactor_masks_nik_phone_and_email(): void
    {
        $redactor = app(AiPiiRedactor::class);
        $result = $redactor->redact('Hubungi Ahmad NIK 3201012345678901 di 081234567890 atau ahmad@madrasah.sch.id');

        $this->assertTrue($result['redacted']);
        $this->assertStringContainsString('[NIK_DISAMARKAN]', $result['text']);
        $this->assertStringContainsString('[HP_DISAMARKAN]', $result['text']);
        $this->assertStringContainsString('[EMAIL_DISAMARKAN]', $result['text']);
        $this->assertStringNotContainsString('3201012345678901', $result['text']);
        $this->assertStringNotContainsString('081234567890', $result['text']);
    }

    public function test_tool_registry_enforces_rbac_for_finance_tool(): void
    {
        $teacher = $this->createUserWithRole(UserRole::Teacher);
        $treasurer = $this->createUserWithRole(UserRole::Treasurer);
        $registry = app(AiToolRegistry::class);

        $teacherToolNames = array_map(
            fn (array $t): string => (string) $t['function']['name'],
            $registry->definitionsFor($teacher)
        );
        $treasurerToolNames = array_map(
            fn (array $t): string => (string) $t['function']['name'],
            $registry->definitionsFor($treasurer)
        );

        $this->assertNotContains('get_finance_summary', $teacherToolNames);
        $this->assertContains('get_finance_summary', $treasurerToolNames);

        $denied = $registry->execute($teacher, 'get_finance_summary');
        $this->assertArrayHasKey('error', $denied);

        $allowed = $registry->execute($treasurer, 'get_finance_summary');
        $this->assertArrayHasKey('total_saldo_kas', $allowed);
    }

    public function test_ai_chat_handles_tool_calling_pii_redaction_and_audit_log(): void
    {
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);

        app(AiConfigService::class)->saveConfig([
            'enabled' => true,
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-test-token',
            'redact_pii' => true,
            'max_tokens' => 512,
            'timeout' => 30,
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'role' => 'assistant',
                                'content' => null,
                                'tool_calls' => [
                                    [
                                        'id' => 'call_overview_1',
                                        'type' => 'function',
                                        'function' => [
                                            'name' => 'get_school_overview',
                                            'arguments' => '{}',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'choices' => [
                        [
                            'message' => [
                                'role' => 'assistant',
                                'content' => 'Ringkasan madrasah berhasil diambil melalui tool resmi.',
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->post('/ai/send', [
                'prompt' => 'Ringkas profil madrasah untuk laporan wali NIK 3201012345678901',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $conversation = AiConversation::query()->where('user_id', $admin->id)->firstOrFail();
        $assistantMsg = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('role', 'assistant')
            ->firstOrFail();

        $this->assertSame('Ringkasan madrasah berhasil diambil melalui tool resmi.', $assistantMsg->content);
        $this->assertSame(['get_school_overview'], $assistantMsg->tools_used);
        $this->assertTrue($assistantMsg->pii_redacted);

        // Pastikan NIK tidak pernah dikirim mentah ke provider cloud
        Http::assertSent(function ($request): bool {
            $body = json_encode($request->data()) ?: '';

            return ! str_contains($body, '3201012345678901');
        });

        // Pastikan interaksi dicatat di audit_logs
        $this->assertTrue(
            AuditLog::query()->where('module', 'ai')->where('action', 'ai_chat')->exists()
        );
    }

    public function test_admin_can_test_ai_provider_connection(): void
    {
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);

        app(AiConfigService::class)->saveConfig([
            'enabled' => false,
            'provider' => 'ollama',
            'base_url' => 'http://127.0.0.1:11434/v1',
            'model' => 'llama3.2',
            'redact_pii' => true,
            'max_tokens' => 512,
            'timeout' => 20,
        ]);

        Http::fake([
            'http://127.0.0.1:11434/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['role' => 'assistant', 'content' => 'OK']],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post('/system/ai/test')
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_tool_registry_enforces_module_rbac_agenda_visibility_and_multi_role(): void
    {
        $teacher = $this->createUserWithRole(UserRole::Teacher);
        $treasurer = $this->createUserWithRole(UserRole::Treasurer);
        $operator = $this->createUserWithRole(UserRole::Operator);
        $headmaster = $this->createUserWithRole(UserRole::Headmaster);

        $multiRole = User::factory()->create(['role' => UserRole::Teacher, 'is_active' => true]);
        $multiRole->syncRoles([UserRole::Teacher, UserRole::Siswa]);

        $registry = app(AiToolRegistry::class);
        $namesFor = fn (User $u): array => array_map(
            fn (array $t): string => (string) $t['function']['name'],
            $registry->definitionsFor($u)
        );

        // Archive search hanya untuk super_admin, headmaster, operator
        $this->assertNotContains('search_documents', $namesFor($teacher));
        $this->assertNotContains('search_documents', $namesFor($treasurer));
        $this->assertContains('search_documents', $namesFor($operator));
        $this->assertArrayHasKey('error', $registry->execute($teacher, 'search_documents', ['query' => 'SK']));

        // Attendance tidak terbuka untuk treasurer
        $this->assertNotContains('get_attendance_summary', $namesFor($treasurer));
        $this->assertArrayHasKey('error', $registry->execute($treasurer, 'get_attendance_summary'));
        $this->assertContains('get_attendance_summary', $namesFor($teacher));

        // Multi-role (guru + siswa) tetap mendapat tool guru
        $this->assertContains('get_inventory_summary', $namesFor($multiRole));
        $this->assertArrayNotHasKey('error', $registry->execute($multiRole, 'get_inventory_summary'));

        // Visibilitas agenda leaders_only & statistik surat hanya untuk role pengelola surat
        SchoolAgenda::query()->create([
            'title' => 'Rapat Pimpinan Rahasia',
            'category' => 'rapat',
            'start_at' => now()->addDay(),
            'visibility' => 'leaders_only',
        ]);
        SchoolAgenda::query()->create([
            'title' => 'Rapat Guru Rutin',
            'category' => 'rapat',
            'start_at' => now()->addDays(2),
            'visibility' => 'staff_only',
        ]);

        $teacherCorr = $registry->execute($teacher, 'get_correspondence_summary');
        $this->assertArrayNotHasKey('surat_masuk_bulan_ini', $teacherCorr);
        $teacherAgendaTitles = array_column($teacherCorr['agenda_terdekat'], 'judul');
        $this->assertContains('Rapat Guru Rutin', $teacherAgendaTitles);
        $this->assertNotContains('Rapat Pimpinan Rahasia', $teacherAgendaTitles);

        $headmasterCorr = $registry->execute($headmaster, 'get_correspondence_summary');
        $this->assertArrayHasKey('surat_masuk_bulan_ini', $headmasterCorr);
        $headmasterAgendaTitles = array_column($headmasterCorr['agenda_terdekat'], 'judul');
        $this->assertContains('Rapat Pimpinan Rahasia', $headmasterAgendaTitles);
    }

    public function test_pii_redactor_masks_nism_nisn_formatted_phone_and_assistant_history(): void
    {
        $redactor = app(AiPiiRedactor::class);
        $result = $redactor->redact(
            'NISM 123456789012345678, NISN: 0081234567, HP 0812-3456-7890 atau +62 813 9876 5432.'
        );

        $this->assertTrue($result['redacted']);
        $this->assertStringContainsString('[NISM_NIP_DISAMARKAN]', $result['text']);
        $this->assertStringContainsString('[NISN_DISAMARKAN]', $result['text']);
        $this->assertStringContainsString('[HP_DISAMARKAN]', $result['text']);
        $this->assertStringNotContainsString('123456789012345678', $result['text']);
        $this->assertStringNotContainsString('0081234567', $result['text']);
        $this->assertStringNotContainsString('0812-3456-7890', $result['text']);
        $this->assertStringNotContainsString('813 9876 5432', $result['text']);

        // Pastikan riwayat pesan assistant lama juga disamarkan saat dikirim ke provider cloud
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);
        app(AiConfigService::class)->saveConfig([
            'enabled' => true,
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-test-token',
            'redact_pii' => true,
            'max_tokens' => 512,
            'timeout' => 30,
        ]);

        $conversation = AiConversation::query()->create([
            'user_id' => $admin->id,
            'title' => 'Riwayat Lama Lokal',
            'last_message_at' => now()->subHour(),
        ]);
        AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => 'Data wali sebelumnya NIK 3201012345678999 dan HP 0812-9999-8888.',
        ]);

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['role' => 'assistant', 'content' => 'Lanjutan aman.']],
                ],
            ], 200),
        ]);

        $this->actingAs($admin)
            ->post('/ai/send', [
                'conversation_id' => $conversation->id,
                'prompt' => 'Ringkas tindak lanjutnya',
            ])
            ->assertRedirect();

        Http::assertSent(function ($request): bool {
            $body = json_encode($request->data()) ?: '';

            return ! str_contains($body, '3201012345678999')
                && ! str_contains($body, '0812-9999-8888');
        });
    }

    public function test_local_endpoint_detection_is_safe_by_default_and_supports_ipv6(): void
    {
        $configService = app(AiConfigService::class);

        $this->assertFalse($configService->isLocalEndpoint(''));
        $this->assertFalse($configService->isLocalEndpoint('not-a-valid-url'));
        $this->assertFalse($configService->isLocalEndpoint('https://api.openai.com/v1'));
        $this->assertTrue($configService->isLocalEndpoint('http://127.0.0.1:11434/v1'));
        $this->assertTrue($configService->isLocalEndpoint('http://[::1]:11434/v1'));
        $this->assertTrue($configService->isLocalEndpoint('http://192.168.1.50:11434/v1'));
    }

    public function test_ai_chat_omits_tools_on_final_iteration_and_uses_null_tool_call_content(): void
    {
        $admin = $this->createUserWithRole(UserRole::SuperAdmin);
        app(AiConfigService::class)->saveConfig([
            'enabled' => true,
            'provider' => 'openai',
            'base_url' => 'https://api.openai.com/v1',
            'model' => 'gpt-4o-mini',
            'api_key' => 'sk-test-token',
            'redact_pii' => true,
            'max_tokens' => 512,
            'timeout' => 30,
        ]);

        $toolCallResponse = [
            'choices' => [
                [
                    'message' => [
                        'role' => 'assistant',
                        'content' => '',
                        'tool_calls' => [
                            [
                                'id' => 'call_loop',
                                'type' => 'function',
                                'function' => [
                                    'name' => 'get_school_overview',
                                    'arguments' => '{}',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push($toolCallResponse, 200)
                ->push($toolCallResponse, 200)
                ->push([
                    'choices' => [
                        ['message' => ['role' => 'assistant', 'content' => 'Jawaban final setelah 2 tool call.']],
                    ],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->post('/ai/send', ['prompt' => 'Cek profil madrasah'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $recorded = Http::recorded();
        $this->assertCount(3, $recorded);

        // Iterasi ke-2 membawa pesan assistant tool_calls dengan content === null
        $secondPayload = $recorded[1][0]->data();
        $assistantToolMsg = collect($secondPayload['messages'])->firstWhere('tool_calls');
        $this->assertIsArray($assistantToolMsg);
        $this->assertNull($assistantToolMsg['content']);

        // Iterasi terakhir (ke-3) tidak menyertakan tools agar model wajib menjawab teks
        $thirdPayload = $recorded[2][0]->data();
        $this->assertArrayNotHasKey('tools', $thirdPayload);
    }
}
