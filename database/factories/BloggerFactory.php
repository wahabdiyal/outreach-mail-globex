<?php

namespace Database\Factories;

use App\Models\Blogger;
use Illuminate\Database\Eloquent\Factories\Factory;

class BloggerFactory extends Factory
{
    protected $model = Blogger::class;

    public function definition()
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'website' => $this->faker->url(),
            'domain_rating' => $this->faker->numberBetween(10, 90),
            'monthly_traffic' => $this->faker->numberBetween(1000, 100000),
            'niche' => $this->faker->randomElement(['Technology', 'Health', 'Finance', 'Travel', 'Food']),
            'status' => 'active',
        ];
    }
}
