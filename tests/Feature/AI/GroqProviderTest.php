<?php

namespace Tests\Feature\AI;

use App\AI\AiException;
use App\AI\AiProvider;
use App\AI\GroqProvider;
use App\Employer\JobDescriptionWriter;
use App\Matching\MatchExplainer;
use App\Resume\ResumeProfileParser;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GroqProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['ai.provider' => 'groq', 'services.groq.key' => 'test-key', 'services.groq.model' => 'openai/gpt-oss-120b']);
    }

    private function reply(string $text): array
    {
        return ['choices' => [['message' => ['content' => $text, 'reasoning' => 'internal']]]];
    }

    public function test_chat_preserves_turns_and_only_returns_the_answer(): void
    {
        Http::fake(['api.groq.com/*' => Http::response($this->reply('Reply'))]);
        $provider = app(AiProvider::class);
        $this->assertInstanceOf(GroqProvider::class, $provider);
        $result = $provider->chat('System', [
            ['role' => 'user', 'text' => 'Hi'],
            ['role' => 'assistant', 'text' => 'Hello'],
            ['role' => 'user', 'text' => 'Help'],
        ]);
        $this->assertSame('Reply', $result);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.groq.com/openai/v1/chat/completions'
            && $r->hasHeader('Authorization', 'Bearer test-key')
            && $r['model'] === 'openai/gpt-oss-120b'
            && ! isset($r['response_format'])
            && $r['messages'] === [
                ['role' => 'system', 'content' => 'System'],
                ['role' => 'user', 'content' => 'Hi'],
                ['role' => 'assistant', 'content' => 'Hello'],
                ['role' => 'user', 'content' => 'Help'],
            ]);
    }

    public function test_all_structured_prompts_use_strict_schemas_including_nested_tips(): void
    {
        Http::fake(['api.groq.com/*' => Http::response($this->reply('{"summary":"OK"}'))]);
        foreach ([ResumeProfileParser::SCHEMA, JobDescriptionWriter::SCHEMA, MatchExplainer::SCHEMA] as $schema) {
            $this->assertSame(['summary' => 'OK'], app(AiProvider::class)->json('System', 'Input', $schema));
        }
        Http::assertSentCount(3);
        foreach (Http::recorded() as [$request]) {
            $format = $request['response_format'];
            $this->assertSame('json_schema', $format['type']);
            $this->assertTrue($format['json_schema']['strict']);
            $object = $format['json_schema']['schema'];
            $this->assertFalse($object['additionalProperties']);
            $this->assertSame(array_keys($object['properties']), $object['required']);
        }
        Http::assertSent(fn (Request $r) => data_get($r->data(),
            'response_format.json_schema.schema.properties.tips.items.additionalProperties') === false);
    }

    public function test_missing_key_never_sends_a_request(): void
    {
        Http::fake();
        config(['services.groq.key' => null]);
        try {
            app(AiProvider::class)->chat('System', []);
            $this->fail('Expected a missing key error');
        } catch (AiException $e) {
            $this->assertSame('not_configured', $e->reason);
        }
        Http::assertNothingSent();
    }

    public static function failures(): array
    {
        return [
            [401, 'denied', 'provider_error'],
            [429, 'quota', 'unavailable'],
            [503, 'offline', 'unavailable'],
            [200, '', 'empty_response'],
            [200, 'invalid', 'invalid_json'],
            [200, '[]', 'invalid_json'],
        ];
    }

    #[DataProvider('failures')]
    public function test_errors_do_not_expose_responses_or_switch_providers(int $status, string $text, string $reason): void
    {
        Http::fake(['api.groq.com/*' => Http::response($this->reply($text), $status)]);
        try {
            app(AiProvider::class)->json('System', 'Input', ResumeProfileParser::SCHEMA);
            $this->fail('Expected an AI error');
        } catch (AiException $e) {
            $this->assertSame($reason, $e->reason);
        }
        Http::assertSentCount(1);
    }
}
