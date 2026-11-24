<x-mail::message>
# 商品が売れました！

{{ $transaction->seller->display_name }} さん、おめでとうございます！

あなたの出品商品が購入されました。

**商品名:** {{ $transaction->lure->model_name }}
**販売価格:** ¥{{ number_format($transaction->price) }}
**受取金額:** ¥{{ number_format($transaction->seller_earnings) }}（手数料10%差し引き後）

商品を梱包して発送してください。<br>
発送後は取引詳細ページから「発送しました」ボタンを押してください。

<x-mail::button :url="route('transactions.show', $transaction)">
取引詳細を確認する
</x-mail::button>

このメールはルアマケからの自動送信です。

{{ config('app.name') }}
</x-mail::message>
