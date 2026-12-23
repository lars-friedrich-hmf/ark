<?php

namespace App\Filament\Pages;

use App\Ai\AiClient;
use App\Ai\AiSettings;
use App\Ai\AiUnavailable;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Where an administrator points ARK at a language model. Nothing here is tied to one machine.
 */
class AiSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'ki';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('ark.admin.ai.nav');
    }

    public function getTitle(): string
    {
        return __('ark.admin.ai.title');
    }

    public function getSubheading(): ?string
    {
        return __('ark.admin.ai.intro');
    }

    public function mount(): void
    {
        $settings = AiSettings::load();

        $this->form->fill([
            'enabled' => $settings->enabled,
            'url' => $settings->url,
            'model' => $settings->model,
            'temperature' => $settings->temperature,
            'max_tokens' => $settings->maxTokens,
            'timeout' => $settings->timeout,
            'passages' => $settings->passages,
            'extra' => $settings->extra === [] ? '' : json_encode($settings->extra, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'instructions' => $settings->instructions,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $hasKey = AiSettings::load()->hasApiKey();

        return $schema->statePath('data')->components([
            Section::make(__('ark.admin.ai.section_connection'))->schema([
                Toggle::make('enabled')->label(__('ark.admin.ai.enabled'))->helperText(__('ark.admin.ai.enabled_help')),
                TextInput::make('url')->label(__('ark.admin.ai.url'))->helperText(__('ark.admin.ai.url_help'))
                    ->maxLength(255)->regex('#^https?://[^\s/]+(/\S*)?$#i')->requiredIfAccepted('enabled'),
                TextInput::make('model')->label(__('ark.admin.ai.model'))->helperText(__('ark.admin.ai.model_help'))
                    ->maxLength(255)->requiredIfAccepted('enabled'),
                // The stored key is never sent back to the browser.
                TextInput::make('api_key')->label(__('ark.admin.ai.api_key'))->password()->autocomplete('off')->maxLength(500)
                    ->helperText(__('ark.admin.ai.api_key_help').($hasKey ? ' '.__('ark.admin.ai.api_key_saved') : '')),
                Toggle::make('remove_api_key')->label(__('ark.admin.ai.api_key_remove'))->visible($hasKey),
            ]),
            Section::make(__('ark.admin.ai.section_answer'))->columns(2)->schema([
                TextInput::make('temperature')->label(__('ark.admin.ai.temperature'))->helperText(__('ark.admin.ai.temperature_help'))
                    ->numeric()->minValue(0)->maxValue(2)->step(0.05)->required(),
                TextInput::make('max_tokens')->label(__('ark.admin.ai.max_tokens'))->integer()->minValue(50)->maxValue(8000)->required(),
                TextInput::make('timeout')->label(__('ark.admin.ai.timeout'))->helperText(__('ark.admin.ai.timeout_help'))
                    ->integer()->minValue(10)->maxValue(600)->required(),
                TextInput::make('passages')->label(__('ark.admin.ai.passages'))->helperText(__('ark.admin.ai.passages_help'))
                    ->integer()->minValue(1)->maxValue(10)->required(),
                Textarea::make('extra')->label(__('ark.admin.ai.extra'))->helperText(__('ark.admin.ai.extra_help'))
                    ->rows(4)->columnSpanFull()->maxLength(4000)
                    ->rule(fn () => function (string $attribute, mixed $value, callable $fail): void {
                        $decoded = json_decode((string) $value, true);

                        if (trim((string) $value) !== '' && (! is_array($decoded) || ($decoded !== [] && array_is_list($decoded)))) {
                            $fail(__('ark.admin.ai.extra_invalid'));
                        }
                    }),
                Textarea::make('instructions')->label(__('ark.admin.ai.instructions'))->helperText(__('ark.admin.ai.instructions_help'))
                    ->rows(4)->columnSpanFull()->maxLength(4000),
            ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('ark.admin.ai.save'))->submit('save'),
                        Action::make('test')->label(__('ark.admin.ai.test'))->color('gray')->action('test'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $this->store();

        Notification::make()->success()->title(__('ark.admin.ai.saved'))->send();
    }

    /** Saves first, so the check uses exactly what the form shows. */
    public function test(AiClient $client): void
    {
        $settings = $this->store();

        try {
            $models = $client->models($settings);
        } catch (AiUnavailable) {
            Notification::make()->danger()->persistent()
                ->title(__('ark.admin.ai.test_failed'))->body(__('ark.admin.ai.test_failed_hint'))->send();

            return;
        }

        $body = $models === []
            ? __('ark.admin.ai.test_no_models')
            : __('ark.admin.ai.test_models', ['models' => implode(', ', array_slice($models, 0, 30))]);

        if ($models !== [] && $settings->model !== '' && ! in_array($settings->model, $models, true)) {
            Notification::make()->warning()->persistent()->title(__('ark.admin.ai.test_ok'))
                ->body($body.' '.__('ark.admin.ai.test_model_missing', ['model' => $settings->model]))->send();

            return;
        }

        Notification::make()->success()->persistent()->title(__('ark.admin.ai.test_ok'))->body($body)->send();
    }

    private function store(): AiSettings
    {
        $data = $this->form->getState();

        $values = collect($data)->only(array_keys(AiSettings::DEFAULTS))->map(fn ($value) => $value ?? '')->all();
        $values['url'] = rtrim(trim((string) $values['url']), '/');
        $values['model'] = trim((string) $values['model']);

        if ($data['remove_api_key'] ?? false) {
            $values['api_key'] = null;
        } elseif (filled($data['api_key'] ?? null)) {
            $values['api_key'] = $data['api_key'];
        }

        AiSettings::store($values);
        app(AiClient::class)->forgetAvailability();

        $this->data['api_key'] = null;
        $this->data['remove_api_key'] = false;

        return AiSettings::load();
    }
}
