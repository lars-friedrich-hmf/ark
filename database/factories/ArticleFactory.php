<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Source;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = 'Artikel '.fake()->unique()->word();

        return [
            'source_id' => Source::factory(),
            'slug' => Str::slug($title),
            'title' => $title,
            'language' => 'de',
            'excerpt' => 'Kurzer Anriss.',
            'body' => "## Abschnitt\n\nEin Absatz mit Inhalt.",
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(['is_published' => false]);
    }
}
