<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AuctionFactory extends Factory
{
    protected $model = Auction::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startingPrice = $this->faker->randomFloat(2, 500000, 15000000); // 500K to 15M IDR
        return [
            'user_id' => User::factory(),
            'title' => 'Lukisan Seni ' . $this->faker->words(2, true),
            'description' => 'Karya seni Bali yang memukau. Dibuat dengan dedikasi tinggi oleh seniman lokal Bali, menggunakan warna-warna tradisional Bali dan detail pahatan/sapuan kuas yang sangat halus. Sangat cocok sebagai koleksi pajangan ruang tamu.',
            'starting_price' => $startingPrice,
            'bid_increment' => $this->faker->randomElement([50000, 100000, 200000, 500000]),
            'current_price' => $startingPrice,
            'buy_now_price' => $this->faker->boolean(60) ? round($startingPrice * 1.6 / 10000) * 10000 : null,
            'start_time' => now()->subDays(1),
            'end_time' => now()->addDays(2),
            'status' => 'active',
            'winner_id' => null,
        ];
    }
}
