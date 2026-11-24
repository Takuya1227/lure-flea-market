<?php

namespace App\Mail;

use App\Models\Lure;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * いいね商品値下げ通知メール
 * お気に入り登録した商品が値下げされた際に登録ユーザー全員へ送信
 */
class FavoriteLureMarkDownMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Lure $lure,
        public readonly User $recipient,
        public readonly int $oldPrice,
        public readonly int $newPrice,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '【ルアマケ】お気に入り商品が値下げされました',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.favorite-lure-mark-down',
        );
    }
}
