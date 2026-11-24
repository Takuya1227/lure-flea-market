<?php

namespace App\Mail;

use App\Models\Message;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * 新着メッセージ通知メール
 * 取引内でメッセージが送信された際に受信者へ送信
 */
class NewMessageMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Message $message,
        public readonly User $recipient,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '【ルアマケ】新しいメッセージが届きました',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.new-message',
        );
    }
}
