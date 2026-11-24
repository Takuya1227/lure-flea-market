# ルアマケ 決定事項ログ

技術選定・設計判断の記録。「なぜそれを選んだか」を残す。

---

## 2026-11-02

### サービス基本仕様
| 項目 | 決定内容 | 理由 |
|---|---|---|
| サービス名 | ルアマケ（LureMake） | — |
| 対応カテゴリ | バス・トラウト・ソルト | — |
| 対応デバイス | PCブラウザ・スマホブラウザ | 将来的にiOS/Android拡張予定 |
| 出品単位 | 1出品 = 1個 | フリマの性質上、数量管理は不要 |
| 値下げ交渉 | コメント方式（専用機能なし） | 初期リリースはシンプルに。専用機能は電気通信事業届出と関係なし |
| 販売手数料 | 10% | メルカリ等の相場に合わせた |
| 本人確認 | 初期なし → 将来的に外部eKYCサービス連携（LIQUID eKYC等） | 初期は開発コスト優先。usersテーブルにkyc_statusカラムを予め用意 |
| ブランド・カラー入力 | ハイブリッド（選択式 + 自由入力） | 検索精度と柔軟性のバランス |

### 技術スタック
| ツール/サービス | 採用理由 |
|---|---|
| **Laravel 11（PHP 8.2+）** | さくらのサーバ対応、日本語ドキュメント豊富、セキュリティ機能充実 |
| **Blade + Tailwind CSS + Alpine.js** | Laravelと一体で動く、スマホ対応容易 |
| **MySQL 8.0** | さくらのレンタルサーバ標準サポート |
| **PAY.JP** | 日本語サポート、トークン方式でカード情報をサーバに保存しない |
| **Git + GitHub（privateリポジトリ）** | コードの安全な管理 |
| **さくらのレンタルサーバ（スタンダードプラン以上）** | SSHアクセスが必要なため |

### Git/GitHub
| 項目 | 内容 |
|---|---|
| リポジトリ | github.com/Takuya1227/lure-flea-market（private） |
| 使用アカウント | Takuya1227（個人）/ bnx-otsuka（仕事・デフォルト） |
| 認証方式 | SSH鍵（~/.ssh/id_ed25519_takuya1227）でアカウント使い分け |
| SSH Host設定 | `github-takuya` → Takuya1227用、`github.com` → bnx-otsuka用 |

### 開発環境
| ツール | 採用理由 |
|---|---|
| **Laravel（PHP）** | さくらのレンタルサーバ（契約済み）がPHPをネイティブサポート。DjangoはさくらのレンタルサーバではCGIのみで実用的でないため |
| **Docker + カスタムdocker-compose.yml** | Laravel Sailのブートストラップコマンドがdocker-credential-desktopのPATH問題で失敗したため、既存プロジェクトのdocker-compose.ymlスタイルを参考に手動作成 |
| **Docker Desktop for Mac** | コンテナ実行に必要 |

### 認証・メール設定
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 認証ライブラリ | Laravel Breeze（Blade構成） | 登録・ログイン・パスワードリセット・メール確認が標準装備。最小構成で導入できる |
| メールアドレス確認 | 有効（MustVerifyEmail実装） | スパムアカウント対策 |
| 開発環境のメール | MAIL_MAILER=smtp + Mailpit | 実メールアドレスへの誤送信を防ぐため、開発中はMailpitで横取りする |
| ログイン試行制限 | Breeze標準実装をそのまま使用（5回失敗でロックアウト、メール+IP単位） | 追加実装不要 |

### DB設計の判断
| 判断 | 内容 | 理由 |
|---|---|---|
| カテゴリ別属性 | JSONカラム（category_attributes）で管理 | 初期はシンプルに。パフォーマンス問題が出たら別テーブルに移行 |
| transactions.price | 取引時の価格を確定値で保存 | 後から価格変更されても取引履歴が変わらないようにするため |
| ソフトデリート | users・lure_comments・messages に適用 | トラブル対応・法的対応のためデータを物理削除しない |

---

## 2026-11-12

