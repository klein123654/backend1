<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeepSeekService;
use App\Support\HelpTopics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "Charles", the help robot: answers questions about using ButuanSpaces.
 * Works for guests and signed-in users; falls back to written help topics
 * when the AI is unavailable.
 */
class AssistantController extends Controller
{
    public const MAX_TURNS = 12;

    public function __invoke(Request $request, DeepSeekService $deepSeek): JsonResponse
    {
        $data = $request->validate([
            'messages' => ['required', 'array', 'min:1', 'max:'.self::MAX_TURNS],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:1000'],
            'page' => ['nullable', 'string', 'max:200'],
        ]);

        $messages = array_map(
            fn (array $m): array => ['role' => $m['role'], 'content' => trim($m['content'])],
            $data['messages'],
        );
        $last = end($messages);
        abort_unless($last['role'] === 'user', 422, 'The last message must be from the user.');

        $user = $request->user('sanctum');
        $role = $user && $user->account_status === 'active' ? $user->role : null;

        // Visitors get a daily allowance; signed-in users are limited per minute and hour by the route.
        if ($user === null) {
            $guestKey = 'assistant-guest-day:'.$request->ip();
            if (RateLimiter::tooManyAttempts($guestKey, (int) config('services.assistant.guest_daily_limit'))) {
                return response()->json([
                    'message' => "You've reached today's limit for visitors. Sign in or create a free account to keep chatting.",
                    'type' => 'guest_limit',
                ], 429);
            }
            RateLimiter::hit($guestKey, 86400);
        }
        $page = isset($data['page']) && str_starts_with($data['page'], '/') ? $data['page'] : null;

        $topics = HelpTopics::match($last['content']);
        $links = $this->linksFor($topics, $role, $page);

        $result = $this->withinDailyAiBudget()
            ? $deepSeek->assistantReply($messages, ['role' => $role, 'page' => $page])
            : ['success' => false, 'message' => 'Daily AI budget reached.'];
        if ($result['success']) {
            return response()->json(['reply' => $result['reply'], 'ai_written' => true, 'links' => $links]);
        }

        // Without the AI, answer from the closest written help topic.
        $reply = $topics === []
            ? "I'm having trouble thinking right now, sorry! Here's what I can help with: finding and saving properties, contacting owners and brokers, verified brokers and safety, accounts and passwords, and listing your own property. Try asking about one of these, or use Report an Issue if something isn't working."
            : $topics[0]['answer'];

        return response()->json(['reply' => $reply, 'ai_written' => false, 'links' => $links]);
    }

    /**
     * Counts today's AI answers across the whole site. Past the daily budget,
     * Charles answers from the written help topics so AI costs cannot run away.
     */
    private function withinDailyAiBudget(): bool
    {
        $key = 'assistant-ai-answers:'.now()->toDateString();
        Cache::add($key, 0, now()->endOfDay());

        return Cache::increment($key) <= (int) config('services.assistant.daily_ai_answers');
    }

    /**
     * @param  list<array{id: string, links: list<array{label: string, path: string}>}>  $topics
     * @return list<array{label: string, path: string}>
     */
    private function linksFor(array $topics, ?string $role, ?string $page): array
    {
        // Inside an owner or broker workspace, links stay inside it.
        $workspace = in_array($role, ['owner', 'broker'], true) && $page !== null && str_starts_with($page, "/{$role}/")
            ? [
                '/buyer/saved-properties' => "/{$role}/saved-properties",
                '/buyer/inquiries' => "/{$role}/sent-inquiries",
                '/report-issue' => "/{$role}/report-issue",
            ]
            : [];

        $links = [];
        foreach ($topics as $topic) {
            foreach ([...HelpTopics::workspaceLinks($topic['id'], $role), ...$topic['links']] as $link) {
                $link['path'] = $workspace[$link['path']] ?? $link['path'];
                $links[$link['path']] ??= $link;
            }
        }

        return array_slice(array_values($links), 0, 3);
    }
}
