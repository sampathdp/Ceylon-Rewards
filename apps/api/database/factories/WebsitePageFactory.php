<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Content\Enums\PageStatus;
use App\Modules\Content\Models\WebsitePage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WebsitePage> */
class WebsitePageFactory extends Factory
{
    protected $model = WebsitePage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'slug' => 'demo-page-'.$n,
            'title' => 'Demo page '.$n,
            'status' => PageStatus::Draft,
        ];
    }
}