### 動画アップロード機能
| 項目 | 決定内容 |
|---|---|
| 現在の状態 | **無効**（UIのみコメントアウト）|
| 理由 | さくらのレンタルサーバのローカルストレージを圧迫するリスクがあるため |
| 有効化の条件 | S3互換の外部ストレージ（さくらのオブジェクトストレージ等）への移行後 |
| コードの場所 | フォームUI: `resources/views/lures/_form.blade.php`（コメントブロック内）<br>バックエンド: `LureController::storeTempVideo()`・`moveTempVideo()`、ルート `lures.videos.temp`、`lures.video_path` DB列はすべて実装済み |
| 有効化手順 | `_form.blade.php` のコメントブロック（`{{-- ... --}}`）を外すだけで動作する |

### 取引ステータス簡略化
| 変更前 | 変更後 | 理由 |
|---|---|---|
| `paid` → `preparing_shipment` → `shipped` → `delivered` → `completed` | `paid` → `shipped` → `review_pending` → `completed` | 発送準備中・配達完了ステータスはユーザーにとって不要と判断 |

---

### PAY.JP v2 Checkout Session への移行
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 決済方式 | v1（pay.js: 自サイトのフォームでカード入力）→ **v2 Checkout Session（PAY.JPがカード入力画面をホスト）** | カード情報が一切自サイトを通過しない。PCI DSSのスコープが最小化されセキュリティリスクを大幅に軽減 |
| キャンセルURL対応 | `cancelCallback`（`/transactions/{transaction}/cancel`）を実装 | PAY.JPのカード入力ページでキャンセルした際に `pending_payment` が孤立するバグを防ぐため |
| 孤立トランザクション対策 | 購入再試行時に同一商品・同一ユーザーの `pending_payment` を自動キャンセル | セッション期限切れ（410エラー）等で残った未決済トランザクションを自動クリアするため |
| 購入レートリミット | `throttle:5,60`（60分間最大5回）を `transactions.store` に適用 | クレジットマスター攻撃（他人のカードで少額テスト決済を繰り返す手口）への対策 |

### 画像アップロード: AJAXプリアップロード方式の採用
| 項目 | 決定内容 | 理由 |
|---|---|---|
| アップロード方式 | ファイル選択時に即時AJAX送信 → `temp/lures/` に保存 → フォーム確定時に `lures/` へ移動 | HTMLの `<input type="file">` はページリロードでクリアされるため、バリデーションエラー時に画像を再選択させるUXを回避 |
| 復元方法 | `old('temp_image_paths')` でサーバー側の一時パスを引き継ぐ | リダイレクト後もBladeで `existingPaths` として渡し、Alpine.jsがプレビューを復元 |
| パストラバーサル対策 | `temp_image_paths.*` / `temp_video_path` にRegex検証 + `Storage::exists()` チェック | 任意パスを本番ディレクトリへ移動する攻撃を防ぐ |
| サイズチェック | ファイル選択時にJavaScript（Alpine.js `addFiles()`内）で即時5MBチェック | フォーム送信前にUX的に早期フィードバックを提供するため |

### レンジ（range）: 複数選択対応
| 項目 | 決定内容 | 理由 |
|---|---|---|
| DB設計 | 既存の `range` enumカラムはそのままに、新たに `ranges` JSON型カラム（nullable）を追加 | MySQLのenum変更マイグレーションが複雑な上、SQLiteテスト環境では `MODIFY COLUMN` が非サポート。JSON型なら複数値を柔軟に格納できる |
| UI | ラジオボタン（単一選択）→ チェックボックス（複数選択）に変更 | ルアーが複数のレンジで使われるユースケースへの対応 |
| バリデーション | `ranges.*` を StoreLureRequest / UpdateLureRequest で検証 | `buildLureData()` の `safe()->except()` リストからも除外して二重送信を防ぐ |

---

---

## 2026-11-13

### 取引ID: ランダム英数字コード（order_number）の採用
| 項目 | 決定内容 | 理由 |
|---|---|---|
| ID形式 | 数値の主キー（`id`）とは別に `order_number`（10桁英数字）を追加 | 連番IDでは取引量が外部から推測可能。ランダムコードにすることで情報漏洩リスクを低減 |
| 文字セット | A-Z（I・O除く）＋ 2-9（0・1除く）の32文字 | 視認性の低い文字（I/1、O/0）を除外してサポート対応時の読み間違いを防ぐ |
| 重複対策 | do-while ループで事前チェック ＋ DBのUNIQUE制約で二重保護 | 32^10 ≒ 1京通りのため実用上衝突しないが、安全のため両層で保護 |
| URL変更 | `getRouteKeyName()` で `/transactions/{id}` → `/transactions/{order_number}` に変更 | ユーザーに見えるURLにも意味のないIDを使わない |

