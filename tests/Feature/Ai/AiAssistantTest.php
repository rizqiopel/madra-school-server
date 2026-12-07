<?php

namespace Tests\Feature\Ai;

use App\Enums\UserRole;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\AuditLog;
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
}
