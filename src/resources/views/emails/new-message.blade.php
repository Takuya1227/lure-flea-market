<x-mail::message>
# 新しいメッセージが届きました

{{ $recipient->display_name }} さん、こんにちは。

取引内に新しいメッセージが届きました。

**送信者:** {{ $message->sender->display_name }}

@if ($message->body)
**メッセージ内容:**

{{ $message->body }}
@endif

@if ($message->image_path)
画像が添付されています。取引詳細ページでご確認ください。
@endif

<x-mail::button :url="route('transactions.show', $message->transaction)">
取引詳細を確認する
</x-mail::button>

このメールはルアマケからの自動送信です。<br>
通知設定はマイページの通知設定から変更できます。

{{ config('app.name') }}
</x-mail::message>
