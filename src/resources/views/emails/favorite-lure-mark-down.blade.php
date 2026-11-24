<x-mail::message>
# お気に入り商品が値下げされました

{{ $recipient->display_name }} さん、こんにちは。

お気に入りに登録している商品が値下げされました。

**商品名:** {{ $lure->model_name }}
**値下げ前:** ¥{{ number_format($oldPrice) }}
**値下げ後:** ¥{{ number_format($newPrice) }}（¥{{ number_format($oldPrice - $newPrice) }} お得！）

<x-mail::button :url="route('lures.show', $lure)">
商品を確認する
</x-mail::button>

このメールはルアマケからの自動送信です。<br>
通知設定はマイページの通知設定から変更できます。

{{ config('app.name') }}
</x-mail::message>
