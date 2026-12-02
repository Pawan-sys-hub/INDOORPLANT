<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Minimal client for any OpenAI-compatible /chat/completions endpoint
 * (Groq, Gemini, OpenRouter, Ollama, LM Studio, vLLM …).
 *
 * Returns null on any failure so callers can fall back to the offline assistant.
 */
class AiClient
{
    public function enabled(): bool
    {
        return filled(config('services.ai.api_key')) && filled(config('services.ai.base_url'));
    }

    public function modelName(): string
    {
        return (string) config('services.ai.model');
    }

    /**
     * @param array<int, array{role: string, content: mixed}> $messages
     */
    public function chat(array $messages, array $options = []): ?string
    {
        if (!$this->enabled()) {
            return null;
        }

        $model = $options['model'] ?? config('services.ai.model');
        $payload = [
            'model'       => $model,
            'messages'    => $messages,
            'temperature' => $options['temperature'] ?? 0.5,
            'max_tokens'  => $options['max_tokens'] ?? 700,
        ];
        if (!empty($options['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        try {
            $res = Http::withToken(config('services.ai.api_key'))
                ->acceptJson()
                ->timeout(config('services.ai.timeout', 25))
                ->post(rtrim(config('services.ai.base_url'), '/') . '/chat/completions', $payload);

            if ($res->failed()) {
                Log::warning('AI request failed', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500), 'model' => $model]);
                return null;
            }

            $text = $res->json('choices.0.message.content');
            return is_string($text) && trim($text) !== '' ? trim($text) : null;
        } catch (\Throwable $e) {
            Log::warning('AI request error', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /** Ask for a JSON object and decode it; strips ``` fences some models add. */
    public function json(array $messages, array $options = []): ?array
    {
        $text = $this->chat($messages, $options + ['json' => true, 'temperature' => 0.3]);
        if ($text === null && !empty($options['json_fallback_plain'])) {
            $text = $this->chat($messages, array_merge($options, ['json' => false]));
        }
        if ($text === null) {
            return null;
        }
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $text);
        $start = strpos($text, '{');
        $end   = strrpos($text, '}');
        if ($start === false || $end === false) {
            return null;
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);
        return is_array($data) ? $data : null;
    }

    /** Vision request: text prompt + one image (data URL). */
    public function vision(string $system, string $prompt, string $imageDataUrl): ?array
    {
        return $this->json([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => [
                ['type' => 'text', 'text' => $prompt],
                ['type' => 'image_url', 'image_url' => ['url' => $imageDataUrl]],
            ]],
        ], ['model' => config('services.ai.vision_model') ?: config('services.ai.model'), 'max_tokens' => 900, 'json_fallback_plain' => true]);
    }
}
