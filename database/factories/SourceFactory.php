<?php

namespace Database\Factories;

use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Source>
 */
class SourceFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Quelle '.fake()->unique()->word();

        return [
            'slug' => Str::slug($title),
            'type' => 'local',
            'title' => $title,
            'language' => 'de',
            'version' => '2026-12',
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }

    public function archive(string $book = 'beispielwiki_de_test_2026-10'): static
    {
        return $this->state([
            'type' => Source::TYPE_ZIM,
            'external_id' => preg_replace('/_\d{4}-\d{2}$/', '', $book).':',
            'book' => $book,
            'article_count' => 3,
        ]);
    }
}
