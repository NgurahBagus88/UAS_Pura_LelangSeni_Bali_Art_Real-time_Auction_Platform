<?php

namespace App\Http\Requests;

use App\Models\Auction;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAuctionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $auctionId = $this->route('auction');
        $auction = $auctionId instanceof Auction ? $auctionId : Auction::find($auctionId);

        return $auction && $auction->user_id === $this->user()->id && $auction->status === 'scheduled';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'starting_price' => 'required|numeric|min:0.01',
            'bid_increment' => 'required|numeric|min:0.01',
            'buy_now_price' => 'nullable|numeric|gt:starting_price',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'images' => 'nullable|array|max:5',
            'images.*' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];
    }
}
