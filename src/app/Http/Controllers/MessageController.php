<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMessageRequest;
use App\Mail\NewMessageMail;
use App\Models\Message;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MessageController extends Controller
{
    /**
     * メッセージ送信
     * 取引当事者のみ送信可（MessagePolicy::create で認可）
     */
    public function store(SendMessageRequest $request, Transaction $transaction): RedirectResponse
    {
        // 認可: 取引当事者のみメッセージ送信可
        $this->authorize('create', [Message::class, $transaction]);

        $imagePath = null;

        // 画像添付がある場合のみ保存処理
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            // ランダムファイル名でセキュアに保存（元のファイル名は使用しない）
            $extension = $file->getClientOriginalExtension();
            $fileName  = Str::random(40) . '.' . strtolower($extension);
            $imagePath = $file->storeAs(
                "messages/{$transaction->id}",
                $fileName,
                'public'
            );
        }

        $message = Message::create([
            'transaction_id' => $transaction->id,
            'sender_id'      => auth()->id(),
            'body'           => $request->input('body'),
            'image_path'     => $imagePath,
            'is_read'        => false,
        ]);

        // 相手方への新着メッセージメール通知
        $recipient = auth()->id() === $transaction->buyer_id
            ? $transaction->seller
            : $transaction->buyer;

        // 受信者の通知設定を確認してから送信
        $settings = $recipient->notification_settings ?? [];
        $newMessageEnabled = $settings['new_message'] ?? true;

        if ($newMessageEnabled) {
            Mail::to($recipient->email)->queue(new NewMessageMail($message, $recipient));
        }

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'メッセージを送信しました。');
    }
}
