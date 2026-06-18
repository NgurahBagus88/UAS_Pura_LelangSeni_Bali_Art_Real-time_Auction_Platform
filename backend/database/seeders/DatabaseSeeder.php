<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create Demo Users
        $seller = User::create([
            'name' => 'Wayan Seller',
            'email' => 'seller@example.com',
            'password' => Hash::make('password'),
        ]);

        $bidder = User::create([
            'name' => 'Made Bidder',
            'email' => 'bidder@example.com',
            'password' => Hash::make('password'),
        ]);

        $otherUsers = User::factory(3)->create();

        // Mock image paths corresponding to Balinese art assets
        $mockImages = [
            '/storage/auctions/painting_barong.webp',
            '/storage/auctions/sculpture_garuda.webp',
            '/storage/auctions/painting_ubud.webp',
        ];

        // 2. Active Auction 1 (Lukisan Barong)
        $auction1 = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Lukisan Klasik Barong Kamasan Klungkung',
            'description' => 'Lukisan klasik bergaya Kamasan Klungkung yang menceritakan pertempuran abadi antara kebajikan (Barong) dan kebatilan (Rangda). Dibuat dengan pewarna alam di atas kanvas blacu tradisional oleh seniman senior Klungkung. Sangat langka dan bernilai tinggi.',
            'starting_price' => 5000000.00,
            'bid_increment' => 250000.00,
            'current_price' => 5500000.00,
            'buy_now_price' => 9000000.00,
            'start_time' => Carbon::now()->subHours(2),
            'end_time' => Carbon::now()->addHours(6),
            'status' => 'active',
        ]);

        AuctionImage::create([
            'auction_id' => $auction1->id,
            'path' => $mockImages[0]
        ]);

        // Place a bid on Auction 1
        Bid::create([
            'auction_id' => $auction1->id,
            'user_id' => $bidder->id,
            'amount' => 5500000.00,
            'status' => 'active',
        ]);

        // 3. Active Auction 2 (Ukiran Garuda)
        $auction2 = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Patung Garuda Wisnu Kencana Kayu Jati Lama',
            'description' => 'Patung ukiran tangan berbahan kayu jati lama berukuran tinggi 75cm. Memiliki detail ukiran sangat rumit dan presisi tinggi pada bagian bulu sayap dan mahkota Dewa Wisnu. Dibuat oleh pemahat maestro di desa Mas, Gianyar.',
            'starting_price' => 12000000.00,
            'bid_increment' => 500000.00,
            'current_price' => 12000000.00,
            'buy_now_price' => 20000000.00,
            'start_time' => Carbon::now()->subHours(12),
            'end_time' => Carbon::now()->addMinutes(30), // ending soon for demo purposes!
            'status' => 'active',
        ]);

        AuctionImage::create([
            'auction_id' => $auction2->id,
            'path' => $mockImages[1]
        ]);

        // 4. Scheduled Auction (Lukisan Ubud)
        $auction3 = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Lukisan Kehidupan Sawah Ubud Era 1980',
            'description' => 'Lukisan pemandangan sawah terasering di Ubud yang asri, menggambarkan aktivitas tani Bali tradisional di pagi hari. Bergaya realis-dekoratif khas Ubud dengan detail pepohonan kelapa yang rimbun dan sapi pembajak sawah.',
            'starting_price' => 8000000.00,
            'bid_increment' => 300000.00,
            'current_price' => 8000000.00,
            'buy_now_price' => 15000000.00,
            'start_time' => Carbon::now()->addHours(2),
            'end_time' => Carbon::now()->addDays(3),
            'status' => 'scheduled',
        ]);

        AuctionImage::create([
            'auction_id' => $auction3->id,
            'path' => $mockImages[2]
        ]);

        // 5. Ended Auction (Keris Bali)
        $auction4 = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Keris Pusaka Bali Naga Sasra Klungkung',
            'description' => 'Keris pusaka Bali lamen dengan luk 13 bermotif Naga Sasra kinatah emas. Warangka terbuat dari kayu Pelet bermotif pelet doreng macan yang sangat indah alami dengan pendok perak ukir khas Klungkung.',
            'starting_price' => 15000000.00,
            'bid_increment' => 500000.00,
            'current_price' => 17000000.00,
            'buy_now_price' => 25000000.00,
            'start_time' => Carbon::now()->subDays(2),
            'end_time' => Carbon::now()->subHours(1),
            'status' => 'ended',
            'winner_id' => $bidder->id,
        ]);

        AuctionImage::create([
            'auction_id' => $auction4->id,
            'path' => $mockImages[0]
        ]);

        Bid::create([
            'auction_id' => $auction4->id,
            'user_id' => $otherUsers[0]->id,
            'amount' => 16000000.00,
            'status' => 'outbid',
        ]);

        Bid::create([
            'auction_id' => $auction4->id,
            'user_id' => $bidder->id,
            'amount' => 17000000.00,
            'status' => 'won',
        ]);
    }
}
