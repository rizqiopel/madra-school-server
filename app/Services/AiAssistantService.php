<?php

namespace App\Services;

use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\SchoolProfile;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class AiAssistantService
{
    public function __construct(
        private AiConfigService $configService,
        private AiPiiRedactor $piiRedactor,
        private AiToolRegistry $toolRegistry,
        private AuditService $audit,
    ) {}

    /**
     * Test connectivity to the configured OpenAI-compatible AI provider.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        $config = $this->configService->publicConfig();
        $apiKey = $this->configService->decryptedApiKey();

        if (! $config['is_local'] && $apiKey === '') {
            return [
                'ok' => false,
                'message' => 'API Key belum diisi untuk provider cloud ('.$config['provider'].').',
            ];
        }

        try {
            $request = Http::timeout(min(20, $config['timeout']))
                ->acceptJson()
                ->asJson();

            if ($apiKey !== '') {
                $request = $request->withToken($apiKey);
            }

            $response = $request->post($config['base_url'].'/chat/completions', [
                'model' => $config['model'],
                'messages' => [
                    ['role' => 'user', 'content' => 'Balas singkat: OK'],
                ],
                'max_tokens' => 16,
            ]);

            if ($response->successful()) {
                return [
                    'ok' => true,
                    'message' => "Koneksi berhasil ke {$config['provider']} (model: {$config['model']}).",
                ];
            }

            $errorMsg = (string) ($response->json('error.message') ?? $response->body());
            $snippet = mb_substr(trim($errorMsg), 0, 180);

            return [
                'ok' => false,
                'message' => "Gagal terhubung (HTTP {$response->status()}): {$snippet}",
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'message' => 'Tidak dapat menjangkau endpoint '.$config['base_url'].': '.$e->getMessage(),
            ];
        }
    }

    /**
     * Send a user prompt within a conversation, handle curated RBAC tool calls,
     * and persist both user and assistant messages.
     *
     * @return array{ok: bool, message: string, assistant_message?: AiMessage}
     */
    public function sendMessage(User $user, AiConversation $conversation, string $prompt): array
    {
        $config = $this->configService->publicConfig();

        if (! $config['enabled']) {
            return [
                'ok' => false,
                'message' => 'Asisten AI belum diaktifkan oleh Admin Madrasah di menu Pengaturan AI.',
            ];
        }

        $apiKey = $this->configService->decryptedApiKey();
        if (! $config['is_local'] && $apiKey === '') {
            return [
                'ok' => false,
                'message' => 'API Key provider AI belum dikonfigurasi.',
            ];
        }

        $shouldRedact = $config['redact_pii'] && ! $config['is_local'];
        $redactedResult = $shouldRedact
            ? $this->piiRedactor->redact($prompt)
            : ['text' => $prompt, 'redacted' => false];

        AiMessage::query()->create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $prompt,
            'pii_redacted' => $redactedResult['redacted'],
        ]);

        $messages = $this->buildPayloadMessages($user, $conversation, $shouldRedact);
        $tools = $this->toolRegistry->definitionsFor($user);
        $toolsUsed = [];

        try {
            $assistantContent = '';
            $maxIterations = 3;
            $totalBudget = $config['timeout'];
            $deadline = microtime(true) + $totalBudget;

            $currentMaxExec = (int) ini_get('max_execution_time');
            if ($currentMaxExec > 0 && $currentMaxExec < $totalBudget + 10) {
                @set_time_limit($totalBudget + 10);
            }

            for ($i = 0; $i < $maxIterations; $i++) {
                $remainingSeconds = (int) floor($deadline - microtime(true));
                if ($remainingSeconds < 2) {
                    return [
                        'ok' => false,
                        'message' => 'Waktu tunggu respons AI habis sebelum selesai memproses. Silakan coba lagi.',
                    ];
                }

                $request = Http::timeout($remainingSeconds)
                    ->acceptJson()
                    ->asJson();

                if ($apiKey !== '') {
                    $request = $request->withToken($apiKey);
                }

                $payload = [
                    'model' => $config['model'],
                    'messages' => $messages,
                    'max_tokens' => $config['max_tokens'],
                    'temperature' => 0.3,
                ];

                // On the final iteration, omit tools so the model must produce a final text answer.
                $isFinalIteration = $i === $maxIterations - 1;
                if ($tools !== [] && ! $isFinalIteration) {
                    $payload['tools'] = $tools;
                    $payload['tool_choice'] = 'auto';
                }

                $response = $request->post($config['base_url'].'/chat/completions', $payload);

                if (! $response->successful()) {
                    $errorMsg = (string) ($response->json('error.message') ?? 'HTTP '.$response->status());

                    return [
                        'ok' => false,
                        'message' => 'Provider AI mengembalikan error: '.mb_substr($errorMsg, 0, 200),
                    ];
                }

                $choiceMessage = $response->json('choices.0.message');
                if (! is_array($choiceMessage)) {
                    return [
                        'ok' => false,
                        'message' => 'Format respons provider AI tidak dikenali.',
                    ];
                }

                $toolCalls = $choiceMessage['tool_calls'] ?? null;
                if (is_array($toolCalls) && $toolCalls !== [] && ! $isFinalIteration) {
                    $assistantToolContent = isset($choiceMessage['content'])
                        && is_string($choiceMessage['content'])
                        && trim($choiceMessage['content']) !== ''
                        ? $choiceMessage['content']
                        : null;

                    $messages[] = [
                        'role' => 'assistant',
                        'content' => $assistantToolContent,
                        'tool_calls' => $toolCalls,
                    ];

                    foreach ($toolCalls as $call) {
                        if (! is_array($call)) {
                            continue;
                        }
                        $fn = $call['function'] ?? [];
                        $toolName = is_array($fn) && isset($fn['name']) && is_string($fn['name']) ? $fn['name'] : '';
                        $rawArgs = is_array($fn) && isset($fn['arguments']) && is_string($fn['arguments']) ? $fn['arguments'] : '{}';
                        $decodedArgs = json_decode($rawArgs, true);
                        $args = is_array($decodedArgs) ? $decodedArgs : [];

                        $toolResult = $this->toolRegistry->execute($user, $toolName, $args);
                        $toolsUsed[] = $toolName;

                        $encoded = json_encode($toolResult, JSON_UNESCAPED_UNICODE) ?: '{}';
                        if ($shouldRedact) {
                            $encoded = $this->piiRedactor->redact($encoded)['text'];
                        }

                        $messages[] = [
                            'role' => 'tool',
                            'tool_call_id' => isset($call['id']) && is_string($call['id']) ? $call['id'] : 'call_'.$i,
                            'name' => $toolName,
                            'content' => $encoded,
                        ];
                    }

                    continue;
                }

                $assistantContent = isset($choiceMessage['content']) && is_string($choiceMessage['content'])
                    ? trim($choiceMessage['content'])
                    : '';
                break;
            }

            if ($assistantContent === '') {
                $assistantContent = 'Maaf, asisten tidak menerima jawaban teks dari model AI. Silakan coba ulangi pertanyaan.';
            }

            $uniqueTools = array_values(array_unique(array_filter($toolsUsed, fn (string $t): bool => $t !== '')));

            $assistantMessage = AiMessage::query()->create([
                'conversation_id' => $conversation->id,
                'role' => 'assistant',
                'content' => $assistantContent,
                'tools_used' => $uniqueTools !== [] ? $uniqueTools : null,
                'pii_redacted' => $redactedResult['redacted'],
            ]);

            $conversation->update([
                'provider' => $config['provider'],
                'model' => $config['model'],
                'last_message_at' => now(),
            ]);

            $this->audit->record('ai_chat', 'ai', $conversation, null, [
                'provider' => $config['provider'],
                'model' => $config['model'],
                'tools_used' => $uniqueTools,
                'pii_redacted' => $redactedResult['redacted'],
            ]);

            return [
                'ok' => true,
                'message' => 'Respons AI diterima.',
                'assistant_message' => $assistantMessage,
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'message' => 'Server AI tidak dapat dihubungi (sedang offline atau endpoint belum aktif). Fitur inti MADRA tetap berjalan normal.',
            ];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildPayloadMessages(User $user, AiConversation $conversation, bool $shouldRedact): array
    {
        $school = SchoolProfile::current();
        $schoolName = $school !== null ? $school->nama_sekolah : 'Madrasah';

        $systemPrompt = implode("\n", [
            "Anda adalah Asisten AI MADRA untuk {$schoolName}.",
            'Jawab selalu dalam Bahasa Indonesia yang sopan, ringkas, dan terstruktur.',
            "Pengguna saat ini: {$user->name}.",
            'Gunakan tool yang tersedia jika pengguna menanyakan data nyata madrasah (kehadiran, persuratan, keuangan, sarpras, arsip).',
            'Jangan pernah mengarang angka atau data madrasah. Jika diminta membuat draf surat atau soal CBT, berikan format rapi yang siap disalin dan ingatkan bahwa keputusan akhir tetap di tangan pengguna (Human-in-the-Loop).',
        ]);

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        $recent = AiMessage::query()
            ->where('conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->reverse();

        foreach ($recent as $msg) {
            $content = $msg->content;
            if ($shouldRedact) {
                $content = $this->piiRedactor->redact($content)['text'];
            }
            $messages[] = [
                'role' => $msg->role,
                'content' => $content,
            ];
        }

        return $messages;
    }
}