### 売上残高・販売実績の加算タイミング変更
| 変更前 | 変更後 | 理由 |
|---|---|---|
| `paid`（支払い完了）時に加算 | `completed`（取引完了）時に加算 | 商品が届いて取引が確定するまでは売上が確定していないため。またキャンセル時のデクリメント処理が不要になりシンプルになる |

### ログアウトリンクのGETアクセスエラー対策
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 修正箇所 | `navigation.blade.php` のログアウトリンクの `href="/logout"` → `href="#"` に変更 | `x-dropdown-link` は `<a>` タグとして描画されるため、URLを直接入力・右クリックで開くとGETリクエストが発生しエラーになる。`onclick` による POST 送信だけで動作させる |

### キュー設定: ローカルは sync、本番は database + queue:work
| 環境 | QUEUE_CONNECTION | 理由・注意点 |
|---|---|---|
| ローカル開発 | `sync` | メール送信が即時実行されMailpitで確認しやすい。キューワーカー常駐不要 |
| 本番（さくらのサーバ） | `database` | ジョブをDBに積み、`php artisan queue:work` を常駐させて非同期処理する |
| 本番の必須作業 | — | さくらのサーバのcron設定で `php artisan queue:work --stop-when-empty` を定期実行するか、スーパーバイザーで常駐化する |
| 切り替え箇所 | `.env` の `QUEUE_CONNECTION=` 1行のみ | 本番デプロイ時に忘れないこと。`sync` のまま本番にデプロイするとメールが同期的に送信されレスポンスが遅くなる |

---

### メッセージ画像添付機能: 現時点では UI を非公開
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 現在の状態 | **UI非公開**（バックエンドコードは実装済み） | 現フェーズでは不要と判断。将来的に採用する可能性があるためコードは残す |
| 残存コードの場所 | `app/Http/Controllers/MessageController.php`（画像保存処理）<br>`app/Http/Requests/SendMessageRequest.php`（image バリデーション）<br>`messages.image_path` DBカラム<br>`resources/views/emails/new-message.blade.php`（画像URL表示対応済み） | — |
| 有効化手順 | 取引詳細のメッセージフォームに `<input type="file">` を追加するだけで動作する | — |

---

---

## 2026-11-16

### フェーズ6: メッセージ・通知機能の実装
| 項目 | 決定内容 | 理由 |
|---|---|---|
| メッセージスコープ | 取引ごとのスレッド（購入者↔出品者のみ） | 取引外のユーザーへの送信は MessagePolicy で 403 拒否 |
| 既読管理 | 取引詳細ページを開いた時点で相手からの未読を一括既読に（`is_read` / `read_at`） | ポーリングや WebSocket 不要のシンプルな既読実装 |
| メール通知 | NewMessageMail / LureSoldMail / TransactionStatusChangedMail / FavoriteLureMarkDownMail の 4 種 | 各通知の ON/OFF は `users.notification_settings`（JSON カラム）で管理 |
| キュー方式 | ローカルは `QUEUE_CONNECTION=sync`、本番は `database` + `queue:work` 常駐 | ローカルは即時送信で Mailpit 確認が容易。本番は非同期でレスポンスを遅くしない |
| 画像添付 UI | **非公開**（バックエンドコードは実装済み） | 現フェーズ不要と判断。`<input type="file">` を追加するだけで有効化可能 |

### ログアウト URL 直打ち時の 419 エラー対策
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 問題 | ログアウト後に `/logout` を URL 直打ちすると 419 になる | ログアウトでセッションが破棄された後、CSRF ミドルウェアがトークンを検証できず 419 を返す |
| 修正箇所 | `routes/auth.php` に `Route::get('logout', fn() => redirect('/'))` を追加（auth ミドルウェア外） | GET ルートを用意することでリダイレクトが先に処理され 419 を回避。ログイン状態に関係なくトップへ遷移する |
| 既存対応との違い | 以前の対応（`navigation.blade.php` の `href="#"`）は UI 上の対策。今回は URL 直打ちへの防御 | 両方の対策が揃って初めて完全に防げる |

