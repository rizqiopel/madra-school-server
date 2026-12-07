<?php

namespace App\Http\Controllers\Ai;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Models\User;
use App\Services\AiAssistantService;
use App\Services\AiConfigService;
use App\Services\AiToolRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiAssistantController extends Controller
{
    public function __construct(
        private AiConfigService $configService,
        private AiAssistantService $assistantService,
        private AiToolRegistry $toolRegistry,
    ) {}

    public function index(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $this->ensureStaff($user);

        $conversations = AiConversation::query()
            ->where('user_id', $user->id)
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get()
            ->map(fn (AiConversation $c): array => [
                'id' => $c->id,
                'title' => $c->title,
                'model' => $c->model,
                'last_message_at' => $c->last_message_at?->format('d/m H:i') ?? $c->created_at?->format('d/m H:i'),
            ])
            ->all();

        $activeId = (int) $request->integer('conversation_id');
        $activeConversation = null;
        if ($activeId > 0) {
            $activeConversation = AiConversation::query()
                ->where('user_id', $user->id)
                ->find($activeId);
        } elseif ($conversations !== []) {
            $activeConversation = AiConversation::query()
                ->where('user_id', $user->id)
                ->find($conversations[0]['id']);
        }

        $messages = $activeConversation
            ? $activeConversation->messages->map(fn (AiMessage $m): array => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'tools_used' => $m->tools_used ?? [],
                'pii_redacted' => $m->pii_redacted,
                'created_at' => $m->created_at?->format('H:i') ?? '',
            ])->all()
            : [];

        $availableTools = array_map(
            fn (array $t): string => is_array($t['function'] ?? null) && is_string($t['function']['name'] ?? null)
                ? $t['function']['name']
                : '',
            $this->toolRegistry->definitionsFor($user)
        );

        return Inertia::render('ai/assistant', [
            'aiConfig' => $this->configService->publicConfig(),
            'conversations' => $conversations,
            'activeConversation' => $activeConversation ? [
                'id' => $activeConversation->id,
                'title' => $activeConversation->title,
            ] : null,
            'messages' => $messages,
            'availableTools' => array_values(array_filter($availableTools)),
            'canConfigureAi' => $user->hasAnyRole([UserRole::SuperAdmin, UserRole::Operator]),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function storeConversation(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ensureStaff($user);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:180'],
        ]);

        $conversation = AiConversation::query()->create([
            'user_id' => $user->id,
            'title' => isset($validated['title']) && trim($validated['title']) !== ''
                ? trim($validated['title'])
                : 'Percakapan Baru '.now()->format('d/m H:i'),
            'last_message_at' => now(),
        ]);

        return redirect()->route('ai.assistant.index', ['conversation_id' => $conversation->id]);
    }

    public function send(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ensureStaff($user);

        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer', 'exists:ai_conversations,id'],
            'prompt' => ['required', 'string', 'min:2', 'max:4000'],
        ]);

        $conversation = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = AiConversation::query()
                ->where('user_id', $user->id)
                ->find((int) $validated['conversation_id']);
        }

        if ($conversation === null) {
            $titleSnippet = mb_substr(trim((string) $validated['prompt']), 0, 60);
            $conversation = AiConversation::query()->create([
                'user_id' => $user->id,
                'title' => $titleSnippet,
                'last_message_at' => now(),
            ]);
        }

        $result = $this->assistantService->sendMessage(
            user: $user,
            conversation: $conversation,
            prompt: trim((string) $validated['prompt']),
        );

        if (! $result['ok']) {
            return redirect()
                ->route('ai.assistant.index', ['conversation_id' => $conversation->id])
                ->with('error', $result['message']);
        }

        return redirect()->route('ai.assistant.index', ['conversation_id' => $conversation->id]);
    }

    public function destroyConversation(Request $request, AiConversation $conversation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->ensureStaff($user);

        if ($conversation->user_id !== $user->id) {
            abort(403);
        }

        $conversation->delete();

        return redirect()->route('ai.assistant.index')->with('status', 'Percakapan AI dihapus.');
    }

    private function ensureStaff(User $user): void
    {
        if ($user->hasRole(UserRole::Siswa) && count($user->roleSlugs()) === 1) {
            abort(403, 'Asisten AI hanya tersedia untuk GTK & Staf Madrasah.');
        }
    }
}
