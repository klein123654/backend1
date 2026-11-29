<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DeepSeekService;
use App\Support\HelpTopics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $page = isset($data['page']) && str_starts_with($data['page'], '/') ? $data['page'] : null;

        $topics = HelpTopics::match($last['content']);
        $links = $this->linksFor($topics, $role);

        $result = $deepSeek->assistantReply($messages, ['role' => $role, 'page' => $page]);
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
     * @param  list<array{id: string, links: list<array{label: string, path: string}>}>  $topics
     * @return list<array{label: string, path: string}>
     */
    private function linksFor(array $topics, ?string $role): array
    {
        $links = [];
        foreach ($topics as $topic) {
            foreach ([...HelpTopics::workspaceLinks($topic['id'], $role), ...$topic['links']] as $link) {
                $links[$link['path']] ??= $link;
            }
        }

        return array_slice(array_values($links), 0, 3);
    }
}
