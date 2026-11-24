<?php

namespace App\Mail;

use App\Models\Transaction;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * 商品売れたメール
 * 購入が確定した際に出品者へ送信
 */
class LureSoldMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '【ルアマケ】商品が売れました！',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.lure-sold',
        );
    }
}