### カラー「その他」送信時の color_id バリデーションエラー修正
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 問題 | カラーで「その他」を選択すると `color_id = 'other'`（文字列）が送信され、`integer` バリデーションで失敗する | セレクトボックスの `value="other"` がそのまま送信されていた |
| 修正方法 | `StoreLureRequest` / `UpdateLureRequest` に `prepareForValidation()` を追加し、`color_id === 'other'` の場合は `null` に変換してからバリデーションを実行 | DB には `color_name_custom`（自由入力値）が保存されるため `color_id` は null で正しい |

### アクション「その他」に自由入力欄を追加
| 項目 | 決定内容 | 理由 |
|---|---|---|
| DB 変更 | `lures.action_custom VARCHAR(100) NULLABLE` カラムを追加（マイグレーション済み） | カラーの `color_name_custom` と同じパターンで対応 |
| UI | アクションで「その他」を選択した時のみ入力欄を表示（Alpine.js `x-model="actionVal"` / `x-show="actionVal === 'other'"`) | カラーの「その他」実装と同じ仕組みで統一 |

---

---

## 2026-11-24

### 決済方式: Stripe検討 → PAY.JPに回帰
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 検討した変更 | PAY.JP → Stripe への移行 | Stripe の国際的な知名度・ドキュメントの充実 |
| 結論 | **PAY.JPのまま継続** | Stripeは購入者からの集金は自動化できるが、**出品者への売上払い出し（振込）は Stripe Connect（追加機能）なしでは自動化不可**。Connect 導入は出品者全員に Stripe アカウント開設を要求するため初期リリースには不適 |
| 返金の自動化 | PAY.JP v2 Checkout Session + Refund API で**自動化済み**（取引キャンセル時に `PayjpService::refundFlow()` が呼ばれる） | — |
| 出品者への払い出し | 現時点は **手動振込**（WithdrawalRequest の申請を管理者が確認して振込） | ユーザー数が増えたタイミングで GMOあおぞらネット銀行 API による自動化を導入予定 |

### 売上振込の自動化方針: GMOあおぞらネット銀行 API
| 項目 | 決定内容 |
|---|---|
| 採用サービス | GMOあおぞらネット銀行 法人向け振込API（将来実装） |
| 採用理由 | API利用料無償・テスト環境（sunabar）が審査不要で即日利用可能・RESTful API |
| テスト環境 | **sunabar**（`https://api.sunabar.gmo-aozora.com/`）。GMOあおぞら口座保有者なら審査不要で利用可 |
| 本番利用の前提 | 法人口座開設 + API接続申込 + 審査（目安: 2〜3ヶ月） |
| 認証方式 | OAuth 2.0（client_id + client_secret → アクセストークン取得）。APIヘッダー: `x-access-token: {token}` |
| 振込エンドポイント | `POST /corporation/v1/transfer/request` |
| レスポンス仕様 | 即時は `resultCode: 2`（承認待ち）が返る。`振込依頼結果照会` APIで非同期確認が必要 |

### bank_accounts テーブルの設計変更（将来実装時に対応）
| 項目 | 決定内容 | 理由 |
|---|---|---|
| 追加カラム | `bank_code VARCHAR(4)`（金融機関コード）・`branch_code VARCHAR(3)`（支店コード） | GMOあおぞら振込APIは銀行名ではなくコードを必須パラメーターとするため |
| 現状 | `bank_name`（銀行名テキスト）・`branch_name`（支店名テキスト）のみ保存 | ユーザー向け表示には名前が必要なため、コードと名前を両方保持する形に移行する |
| 移行タイミング | GMOあおぞら API 実装時にマイグレーション追加 | 現時点では手動振込のため不要 |

---

### 法的対応（リリース前に必要）
| 対応事項 | 根拠 |
|---|---|
| 電気通信事業の届出（総務省） | メッセージ・コメント機能が「他人の通信の媒介」に該当する可能性 |
| 特定商取引法に基づく表記 | EC事業者として義務 |
| 利用規約・プライバシーポリシー | サービス運営の基本 |
| 資金決済法の確認 | PAY.JP利用で回避可能だが弁護士確認推奨 |
| 古物営業法の確認 | C2C仲介のため原則不要だが弁護士確認推奨 |
