<x-mail::message>
# 取引ステータスが変更されました

{{ $recipient->display_name }} さん、こんにちは。

取引のステータスが更新されました。

**商品名:** {{ $transaction->lure->model_name }}
**新しいステータス:** {{ $statusLabel }}

<x-mail::button :url="route('transactions.show', $transaction)">
取引詳細を確認する
</x-mail::button>

このメールはルアマケからの自動送信です。<br>
通知設定はマイページの通知設定から変更できます。

{{ config('app.name') }}
</x-mail::message>
