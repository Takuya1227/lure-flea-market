<?php

namespace App\Mail;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * 取引ステータス変更通知メール
 * 発送・受取・取引完了・キャンセル時に取引当事者へ送信
 */
class TransactionStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Transaction $transaction,
        public readonly User $recipient,
        public readonly string $statusLabel,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "【ルアマケ】取引ステータスが変更されました：{$this->statusLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.transaction-status-changed',
        );
    }
}
