<x-layouts.app :title="__('ark.ai.title_for', ['query' => $question])">
    <div class="mx-auto max-w-4xl">
        <h1 class="sr-only">{{ __('ark.ai.title_for', ['query' => $question]) }}</h1>

        <x-search-form :query="$question">
            @if ($sourceId)
                <input type="hidden" name="quelle" value="{{ $sourceId }}">
            @endif
        </x-search-form>

        <noscript><p class="notice mt-8">{{ __('ark.ai.needs_script') }}</p></noscript>

        <section class="card ai-answer mt-8" aria-labelledby="ki-antwort" x-data="aiAnswer(@js($stream))" x-cloak>
            <div class="flex items-center gap-3">
                <span class="ai-mark" :class="{ 'is-busy': busy }" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 2l1.9 5.6a3 3 0 0 0 1.9 1.9L21.4 11.4a.6.6 0 0 1 0 1.2l-5.6 1.9a3 3 0 0 0-1.9 1.9L12 22l-1.9-5.6a3 3 0 0 0-1.9-1.9l-5.6-1.9a.6.6 0 0 1 0-1.2l5.6-1.9a3 3 0 0 0 1.9-1.9z"/></svg>
                </span>
                <h2 id="ki-antwort" class="eyebrow">{{ __('ark.ai.heading') }}</h2>
            </div>

            <p class="mt-4 text-muted" role="status" x-show="busy && text === ''"
               x-text="stage === 'write' ? @js(__('ark.ai.stage_write')) : @js(__('ark.ai.stage_search'))"></p>

            <div class="ai-text mt-4" aria-live="polite" x-show="text !== ''" x-html="html"></div>

            <div class="notice mt-5" role="alert" x-show="failure">
                <p x-text="{ unavailable: @js(__('ark.ai.failed_unavailable')), limit: @js(__('ark.ai.failed_limit')) }[failure] ?? @js(__('ark.ai.failed_error'))"></p>
                <p class="mt-3"><button type="button" class="button button-quiet" @click="start">{{ __('ark.ai.retry') }}</button></p>
            </div>

            <p class="notice mt-5" x-show="done && cited.length === 0">{{ __('ark.ai.unsourced') }}</p>

            <div class="mt-6" x-show="done && cited.length > 0">
                <h3 class="eyebrow">{{ __('ark.ai.sources') }}</h3>
                <ol class="ai-sources mt-2">
                    <template x-for="source in cited" :key="source.number">
                        <li>
                            {{-- A new tab, so the answer stays where it is. --}}
                            <a :href="source.url" :id="'fundstelle-' + source.number" target="_blank" rel="noopener">
                                <span class="cite" x-text="source.number"></span>
                                <span><span class="font-semibold" x-text="source.title"></span> <span class="meta" x-text="'· ' + source.source"></span><span class="sr-only"> ({{ __('ark.ai.new_tab') }})</span></span>
                            </a>
                        </li>
                    </template>
                </ol>
            </div>

            <p class="meta mt-5" x-show="done">{{ __('ark.ai.caution') }}</p>
        </section>

        <p class="mt-6">
            <a class="inline-flex min-h-11 items-center font-semibold no-underline" href="{{ route('search', array_filter(['q' => $question, 'quelle' => $sourceId])) }}">{{ __('ark.ai.to_search') }} →</a>
        </p>
    </div>
</x-layouts.app>
