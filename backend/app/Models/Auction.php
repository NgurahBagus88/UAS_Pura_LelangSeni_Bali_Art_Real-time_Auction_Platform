<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Auction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'starting_price',
        'bid_increment',
        'current_price',
        'buy_now_price',
        'start_time',
        'end_time',
        'status',
        'winner_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'starting_price' => 'decimal:2',
        'bid_increment' => 'decimal:2',
        'current_price' => 'decimal:2',
        'buy_now_price' => 'decimal:2',
    ];

    /**
     * Get the owner/seller of the auction.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the winner of the auction.
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    /**
     * Get the images of the auction.
     */
    public function images(): HasMany
    {
        return $this->hasMany(AuctionImage::class);
    }

    /**
     * Get all bids placed on this auction.
     */
    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }
}
