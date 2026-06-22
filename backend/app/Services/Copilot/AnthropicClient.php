<?php

namespace App\Services\Copilot;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper around Anthropic's Messages API (/v1/messages) — no SDK, no agent
 * framework, per CLAUDE.md. The Messages API itself is stateless: every call sends
 * the full conversation so far, never just the latest turn.
 */
class AnthropicClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    private const MODEL = 'claude-sonnet-4-6';

    private const MAX_TOKENS = 1024;

    /**
     * @param array<int, array{role: string, content: mixed}> $messages
     * @param array<int, array{name: string, description: string, input_schema: array}> $tools
     * @return array{content: array, stop_reason: ?string}
     */
    public function send(string $system, array $messages, array $tools): array
    {
        $apiKey = config('services.anthropic.api_key');

        if (empty($apiKey)) {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->post(self::ENDPOINT, [
            'model' => self::MODEL,
            'max_tokens' => self::MAX_TOKENS,
            'system' => $system,
            'messages' => $messages,
            'tools' => $tools,
        ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Anthropic API request failed: '.$response->status().' '.$response->body(),
            );
        }

        $body = $response->json();

        return [
            'content' => $body['content'],
            'stop_reason' => $body['stop_reason'] ?? null,
        ];
    }
}
