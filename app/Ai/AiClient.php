<?php

namespace App\Ai;

use Generator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The only place that talks to the language model. It uses the two endpoints every
 * OpenAI-compatible server offers (MLX, Ollama, LM Studio, llama.cpp, vLLM):
 *
 *   GET  {url}/models             which models the server knows; doubles as the reachability check
 *   POST {url}/chat/completions   one answer, optionally as a stream of server-sent events
 */
class AiClient
{
    public const AVAILABILITY_KEY = 'ai.available';

    /** How long one reachability check is believed, in seconds. */
    private const AVAILABILITY_TTL = 20;

    public function settings(): AiSettings
    {
        return AiSettings::load();
    }

    /** The last known state without asking the server. Pages are rendered with this, so they never wait. */
    public function wasAvailable(): bool
    {
        return Cache::get(self::AVAILABILITY_KEY) === true;
    }

    /** Asks the server, at most once per short interval. */
    public function isAvailable(): bool
    {
        $settings = $this->settings();

        if (! $settings->isConfigured()) {
            return false;
        }

        return Cache::remember(self::AVAILABILITY_KEY, self::AVAILABILITY_TTL, function () use ($settings): bool {
            try {
                return $this->http($settings, 2)->get($settings->url.'/models')->successful();
            } catch (Throwable) {
                return false;
            }
        });
    }

    public function forgetAvailability(): void
    {
        Cache::forget(self::AVAILABILITY_KEY);
    }

    /**
     * @return list<string> names of the models the server offers
     *
     * @throws AiUnavailable
     */
    public function models(AiSettings $settings): array
    {
        try {
            $response = $this->http($settings, 5)->get($settings->url.'/models');
        } catch (Throwable $e) {
            throw new AiUnavailable('unreachable', previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailable('status '.$response->status());
        }

        return collect($response->json('data') ?? [])->pluck('id')->filter()->map(fn ($id) => (string) $id)->values()->all();
    }

    /**
     * One short answer in one piece, for small helper tasks.
     *
     * @param  list<array{role: string, content: string}>  $messages
     *
     * @throws AiUnavailable
     */
    public function complete(array $messages, int $maxTokens, int $timeout): string
    {
        $settings = $this->settings();

        try {
            $response = $this->http($settings, $timeout)
                ->post($settings->url.'/chat/completions', $this->body($settings, $messages, $maxTokens, stream: false));
        } catch (Throwable $e) {
            throw new AiUnavailable('unreachable', previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailable('status '.$response->status());
        }

        $filter = new ThinkingFilter;

        return trim($filter->push((string) $response->json('choices.0.message.content')).$filter->finish());
    }

    /**
     * The answer piece by piece, as the model writes it.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return Generator<int, string>
     *
     * @throws AiUnavailable
     */
    public function stream(array $messages): Generator
    {
        $settings = $this->settings();

        try {
            $response = $this->http($settings, $settings->timeout)
                ->withOptions(['stream' => true])
                ->post($settings->url.'/chat/completions', $this->body($settings, $messages, $settings->maxTokens, stream: true));
        } catch (Throwable $e) {
            throw new AiUnavailable('unreachable', previous: $e);
        }

        if (! $response->successful()) {
            throw new AiUnavailable('status '.$response->status());
        }

        $body = $response->toPsrResponse()->getBody();
        $filter = new ThinkingFilter;
        $deadline = microtime(true) + $settings->timeout;
        $buffer = '';

        while (! $body->eof()) {
            if (microtime(true) > $deadline) {
                throw new AiUnavailable('timeout');
            }

            try {
                $buffer .= $body->read(2048);
            } catch (Throwable $e) {
                throw new AiUnavailable('interrupted', previous: $e);
            }

            while (($end = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $end));
                $buffer = substr($buffer, $end + 1);

                if (! str_starts_with($line, 'data:')) {
                    continue;
                }

                $data = trim(substr($line, 5));

                if ($data === '[DONE]') {
                    break 2;
                }

                // Deliberation that a server reports in a field of its own is skipped as well.
                $piece = json_decode($data, true)['choices'][0]['delta']['content'] ?? '';

                if (is_string($piece) && $piece !== '' && ($text = $filter->push($piece)) !== '') {
                    yield $text;
                }
            }
        }

        if (($rest = $filter->finish()) !== '') {
            yield $rest;
        }
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    private function body(AiSettings $settings, array $messages, int $maxTokens, bool $stream): array
    {
        // Fields of the administrator come first: they may add anything but never replace the conversation.
        return array_merge($settings->extra, [
            'model' => $settings->model,
            'messages' => $messages,
            'temperature' => $settings->temperature,
            'max_tokens' => $maxTokens,
            'stream' => $stream,
        ]);
    }

    private function http(AiSettings $settings, int $timeout): PendingRequest
    {
        return Http::connectTimeout(min(3, $timeout))->timeout($timeout)->withoutRedirecting()->acceptJson()
            ->when($settings->hasApiKey(), fn (PendingRequest $http) => $http->withToken($settings->apiKey));
    }
}
