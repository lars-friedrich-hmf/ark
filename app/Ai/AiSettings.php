<?php

namespace App\Ai;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * How ARK reaches a language model. Everything is set in the administration, nothing is tied
 * to one machine or one program: any server that speaks the OpenAI chat interface will do.
 */
final readonly class AiSettings
{
    private const PREFIX = 'ai.';

    public const DEFAULTS = [
        'enabled' => false,
        'url' => '',
        'model' => '',
        'temperature' => 0.2,
        'max_tokens' => 700,
        'timeout' => 120,
        'passages' => 6,
        'extra' => '',
        'instructions' => '',
    ];

    /**
     * @param  array<string, mixed>  $extra  additional fields of the request, as the server at hand expects them
     */
    public function __construct(
        public bool $enabled,
        public string $url,
        public string $model,
        public string $apiKey,
        public float $temperature,
        public int $maxTokens,
        public int $timeout,
        public int $passages,
        public array $extra,
        public string $instructions,
    ) {}

    public static function load(): self
    {
        $stored = Setting::query()->where('key', 'like', self::PREFIX.'%')->pluck('value', 'key');
        $value = fn (string $key) => $stored[self::PREFIX.$key] ?? self::DEFAULTS[$key] ?? '';

        $extra = json_decode((string) $value('extra'), true);

        return new self(
            enabled: (bool) $value('enabled'),
            url: rtrim((string) $value('url'), '/'),
            model: (string) $value('model'),
            apiKey: self::decrypt((string) $value('api_key')),
            temperature: max(0.0, min(2.0, (float) $value('temperature'))),
            maxTokens: max(50, min(8000, (int) $value('max_tokens'))),
            timeout: max(10, min(600, (int) $value('timeout'))),
            passages: max(1, min(10, (int) $value('passages'))),
            extra: is_array($extra) && ! array_is_list($extra) ? $extra : [],
            instructions: (string) $value('instructions'),
        );
    }

    /**
     * @param  array<string, mixed>  $values  keys of DEFAULTS; "api_key" replaces the stored key, null removes it
     */
    public static function store(array $values): void
    {
        foreach ($values as $key => $value) {
            if ($key === 'api_key') {
                $value = filled($value) ? Crypt::encryptString((string) $value) : null;
            } elseif (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            } elseif (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            Setting::query()->updateOrCreate(['key' => self::PREFIX.$key], ['value' => $value === null ? null : (string) $value]);
        }
    }

    /** Switched on and complete enough to try. Says nothing about whether the server answers. */
    public function isConfigured(): bool
    {
        return $this->enabled && $this->url !== '' && $this->model !== '';
    }

    public function hasApiKey(): bool
    {
        return $this->apiKey !== '';
    }

    private static function decrypt(string $value): string
    {
        if ($value === '') {
            return '';
        }

        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            // Another application key than the one the value was stored with.
            return '';
        }
    }
}
