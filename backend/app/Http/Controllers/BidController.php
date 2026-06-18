<?php

namespace App\Http\Controllers;

use App\Http\Requests\PlaceBidRequest;
use App\Models\Auction;
use App\Models\Bid;
use App\Events\BidPlaced;
use App\Events\BidOutbid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BidController extends Controller
{
    /**
     * Store a newly created bid.
     */
    public function store(PlaceBidRequest $request, string $auctionId)
    {
        $validated = $request->validated();
        $user = $request->user();
        $amount = (float) $validated['amount'];

        return DB::transaction(function () use ($auctionId, $user, $amount) {
            $now = Carbon::now();

            // Lock the auction row
            $auction = Auction::where('id', $auctionId)->lockForUpdate()->firstOrFail();

            // 1. Time & Status Validation
            if ($auction->status !== 'active' || $now->lt($auction->start_time) || $now->gt($auction->end_time)) {
                throw ValidationException::withMessages([
                    'amount' => ['Penawaran hanya dapat dilakukan pada lelang yang sedang aktif.'],
                ]);
            }

            // 2. Owner validation
            if ($auction->user_id === $user->id) {
                throw ValidationException::withMessages([
                    'amount' => ['Anda tidak boleh menawar pada lelang Anda sendiri.'],
                ]);
            }

            // 3. Bid amount validation
            $bidsCount = Bid::where('auction_id', $auction->id)->count();

            if ($bidsCount === 0) {
                $minRequired = (float) $auction->starting_price;
                if ($amount < $minRequired) {
                    throw ValidationException::withMessages([
                        'amount' => ["Penawaran pertama minimal senilai harga awal yaitu Rp " . number_format($minRequired, 2, ',', '.')],
                    ]);
                }
            } else {
                $minRequired = (float) $auction->current_price + (float) $auction->bid_increment;
                if ($amount < $minRequired) {
                    throw ValidationException::withMessages([
                        'amount' => ["Penawaran harus minimal Rp " . number_format($minRequired, 2, ',', '.')],
                    ]);
                }
            }

            // Find current active bid to set as outbid
            $previousActiveBid = Bid::where('auction_id', $auction->id)
                ->where('status', 'active')
                ->first();

            if ($previousActiveBid) {
                $previousActiveBid->update(['status' => 'outbid']);
            }

            // Create the new active bid
            $newBid = Bid::create([
                'auction_id' => $auction->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'status' => 'active',
            ]);

            // Check and implement Anti-sniping (Bonus)
            $secondsLeft = $now->diffInSeconds($auction->end_time, false);
            $extended = false;
            if ($secondsLeft > 0 && $secondsLeft <= 30) {
                $auction->end_time = $auction->end_time->addSeconds(30);
                $extended = true;
            }

            // Update current price of the auction
            $auction->current_price = $amount;
            $auction->save();

            // Fetch updated bids count
            $updatedBidsCount = Bid::where('auction_id', $auction->id)->count();

            // Broadcast BidPlaced event
            broadcast(new BidPlaced([
                'auction_id' => $auction->id,
                'amount' => $amount,
                'bidder_name' => $user->name,
                'highest_bid' => $amount,
                'bids_count' => $updatedBidsCount,
                'ends_at' => $auction->end_time->toIso8601String(),
                'extended' => $extended,
            ]))->toOthers();

            // Notify outbid user
            if ($previousActiveBid && $previousActiveBid->user_id !== $user->id) {
                broadcast(new BidOutbid([
                    'auction_id' => $auction->id,
                    'auction_title' => $auction->title,
                    'new_highest_bid' => $amount,
                    'userId' => $previousActiveBid->user_id
                ]));
            }

            return response()->json([
                'message' => 'Penawaran berhasil diajukan.',
                'bid' => $newBid->load('user'),
                'auction' => $auction->load('images')
            ], 201);
        });
    }

    /**
     * Get bids of specific auction.
     */
    public function index(string $auctionId)
    {
        $bids = Bid::with('user')
            ->where('auction_id', $auctionId)
            ->orderBy('amount', 'desc')
            ->get();

        return response()->json($bids);
    }
}
