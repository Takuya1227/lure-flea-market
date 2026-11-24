<?php

namespace Tests\Feature;

use App\Models\Lure;
use App\Models\Message;
use App\Models\ShippingAddress;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * フェーズ6: メッセージ機能テスト
 *
 * テスト方針:
 * - 取引外ユーザーはメッセージ送信不可（403）
 * - XSS試行がBladeの {{ }} でエスケープされる
 * - 未読カウント（取引詳細を開いた際に相手メッセージを既読にする）
 * - 画像添付の正常系・異常系
 * - 通知設定の表示・更新
 */
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private User $buyer;
    private User $seller;
    private User $outsider;
    private Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seller = User::factory()->create();
        $this->buyer  = User::factory()->create();
        $this->outsider = User::factory()->create();

        $lure = Lure::factory()->create([
            'seller_id' => $this->seller->id,
            'status'    => 'sold',
        ]);

        $address = ShippingAddress::factory()->create(['user_id' => $this->buyer->id]);

        $this->transaction = Transaction::factory()->create([
            'lure_id'             => $lure->id,
            'buyer_id'            => $this->buyer->id,
            'seller_id'           => $this->seller->id,
            'shipping_address_id' => $address->id,
            'status'              => 'paid',
        ]);
    }

    // ===== 6-1: メッセージ送信（正常系） =====

    /** 購入者がメッセージを送信できる */
    public function test_buyer_can_send_message(): void
    {
        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body' => 'よろしくお願いします。',
            ]);

        $response->assertRedirect(route('transactions.show', $this->transaction));
        $this->assertDatabaseHas('messages', [
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->buyer->id,
            'body'           => 'よろしくお願いします。',
            'is_read'        => false,
        ]);
    }

    /** 出品者がメッセージを送信できる */
    public function test_seller_can_send_message(): void
    {
        $response = $this->actingAs($this->seller)
            ->post(route('messages.store', $this->transaction), [
                'body' => '発送準備を進めます。',
            ]);

        $response->assertRedirect(route('transactions.show', $this->transaction));
        $this->assertDatabaseHas('messages', [
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->seller->id,
            'body'           => '発送準備を進めます。',
        ]);
    }

    // ===== 6-2: 認可テスト（取引外ユーザーの排除） =====

    /** 取引外のユーザーはメッセージを送信できない（403） */
    public function test_outsider_cannot_send_message_to_transaction(): void
    {
        $response = $this->actingAs($this->outsider)
            ->post(route('messages.store', $this->transaction), [
                'body' => '不正アクセス試行',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('messages', [
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->outsider->id,
        ]);
    }

    /** 未認証ユーザーはメッセージを送信できない（リダイレクト） */
    public function test_unauthenticated_user_cannot_send_message(): void
    {
        $response = $this->post(route('messages.store', $this->transaction), [
            'body' => '未認証アクセス試行',
        ]);

        $response->assertRedirect('/login');
    }

    // ===== 6-3: XSSテスト =====

    /**
     * XSSを試みるメッセージ本文が取引詳細ページで安全にエスケープされる
     * Bladeの {{ }} は htmlspecialchars でエスケープされるため、スクリプトタグは無害化される
     */
    public function test_xss_attempt_in_message_body_is_escaped_in_view(): void
    {
        $xssPayload = '<script>alert("XSS")</script>';

        // メッセージを直接作成（DBに保存）
        Message::factory()->create([
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->seller->id,
            'body'           => $xssPayload,
        ]);

        // 取引詳細ページを表示
        $response = $this->actingAs($this->buyer)
            ->get(route('transactions.show', $this->transaction));

        $response->assertOk();

        // エスケープされた文字列が含まれること（生のスクリプトタグは含まれないこと）
        $response->assertSee(htmlspecialchars($xssPayload, ENT_QUOTES, 'UTF-8'), false);
        $response->assertDontSee('<script>alert("XSS")</script>', false);
    }

    // ===== 6-4: 既読マークテスト =====

    /** 取引詳細を開くと相手からの未読メッセージが既読になる */
    public function test_unread_messages_from_sender_are_marked_read_on_show(): void
    {
        // 出品者から購入者へのメッセージを作成（未読）
        $message = Message::factory()->create([
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->seller->id,
            'is_read'        => false,
            'read_at'        => null,
        ]);

        // 購入者が取引詳細ページを開く
        $this->actingAs($this->buyer)
            ->get(route('transactions.show', $this->transaction));

        // メッセージが既読になっていること
        $message->refresh();
        $this->assertTrue($message->is_read);
        $this->assertNotNull($message->read_at);
    }

    /** 自分が送ったメッセージは既読マークを変更しない */
    public function test_own_messages_are_not_marked_read_by_own_view(): void
    {
        // 購入者が自分で送ったメッセージ（未読フラグは初期値 false）
        $ownMessage = Message::factory()->create([
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->buyer->id,
            'is_read'        => false,
        ]);

        // 購入者自身が取引詳細を開く
        $this->actingAs($this->buyer)
            ->get(route('transactions.show', $this->transaction));

        // 自分のメッセージの is_read は変化しない（相手が開いていないので false のまま）
        $ownMessage->refresh();
        $this->assertFalse($ownMessage->is_read);
    }

    // ===== 6-5: バリデーションテスト =====

    /** 本文も画像もない場合は送信できない */
    public function test_message_requires_body_or_image(): void
    {
        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body' => '',
            ]);

        $response->assertSessionHasErrors('body');
        $this->assertDatabaseCount('messages', 0);
    }

    /** 本文が2000文字を超える場合はバリデーションエラー */
    public function test_message_body_max_length_validation(): void
    {
        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body' => str_repeat('あ', 2001),
            ]);

        $response->assertSessionHasErrors('body');
    }

    // ===== 6-6: 画像添付テスト =====

    /** 有効な画像を添付してメッセージを送信できる */
    public function test_buyer_can_send_message_with_image(): void
    {
        Storage::fake('public');

        // GD拡張が使えない環境でも動作するよう、ダミーJPEGバイナリを直接作成
        $fakeJpeg = UploadedFile::fake()->create('lure.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body'  => '画像を送ります。',
                'image' => $fakeJpeg,
            ]);

        $response->assertRedirect(route('transactions.show', $this->transaction));

        $message = Message::where('transaction_id', $this->transaction->id)->first();
        $this->assertNotNull($message);
        $this->assertNotNull($message->image_path);
        $this->assertStringStartsWith("messages/{$this->transaction->id}/", $message->image_path);
        Storage::disk('public')->assertExists($message->image_path);
    }

    /** 画像のみ（本文なし）でメッセージを送信できる */
    public function test_buyer_can_send_image_only_message(): void
    {
        Storage::fake('public');

        $fakePng = UploadedFile::fake()->create('catch.png', 50, 'image/png');

        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'image' => $fakePng,
            ]);

        $response->assertRedirect(route('transactions.show', $this->transaction));

        $message = Message::where('transaction_id', $this->transaction->id)->first();
        $this->assertNotNull($message);
        $this->assertNull($message->body);
        $this->assertNotNull($message->image_path);
    }

    /** 無効なファイル形式（PDF）はアップロードできない */
    public function test_invalid_file_type_is_rejected(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body'  => '不正ファイル',
                'image' => UploadedFile::fake()->create('malware.pdf', 100, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('messages', 0);
    }

    /** 5MBを超えるファイルはアップロードできない */
    public function test_oversized_image_is_rejected(): void
    {
        Storage::fake('public');

        // 5121KB のダミーファイル（MIMEタイプは image/jpeg で、サイズ超過のみ検証）
        $oversized = UploadedFile::fake()->create('huge.jpg', 5121, 'image/jpeg');

        $response = $this->actingAs($this->buyer)
            ->post(route('messages.store', $this->transaction), [
                'body'  => '大きな画像',
                'image' => $oversized,
            ]);

        $response->assertSessionHasErrors('image');
        $this->assertDatabaseCount('messages', 0);
    }

    // ===== 6-7: 通知設定テスト =====

    /** 通知設定画面が表示される */
    public function test_notification_settings_page_is_displayed(): void
    {
        $response = $this->actingAs($this->buyer)
            ->get(route('mypage.notifications.edit'));

        $response->assertOk();
        $response->assertViewIs('mypage.notification-settings');
    }

    /** 通知設定を更新できる */
    public function test_notification_settings_can_be_updated(): void
    {
        $response = $this->actingAs($this->buyer)
            ->patch(route('mypage.notifications.update'), [
                'new_message'        => '0',
                'lure_sold'          => '1',
                'transaction_status' => '0',
                'price_changed'      => '1',
            ]);

        $response->assertRedirect(route('mypage.notifications.edit'));
        $this->buyer->refresh();

        $settings = $this->buyer->notification_settings;
        $this->assertFalse($settings['new_message']);
        $this->assertTrue($settings['lure_sold']);
        $this->assertFalse($settings['transaction_status']);
        $this->assertTrue($settings['price_changed']);
    }

    /** 未認証ユーザーは通知設定にアクセスできない */
    public function test_unauthenticated_user_cannot_access_notification_settings(): void
    {
        $this->get(route('mypage.notifications.edit'))->assertRedirect('/login');
        $this->patch(route('mypage.notifications.update'), [])->assertRedirect('/login');
    }

    // ===== 6-8: 取引詳細ビューにメッセージが表示される =====

    /** 取引詳細ページにメッセージ一覧が表示される */
    public function test_messages_are_displayed_on_transaction_show(): void
    {
        Message::factory()->create([
            'transaction_id' => $this->transaction->id,
            'sender_id'      => $this->seller->id,
            'body'           => '発送します！',
        ]);

        $response = $this->actingAs($this->buyer)
            ->get(route('transactions.show', $this->transaction));

        $response->assertOk();
        $response->assertSee('発送します！');
    }
}
