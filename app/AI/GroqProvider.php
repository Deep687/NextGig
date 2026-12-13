<?php

namespace App\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GroqProvider implements AiProvider
{
    public function __construct(
        private readonly ?string $apiKey,
        private readonly string $model,
        private readonly int $timeout,
    ) {
    }

    public function chat(string $system, array $turns): string
    {
        return $this->generate($system, $turns);
    }

    public function json(string $system, string $input, array $schema): array
    {
        $text = $this->generate($system, [['role' => 'user', 'text' => $input]], [
            'type' => 'json_schema',
            'json_schema' => [
                'name' => 'nextgig_response',
                'strict' => true,
                'schema' => self::strictSchema($schema),
            ],
        ]);

        $decoded = json_decode($text, true);
        if (! is_array($decoded) || ! str_starts_with(ltrim($text), '{')) {
            throw new AiException('invalid_json');
        }

        return $decoded;
    }

    // Strict mode requires closed objects at every level, including items inside arrays.
    private static function strictSchema(array $schema): array
    {
        if ($schema['type'] === 'object') {
            $schema['additionalProperties'] = false;
            $schema['required'] = array_keys($schema['properties']);
            $schema['properties'] = array_map(self::strictSchema(...), $schema['properties']);
        } elseif ($schema['type'] === 'array') {
            $schema['items'] = self::strictSchema($schema['items']);
        }

        return $schema;
    }

    private function generate(string $system, array $turns, ?array $format = null): string
    {
        if (blank($this->apiKey)) {
            throw new AiException('not_configured');
        }

        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($turns as $turn) {
            $messages[] = ['role' => $turn['role'], 'content' => $turn['text']];
        }

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'reasoning_effort' => 'low',
        ];
        if ($format !== null) {
            $payload['response_format'] = $format;
        }

        try {
            $response = Http::withToken($this->apiKey)
                ->acceptJson()
                ->timeout($this->timeout)
                ->post('https://api.groq.com/openai/v1/chat/completions', $payload);
        } catch (ConnectionException $e) {
            Log::warning('ai.groq.failed', ['reason' => 'timeout']);
            throw new AiException('timeout', $e);
        }

        if (! $response->successful()) {
            Log::warning('ai.groq.failed', ['status' => $response->status()]);
            throw new AiException($response->status() === 429 || $response->serverError() ? 'unavailable' : 'provider_error');
        }

        $text = $response->json('choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new AiException('empty_response');
        }

        return $text;
    }
}
