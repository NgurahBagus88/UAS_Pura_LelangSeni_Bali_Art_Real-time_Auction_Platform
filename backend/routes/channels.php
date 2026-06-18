<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('auction.{auctionId}', function ($user, $auctionId) {
    return true;
});

Broadcast::channel('presence-auction.{auctionId}', function ($user, $auctionId) {
    return ['id' => $user->id, 'name' => $user->name];
});
