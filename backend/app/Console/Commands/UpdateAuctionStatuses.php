<?php

namespace App\Console\Commands;

use App\Models\Auction;
use App\Models\Bid;
use App\Jobs\CloseAuctionJob;
use Illuminate\Console\Command;
use Carbon\Carbon;

class UpdateAuctionStatuses extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auctions:update-statuses';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update auction statuses based on start and end times';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $now = Carbon::now();

        // 1. Transition scheduled -> active
        $scheduledToActive = Auction::where('status', 'scheduled')
            ->where('start_time', '<=', $now)
            ->get();

        foreach ($scheduledToActive as $auction) {
            $auction->update(['status' => 'active']);
            $this->info("Auction ID {$auction->id} ('{$auction->title}') is now active.");
        }

        // 2. Transition active -> ended
        $activeToEnded = Auction::where('status', 'active')
            ->where('end_time', '<=', $now)
            ->get();

        foreach ($activeToEnded as $auction) {
            // Find highest active bid
            $highestBid = Bid::where('auction_id', $auction->id)
                ->where('status', 'active')
                ->orderBy('amount', 'desc')
                ->first();

            if ($highestBid) {
                $highestBid->update(['status' => 'won']);
                $auction->update([
                    'status' => 'ended',
                    'winner_id' => $highestBid->user_id,
                ]);
                $this->info("Auction ID {$auction->id} ended. Winner ID: {$highestBid->user_id}.");
            } else {
                $auction->update([
                    'status' => 'ended',
                    'winner_id' => null,
                ]);
                $this->info("Auction ID {$auction->id} ended with no bids.");
            }

            // Dispatch background Job to broadcast AuctionEnded event
            CloseAuctionJob::dispatch($auction);
        }
    }
}
