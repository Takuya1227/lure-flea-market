<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\Transaction;
use App\Models\User;

class MessagePolicy
{
    /**
     * 取引当事者（購入者・出品者）のみメッセージを送信できる
     */
    public function create(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->buyer_id
            || $user->id === $transaction->seller_id;
    }

    /**
     * 自分が送信したメッセージのみ削除できる
     */
    public function delete(User $user, Message $message): bool
    {
        return $user->id === $message->sender_id;
    }
}
