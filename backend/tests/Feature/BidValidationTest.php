<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Carbon\Carbon;

class BidValidationTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test that user cannot bid on their own auction.
     */
    public function test_user_cannot_bid_on_their_own_auction(): void
    {
        $seller = User::factory()->create();
        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'status' => 'active',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        $response = $this->actingAs($seller)
            ->postJson("/api/auctions/{$auction->id}/bids", [
                'amount' => $auction->starting_price + $auction->bid_increment
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('amount');
    }

    /**
     * Test that first bid must be greater than or equal to starting price.
     */
    public function test_bid_must_be_greater_than_or_equal_to_starting_price_on_first_bid(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();
        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'starting_price' => 100000.00,
            'bid_increment' => 20000.00,
            'current_price' => 100000.00,
            'status' => 'active',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        // Bidding below starting price must fail
        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bids", [
                'amount' => 90000.00
            ]);

        $response->assertStatus(422);

        // Bidding equal to starting price must succeed
        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bids", [
                'amount' => 100000.00
            ]);

        $response->assertStatus(201);
        $this->assertEquals(100000.00, (float) $auction->fresh()->current_price);
    }

    /**
     * Test that subsequent bids must be at least current_price + bid_increment.
     */
    public function test_subsequent_bids_must_respect_increment(): void
    {
        $seller = User::factory()->create();
        $bidder1 = User::factory()->create();
        $bidder2 = User::factory()->create();
        
        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Test Lukisan',
            'description' => 'Test deskripsi',
            'starting_price' => 100000.00,
            'bid_increment' => 20000.00,
            'current_price' => 100000.00,
            'status' => 'active',
            'start_time' => now()->subHour(),
            'end_time' => now()->addHour(),
        ]);

        // Place first bid
        Bid::create([
            'auction_id' => $auction->id,
            'user_id' => $bidder1->id,
            'amount' => 100000.00,
            'status' => 'active',
        ]);

        // Subsequent bid below (current_price + increment) must fail: 100000 + 20000 = 120000
        $response = $this->actingAs($bidder2)
            ->postJson("/api/auctions/{$auction->id}/bids", [
                'amount' => 110000.00
            ]);
        $response->assertStatus(422);

        // Subsequent bid equal or higher than 120000 must succeed
        $response = $this->actingAs($bidder2)
            ->postJson("/api/auctions/{$auction->id}/bids", [
                'amount' => 125000.00
            ]);
        
        $response->assertStatus(201);
        $this->assertEquals(125000.00, (float) $auction->fresh()->current_price);
    }

    /**
     * Test that bids on inactive auctions are rejected.
     */
    public function test_cannot_bid_on_inactive_auctions(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        // 1. Scheduled auction (starts in future)
        $scheduledAuction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Scheduled Art',
            'description' => 'Desc',
            'starting_price' => 100000.00,
            'bid_increment' => 20000.00,
            'current_price' => 100000.00,
            'status' => 'scheduled',
            'start_time' => now()->addHour(),
            'end_time' => now()->addHours(2),
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$scheduledAuction->id}/bids", [
                'amount' => 120000.00
            ]);
        $response->assertStatus(422);

        // 2. Ended auction (closed in past)
        $endedAuction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Ended Art',
            'description' => 'Desc',
            'starting_price' => 100000.00,
            'bid_increment' => 20000.00,
            'current_price' => 100000.00,
            'status' => 'ended',
            'start_time' => now()->subHours(2),
            'end_time' => now()->subHour(),
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$endedAuction->id}/bids", [
                'amount' => 120000.00
            ]);
        $response->assertStatus(422);
    }
}
