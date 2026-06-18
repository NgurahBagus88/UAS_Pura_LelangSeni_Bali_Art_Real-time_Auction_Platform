<?php

namespace App\Jobs;

use App\Models\Auction;
use App\Events\AuctionEnded;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class CloseAuctionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Auction $auction;

    /**
     * Create a new job instance.
     */
    public function __construct(Auction $auction)
    {
        $this->auction = $auction;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Eager load relationships for final reporting
        $this->auction->load(['winner']);

        $winnerName = $this->auction->winner ? $this->auction->winner->name : null;

        // Broadcast the AuctionEnded event
        broadcast(new AuctionEnded([
            'auction_id' => $this->auction->id,
            'status' => 'ended',
            'winner_id' => $this->auction->winner_id,
            'winner_name' => $winnerName,
            'final_price' => $this->auction->current_price,
        ]));
    }
}
