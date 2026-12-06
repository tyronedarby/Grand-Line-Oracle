<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegisterAccount
{
    public function create(array $credentials): User
    {
        return DB::transaction(function () use ($credentials) {
            $user = User::create($credentials);
            $wallet = $user->wallet()->create(['balance' => 10000]);
            $wallet->transactions()->create(['reference' => 'starting-reward', 'amount' => 10000]);

            return $user;
        }, 3);
    }
}
