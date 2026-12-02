<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\HelpArticleTargetRole;
use App\Models\HelpArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<HelpArticle> */
class HelpArticleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = fake()->sentence(4);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->regexify('[a-z0-9]{12}'),
            'category' => 'Primeiros passos',
            'target_role' => HelpArticleTargetRole::All,
            'content' => fake()->paragraph(),
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
