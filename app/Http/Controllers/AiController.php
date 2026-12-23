<?php

namespace App\Http\Controllers;

use App\Ai\AiClient;
use App\Ai\AiUnavailable;
use App\Ai\Assistant;
use App\Ai\Passage;
use App\Models\Source;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Optional answers from a language model in the local network. Search and reading never depend on it.
 */
class AiController extends Controller
{
    public function show(Request $request, AiClient $client): View|RedirectResponse
    {
        abort_unless($client->settings()->isConfigured(), 404);

        $question = $this->question($request);

        if ($question === '') {
            return redirect()->route('search');
        }

        return view('ai', [
            'question' => $question,
            'sourceId' => $this->sourceId($request),
            'stream' => route('ai.answer', array_filter(['q' => $question, 'quelle' => $this->sourceId($request)])),
        ]);
    }

    /** Whether the model answers right now. Asked by the page in the background, so no page waits for it. */
    public function status(AiClient $client): JsonResponse
    {
        return response()->json(['available' => $client->isAvailable()])->header('Cache-Control', 'no-store');
    }

    public function answer(Request $request, AiClient $client, Assistant $assistant): StreamedResponse
    {
        abort_unless($client->settings()->isConfigured(), 404);

        $question = $this->question($request);
        abort_if($question === '', 422);

        // Authorisation first: only sources a reader may see are ever handed to the model.
        $sources = Source::query()->visibleToReaders()->orderBy('title')->get();
        $sources = ($id = $this->sourceId($request)) ? $sources->where('id', $id)->values() : $sources;

        return response()->stream(function () use ($client, $assistant, $question, $sources): void {
            $this->run($client, $assistant, $question, $sources);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-store',
            // Tells nginx, and a reverse proxy in front of it, to pass every piece on at once.
            'X-Accel-Buffering' => 'no',
        ]);
    }

    /**
     * @param  Collection<int, Source>  $sources
     */
    private function run(AiClient $client, Assistant $assistant, string $question, Collection $sources): void
    {
        $settings = $client->settings();
        @set_time_limit($settings->timeout + 90);

        try {
            $this->send('stage', 'search');
            $passages = $assistant->passages($sources, $assistant->keywords($question), $settings->passages);

            $this->send('sources', array_map(fn (Passage $passage) => [
                'number' => $passage->number,
                'title' => $passage->title,
                'source' => $passage->sourceTitle,
                'url' => $passage->url,
            ], $passages));
            $this->send('stage', 'write');

            foreach ($client->stream($assistant->messages($question, $passages)) as $piece) {
                $this->send('delta', $piece);

                if (connection_aborted()) {
                    return;
                }
            }

            $this->send('done', true);
        } catch (AiUnavailable) {
            $client->forgetAvailability();
            $this->send('failed', 'unavailable');
        } catch (Throwable $e) {
            report($e);
            $this->send('failed', 'error');
        }
    }

    private function send(string $event, mixed $data): void
    {
        echo 'event: '.$event."\n".'data: '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n\n";

        if (ob_get_level() > 0) {
            @ob_flush();
        }
        flush();
    }

    private function question(Request $request): string
    {
        return Str::limit(Str::squish((string) $request->query('q', '')), 200, '');
    }

    private function sourceId(Request $request): ?int
    {
        return ctype_digit((string) $request->query('quelle')) ? (int) $request->query('quelle') : null;
    }
}
