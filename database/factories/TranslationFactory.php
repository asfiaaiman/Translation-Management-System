<?php

namespace Database\Factories;

use App\Models\Translation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Translation>
 */
class TranslationFactory extends Factory
{
    protected $model = Translation::class;

    public function definition(): array
    {
        return [
            'key' => 'app.'.fake()->unique()->lexify('????').'.'.fake()->word(),
            'locale' => fake()->randomElement(Translation::supportedLocales()),
            'content' => fake()->realTextBetween(10, 200),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Translation $translation): void {
            $slugs = fake()->randomElements(
                ['mobile', 'desktop', 'web', 'auth', 'dashboard', 'admin'],
                fake()->numberBetween(1, 3)
            );
            $translation->syncTagsFromSlugs($slugs);
        });
    }
}
