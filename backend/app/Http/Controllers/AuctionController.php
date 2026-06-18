<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuctionRequest;
use App\Http\Requests\UpdateAuctionRequest;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Jobs\CloseAuctionJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class AuctionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $status = $request->query('status', 'active');

        $query = Auction::with(['user', 'images'])
            ->withCount('bids');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $auctions = $query->orderBy('start_time', 'desc')->get();

        return response()->json($auctions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAuctionRequest $request)
    {
        $validated = $request->validated();
        $now = Carbon::now();
        $startTime = Carbon::parse($validated['start_time']);

        $status = $startTime->lte($now) ? 'active' : 'scheduled';

        $auction = Auction::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'starting_price' => $validated['starting_price'],
            'bid_increment' => $validated['bid_increment'],
            'current_price' => $validated['starting_price'],
            'buy_now_price' => $validated['buy_now_price'] ?? null,
            'start_time' => $startTime,
            'end_time' => Carbon::parse($validated['end_time']),
            'status' => $status,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('auctions', 'public');
                AuctionImage::create([
                    'auction_id' => $auction->id,
                    'path' => Storage::url($path),
                ]);
            }
        }

        return response()->json($auction->load('images'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $auction = Auction::with([
            'user',
            'images',
            'winner',
            'bids' => function ($query) {
                $query->with('user')->orderBy('amount', 'desc');
            }
        ])
        ->withCount('bids')
        ->findOrFail($id);

        return response()->json($auction);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAuctionRequest $request, string $id)
    {
        $auction = Auction::findOrFail($id);
        $validated = $request->validated();

        $auction->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'starting_price' => $validated['starting_price'],
            'bid_increment' => $validated['bid_increment'],
            'current_price' => $validated['starting_price'], // reset current price to starting if not started
            'buy_now_price' => $validated['buy_now_price'] ?? null,
            'start_time' => Carbon::parse($validated['start_time']),
            'end_time' => Carbon::parse($validated['end_time']),
        ]);

        if ($request->hasFile('images')) {
            // Delete old images
            foreach ($auction->images as $img) {
                $oldPath = str_replace('/storage/', '', $img->path);
                Storage::disk('public')->delete($oldPath);
                $img->delete();
            }

            // Store new images
            foreach ($request->file('images') as $image) {
                $path = $image->store('auctions', 'public');
                AuctionImage::create([
                    'auction_id' => $auction->id,
                    'path' => Storage::url($path),
                ]);
            }
        }

        return response()->json($auction->load('images'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $auction = Auction::findOrFail($id);

        // Check if user is owner and status is scheduled
        if ($auction->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($auction->status !== 'scheduled') {
            return response()->json(['message' => 'Hanya lelang dengan status scheduled yang dapat dihapus.'], 422);
        }

        foreach ($auction->images as $img) {
            $oldPath = str_replace('/storage/', '', $img->path);
            Storage::disk('public')->delete($oldPath);
        }

        $auction->delete();

        return response()->json(['message' => 'Lelang berhasil dihapus.']);
    }

    /**
     * Get auctions owned by logged-in user.
     */
    public function myAuctions(Request $request)
    {
        $auctions = Auction::with(['images', 'winner'])
            ->withCount('bids')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($auctions);
    }

    /**
     * Buy Now Action (Bonus Feature)
     */
    public function buyNow(Request $request, string $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $auction = Auction::where('id', $id)->lockForUpdate()->firstOrFail();
            $user = $request->user();

            if ($auction->status !== 'active') {
                return response()->json(['message' => 'Lelang tidak aktif.'], 422);
            }

            if (!$auction->buy_now_price) {
                return response()->json(['message' => 'Lelang ini tidak menyediakan fitur Beli Sekarang.'], 422);
            }

            if ($auction->user_id === $user->id) {
                return response()->json(['message' => 'Anda tidak boleh membeli barang Anda sendiri.'], 422);
            }

            // Set all active bids to outbid
            Bid::where('auction_id', $auction->id)
                ->where('status', 'active')
                ->update(['status' => 'outbid']);

            // Create won bid
            $bid = Bid::create([
                'auction_id' => $auction->id,
                'user_id' => $user->id,
                'amount' => $auction->buy_now_price,
                'status' => 'won',
            ]);

            // Update auction to ended with winner
            $auction->update([
                'current_price' => $auction->buy_now_price,
                'status' => 'ended',
                'winner_id' => $user->id,
            ]);

            // Dispatch CloseAuctionJob which broadcasts AuctionEnded
            CloseAuctionJob::dispatch($auction);

            return response()->json([
                'message' => 'Pembelian berhasil.',
                'auction' => $auction->load(['images', 'winner', 'user'])
            ]);
        });
    }
}
