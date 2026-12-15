# CRM のデータベース設計

- 関連要件：`docs/requirements/crm.md`
- 関連 ADR：`docs/decisions/0001-crm-architecture.md`（認証・在庫のロック・楽観ロック・アーカイブ・ID の方針）

## 共通の決まり

- 文字コードは utf8mb4、照合順序は utf8mb4_unicode_ci、タイムゾーンは Asia/Tokyo。
- URL に出るエンティティの `id` は ULID（char(26)）、内部で参照するものは bigint unsigned AUTO_INCREMENT。
- 固定値（ロール・状態・種類など）は tinyint unsigned に保存し、PHP の backed enum で扱う（値の一覧は各表の下に書く）。
- 金額は円の整数（bigint unsigned。負にならない）。範囲は ADR の「金額と数量の範囲」（単価 0〜99,999,999、数量 1〜9,999、明細50行、見込み金額 0〜999,999,999）。計算は整数だけで行う。数量は int unsigned。
- `lock_version` は楽観ロック用（int unsigned、初期値0）。対象の表は ADR の「同時編集対策」のとおり（users・departments・company_settings・companies・contacts・activities・deals・products・quotes・invoices・tasks・inquiries）。行を変えるたびに1増やす（商品の在庫数の増減だけは増やさない）。
- `archived_at` が NULL でなければアーカイブ済み。SoftDeletes（`deleted_at`）は使わない。
- 外部キーは、特に書いていないものはすべて RESTRICT（参照があれば親を消せない）。CASCADE は明細・対応履歴・部屋の参加者など、親と一緒に消えるものだけに使う。

## ER 図

```mermaid
erDiagram
  departments ||--o{ users : "所属"
  users ||--o{ companies : "担当営業"
  companies ||--o{ contacts : "所属"
  companies ||--o{ activities : ""
  companies ||--o{ deals : ""
  deals ||--o{ quotes : ""
  quotes ||--o{ quote_items : ""
  products ||--o{ quote_items : ""
  quotes ||--o| orders : "受注"
  orders ||--o{ order_items : ""
  products ||--o{ order_items : ""
  orders ||--o| invoices : "請求"
  products ||--o{ stock_movements : ""
  orders ||--o{ stock_movements : ""
  companies ||--o{ tasks : ""
  deals ||--o{ tasks : ""
  companies ||--o{ inquiries : ""
  inquiries ||--o{ inquiry_notes : ""
  chat_rooms ||--o{ chat_room_members : ""
  chat_rooms ||--o{ chat_messages : ""
  users ||--o{ app_notifications : ""
  users ||--o{ audit_logs : ""
```

## テーブル一覧と作成順

| 順 | テーブル | 概要 |
| --- | --- | --- |
| 1 | departments | 部署 |
| 2 | users | ユーザー（社員） |
| 3 | sessions・cache・jobs など | Laravel 標準（セッション・ログイン制限・キュー）。`sessions.user_id` は `char(26)` の NULL 可（`users.id` と同じ型。標準の `foreignId` から変える） |
| 4 | company_settings | 自社情報（1行だけ） |
| 5 | document_sequences | 見積・受注・請求の番号の採番 |
| 6 | companies | 企業（取引先） |
| 7 | contacts | 企業の担当者 |
| 8 | deals | 商談 |
| 9 | activities | 活動メモ |
| 10 | products | 商品（在庫数を含む） |
| 11 | quotes・quote_items | 見積と明細 |
| 12 | orders・order_items | 受注と明細 |
| 13 | stock_movements | 在庫の増減履歴 |
| 14 | invoices | 請求 |
| 15 | tasks | タスク |
| 16 | inquiries・inquiry_notes | 問い合わせと対応履歴 |
| 17 | chat_rooms・chat_room_members・chat_messages | 社内チャット |
| 18 | app_notifications | アプリ内通知 |
| 19 | audit_logs | 操作履歴 |

## テーブル定義

### departments

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| name | varchar(50) | NO | 部署名。一意 |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

### users

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| name | varchar(50) | NO | 氏名 |
| email | varchar(255) | NO | 一意 |
| password | varchar(255) | NO | ハッシュ |
| role | tinyint unsigned | NO | `UserRole`：1 管理者／2 営業／3 閲覧のみ |
| department_id | char(26) | YES | FK departments（RESTRICT：所属ユーザーがいる部署は消せない） |
| is_active | boolean | NO | 既定 true。false ならログインできない |
| remember_token | varchar(100) | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

### company_settings

1行だけ（`id` = 1）。帳票に載せる自社情報。

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | tinyint unsigned | NO | 常に1 |
| name | varchar(100) | NO | 会社名 |
| postal_code | varchar(8) | YES | |
| address | varchar(255) | YES | |
| phone | varchar(20) | YES | |
| invoice_registration_number | varchar(14) | YES | `T` + 13桁 |
| bank_account | varchar(500) | YES | 振込先（自由記述） |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

### document_sequences

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| type | tinyint unsigned | NO | `DocumentType`：1 見積／2 受注／3 請求 |
| year | smallint unsigned | NO | 発行年 |
| last_number | int unsigned | NO | 最後に振った連番 |

- 主キー：(type, year)。採番は `INSERT INTO document_sequences (type, year, last_number) VALUES (?, ?, LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)` の後に `SELECT LAST_INSERT_ID()` で値を読む。行の作成と加算を原子的に行い（年の最初の同時発行でも重複しない）、VALUES 側にも `LAST_INSERT_ID(1)` を使うことで、行を新しく作った場合も同じ接続の直前の別表の AUTO_INCREMENT に影響されず 1 が返る。帳票の作成と同じトランザクションで実行する。
- 番号は連番を4桁以上でゼロ埋めする（10,000件目以降は5桁）。

### companies

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| name | varchar(100) | NO | 会社名 |
| industry | varchar(50) | YES | 業種（自由記述） |
| postal_code | varchar(8) | YES | |
| address | varchar(255) | YES | |
| phone | varchar(20) | YES | |
| website | varchar(255) | YES | URL |
| status | tinyint unsigned | NO | `CompanyStatus`：1 見込み／2 取引中／3 休眠 |
| owner_id | char(26) | NO | 担当営業。FK users |
| memo | text | YES | |
| archived_at | datetime | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- インデックス：name、owner_id、status、archived_at。

### contacts

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| company_id | char(26) | NO | FK companies |
| name | varchar(50) | NO | 氏名 |
| department | varchar(50) | YES | 部署 |
| title | varchar(50) | YES | 役職 |
| email | varchar(255) | YES | |
| phone | varchar(20) | YES | |
| memo | text | YES | |
| archived_at | datetime | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- 担当者の編集権限は、所属する企業の担当営業で判定する。
- インデックス：company_id、name。

### deals

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| company_id | char(26) | NO | FK companies |
| contact_id | char(26) | YES | FK contacts。商談の企業に所属する担当者だけ |
| owner_id | char(26) | NO | 担当営業。FK users |
| name | varchar(100) | NO | 商談名 |
| amount | bigint unsigned | NO | 見込み金額（0〜999,999,999） |
| expected_close_date | date | YES | 受注予定日 |
| stage | tinyint unsigned | NO | `DealStage`：1 初回接触／2 ヒアリング／3 提案／4 見積提出／5 交渉／6 受注／7 失注 |
| lost_reason | tinyint unsigned | YES | `LostReason`：1 価格／2 競合／3 時期／4 その他。失注のとき必須 |
| lost_note | varchar(500) | YES | 失注の補足 |
| closed_on | date | YES | 受注日または失注日 |
| archived_at | datetime | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- インデックス：(stage, closed_on)、owner_id、company_id。
- 見積がある商談は company_id を変えられない。

### activities

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| company_id | char(26) | NO | FK companies |
| contact_id | char(26) | YES | FK contacts。同じ企業の担当者だけ |
| deal_id | char(26) | YES | FK deals。同じ企業の商談だけ |
| user_id | char(26) | NO | 記録した人。FK users |
| type | tinyint unsigned | NO | `ActivityType`：1 電話／2 訪問／3 メール／4 オンライン会議／5 その他 |
| occurred_at | datetime | NO | 日時 |
| content | text | NO | 2,000文字まで |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- インデックス：(company_id, occurred_at)。
- 活動メモは企業・担当者・商談の削除を止める参照として数える（記録を失わないため）。

### products

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| code | varchar(50) | NO | 商品コード。一意 |
| name | varchar(100) | NO | |
| unit_price | bigint unsigned | NO | 単価（税抜）。0〜99,999,999 |
| stock_quantity | int unsigned | NO | 現在の在庫数（0〜999,999）。既定0。商品行をロックしたうえで、`stock_movements` と同じトランザクションでだけ更新する |
| reorder_point | int unsigned | NO | 発注点（0〜999,999）。既定0 |
| memo | text | YES | |
| archived_at | datetime | YES | |
| lock_version | int unsigned | NO | 商品情報の編集用。在庫数の増減では変えない |
| created_at・updated_at | datetime | NO | |

- 発注点を下回る：`stock_quantity < reorder_point`。
- 商品の編集（`lock_version` の比較）は、`stock_quantity` を更新しない。在庫数は入庫・棚卸し・受注・キャンセルでだけ変わる。

### quotes

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| number | varchar(20) | NO | `Q-2026-0001`、版は `Q-2026-0001-2`。一意 |
| base_number | varchar(20) | NO | 版を除いた番号（`Q-2026-0001`） |
| version | tinyint unsigned | NO | 版。1から |
| deal_id | char(26) | NO | FK deals |
| company_id | char(26) | NO | FK companies（商談と同じ企業） |
| owner_id | char(26) | NO | 担当営業。FK users（作成時の商談の担当営業） |
| status | tinyint unsigned | NO | `QuoteStatus`：1 下書き／2 提出済み／3 受注／4 失注／5 旧版 |
| subject | varchar(100) | NO | 件名 |
| issue_date | date | NO | 発行日 |
| valid_until | date | NO | 有効期限 |
| notes | text | YES | 備考 |
| subtotal | bigint unsigned | NO | 税抜合計 |
| tax_rate | tinyint unsigned | NO | 10 |
| tax_amount | bigint unsigned | NO | floor(subtotal × tax_rate / 100) |
| total | bigint unsigned | NO | subtotal + tax_amount |
| customer_name | varchar(100) | NO | 相手先の会社名（スナップショット） |
| customer_postal_code | varchar(8) | YES | 相手先の郵便番号（スナップショット） |
| customer_address | varchar(255) | YES | 相手先の住所（スナップショット） |
| issuer_snapshot | json | NO | 自社情報のスナップショット：`{"name", "postal_code", "address", "phone", "invoice_registration_number", "bank_account"}`（name 以外は null 可） |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- 一意：number、(base_number, version)。
- customer_*・issuer_snapshot は、見積の作成時（改版では新しい版の作成時）に写す。下書きの更新では写し直さない。
- 明細の品名・商品コード・単価の初期値は、行を追加した時または商品を選び直した時に商品マスタから写す。保存する単価は入力値。商品が同じ既存の行は、保存済みの写しを保つ。
- 改版では、明細・件名・備考・発行日・有効期限を元の版から複製し、customer_*・issuer_snapshot は新しく写す。

### quote_items

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| quote_id | char(26) | NO | FK quotes（CASCADE） |
| sort_order | smallint unsigned | NO | 表示順（1から） |
| product_id | char(26) | YES | FK products（RESTRICT）。自由入力の行は NULL |
| name | varchar(100) | NO | 品名（商品の行は商品名のスナップショット） |
| product_code | varchar(50) | YES | 商品コードのスナップショット |
| quantity | int unsigned | NO | 1〜9,999 |
| unit_price | bigint unsigned | NO | 単価（税抜）。0〜99,999,999 |
| amount | bigint unsigned | NO | quantity × unit_price |

### orders

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| number | varchar(20) | NO | `O-2026-0001`。一意 |
| quote_id | char(26) | NO | FK quotes。**一意**（1見積から受注は1件） |
| deal_id | char(26) | NO | FK deals |
| company_id | char(26) | NO | FK companies |
| owner_id | char(26) | NO | 担当営業。FK users（見積の担当営業を引き継ぐ） |
| status | tinyint unsigned | NO | `OrderStatus`：1 受注済み／2 請求済み／3 キャンセル |
| ordered_on | date | NO | 受注日（確定した日） |
| cancelled_at | datetime | YES | |
| subtotal | bigint unsigned | NO | 見積から写す |
| tax_rate | tinyint unsigned | NO | 見積から写す |
| tax_amount | bigint unsigned | NO | 見積から写す |
| total | bigint unsigned | NO | 見積から写す |
| customer_name | varchar(100) | NO | 受注の作成時に企業から写す |
| customer_postal_code | varchar(8) | YES | 同上 |
| customer_address | varchar(255) | YES | 同上 |
| issuer_snapshot | json | NO | 受注の作成時に自社情報から写す（形式は quotes と同じ） |
| created_at・updated_at | datetime | NO | |

- 受注は画面で編集しないため `lock_version` を持たない。キャンセル・請求の作成は受注行のロックで直列化する。
- インデックス：(status, ordered_on)、owner_id、company_id。
- 売上の集計は `status <> 3` かつ `ordered_on` の範囲で、`subtotal` を合計する。

### order_items

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| order_id | char(26) | NO | FK orders（受注は削除しない） |
| sort_order | smallint unsigned | NO | 見積の明細から写す |
| product_id | char(26) | YES | FK products（RESTRICT）。自由入力の行は NULL |
| name | varchar(100) | NO | 見積の明細から写す |
| product_code | varchar(50) | YES | 見積の明細から写す |
| quantity | int unsigned | NO | 見積の明細から写す |
| unit_price | bigint unsigned | NO | 見積の明細から写す |
| amount | bigint unsigned | NO | 見積の明細から写す |

受注の確定時に見積の明細を写し、以後は変えない。

### stock_movements

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| product_id | char(26) | NO | FK products |
| type | tinyint unsigned | NO | `StockMovementType`：1 入庫／2 棚卸し／3 受注／4 受注キャンセル |
| quantity_change | int | NO | 増減（−999,999〜999,999。受注は負、入庫・キャンセルは正、棚卸しは正または負） |
| quantity_after | int unsigned | NO | 増減後の在庫数（0〜999,999） |
| order_id | char(26) | YES | FK orders（受注・キャンセルのとき） |
| user_id | char(26) | NO | 操作した人。FK users |
| note | varchar(255) | YES | 理由（棚卸しなど） |
| created_at | datetime | NO | 更新・削除しない |

- インデックス：(product_id, created_at)。

### invoices

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| number | varchar(20) | NO | `I-2026-0001`。一意 |
| order_id | char(26) | NO | FK orders。**一意**（1受注に請求は1件） |
| company_id | char(26) | NO | FK companies |
| owner_id | char(26) | NO | 担当営業。FK users（受注から引き継ぐ） |
| issue_date | date | NO | 請求日 |
| due_date | date | NO | 支払期限（初期値は請求日の翌月末） |
| paid_on | date | YES | 入金日。NULL なら未入金 |
| subtotal | bigint unsigned | NO | 受注から写す |
| tax_rate | tinyint unsigned | NO | 受注から写す |
| tax_amount | bigint unsigned | NO | 受注から写す |
| total | bigint unsigned | NO | 受注から写す |
| customer_name | varchar(100) | NO | 請求の作成時に企業から写す |
| customer_postal_code | varchar(8) | YES | 同上 |
| customer_address | varchar(255) | YES | 同上 |
| issuer_snapshot | json | NO | 請求の作成時に自社情報から写す（形式は quotes と同じ） |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- 明細は受注の `order_items` を使う（受注確定後は変わらないため）。
- 状態は保存せず、`paid_on` と `due_date` から求める：入金済み／未入金／期限超過（今日 > due_date かつ未入金）。
- インデックス：(paid_on, due_date)、owner_id、company_id。

### tasks

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| title | varchar(100) | NO | |
| description | text | YES | |
| assignee_id | char(26) | NO | 担当者。FK users |
| created_by | char(26) | NO | FK users |
| company_id | char(26) | YES | FK companies。deal_id もある場合は商談の企業と同じ |
| deal_id | char(26) | YES | FK deals |
| is_all_day | boolean | NO | true なら日付のみ |
| start_at | datetime | YES | 日時のタスクの開始 |
| end_at | datetime | YES | 日時のタスクの終了（start_at より後） |
| due_date | date | NO | 期限。日付のみはその日、日時は end_at の日付（保存時に求める） |
| completed_at | datetime | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

- インデックス：(assignee_id, completed_at, due_date)、due_date。
- タスクは企業・商談の削除を止める参照として数える。

### inquiries・inquiry_notes

inquiries：

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| company_id | char(26) | NO | FK companies |
| contact_id | char(26) | YES | FK contacts。同じ企業の担当者だけ |
| subject | varchar(100) | NO | |
| body | text | NO | |
| priority | tinyint unsigned | NO | `InquiryPriority`：1 高／2 中／3 低 |
| status | tinyint unsigned | NO | `InquiryStatus`：1 未対応／2 対応中／3 完了 |
| assignee_id | char(26) | NO | 担当者。FK users。必須（作成時の初期値は作成者） |
| created_by | char(26) | NO | FK users |
| completed_at | datetime | YES | |
| lock_version | int unsigned | NO | |
| created_at・updated_at | datetime | NO | |

inquiry_notes：id（bigint）、inquiry_id（FK、CASCADE）、user_id、body（text）、created_at・updated_at。

- 問い合わせがある企業は削除できない（参照として数える）。

### chat_rooms・chat_room_members・chat_messages

chat_rooms：

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | char(26) | NO | ULID |
| type | tinyint unsigned | NO | `ChatRoomType`：1 全体／2 ダイレクト |
| dm_key | varchar(53) | YES | ダイレクトの2人の user_id を昇順に `:` でつないだもの。一意（同じ2人の部屋を2つ作らない） |
| created_at・updated_at | datetime | NO | |

- 全体チャンネルは1件だけ（マイグレーションまたは Seeder で作る）。全体は全ユーザーが参加者として扱われる。

chat_room_members：

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| chat_room_id | char(26) | NO | FK chat_rooms（CASCADE） |
| user_id | char(26) | NO | FK users |
| last_read_message_id | bigint unsigned | YES | 最後に読んだメッセージ。書き込み処理で「同じ部屋のメッセージであること」と「今の値より大きいこと」を確かめてから更新する |
| created_at・updated_at | datetime | NO | |

- 一意：(chat_room_id, user_id)。ダイレクトの2人は部屋の作成時に追加する。全体チャンネルの行は、最初に既読にしたときに作る。

chat_messages：

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | 取得の基準（`after_id`・`before_id`）に使う |
| chat_room_id | char(26) | NO | FK chat_rooms |
| user_id | char(26) | NO | 送信者。FK users |
| body | varchar(1000) | NO | 削除時は空文字にする |
| deleted_at | datetime | YES | 本人が削除した日時。表示は「このメッセージは削除されました」 |
| created_at・updated_at | datetime | NO | |

- インデックス：(chat_room_id, id)、(chat_room_id, deleted_at)（削除の差分取得用）。
- 送信は chat_rooms の行をロックしてから INSERT する（同じ部屋の ID の順とコミットの順を一致させるため）。

### app_notifications

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| user_id | char(26) | NO | 通知先。FK users（CASCADE なし。ユーザーは削除せず無効化する） |
| type | tinyint unsigned | NO | `NotificationType`：1 タスクの期限（当日）／2 タスクの期限切れ／3 問い合わせの担当割り当て／4 在庫不足／5 入金期限の超過 |
| subject_type | varchar(20) | NO | `task`・`inquiry`・`product`・`invoice` |
| subject_id | char(26) | NO | 対象の ID |
| message | varchar(255) | NO | 表示する文 |
| notify_date | date | NO | 作った日（重複防止用） |
| read_at | datetime | YES | |
| created_at | datetime | NO | |

- 一意：(user_id, type, subject_type, subject_id, notify_date)。一意キーの名前は `app_notifications_unique_daily`。作成は通常の `INSERT` で行い、このキーの違反（errno 1062）だけを捕まえて、既にあれば何もしない（業務の処理を失敗させない）。ほかのエラーは例外のまま投げる。
- インデックス：(user_id, read_at)、created_at（90日を過ぎたものの削除用）。

### audit_logs

| カラム | 型 | NULL | 説明 |
| --- | --- | --- | --- |
| id | bigint unsigned | NO | |
| user_id | char(26) | YES | 操作した人（Seeder・スケジューラは NULL） |
| action | tinyint unsigned | NO | `AuditAction`：1 作成／2 更新／3 削除／4 状態変更 |
| auditable_type | varchar(50) | NO | 対象の種類（`company` など） |
| auditable_id | varchar(26) | NO | 対象の ID |
| before | json | YES | 変更前の値（変わった項目だけ。作成は NULL） |
| after | json | YES | 変更後の値（変わった項目だけ。削除は NULL） |
| created_at | datetime | NO | 更新・削除しない |

- インデックス：(auditable_type, auditable_id)、created_at、user_id。
- 記録の対象は ADR の「操作履歴」のとおり。`password`・`remember_token`・`lock_version`・`updated_at` は記録しない。チャット・通知・在庫の増減は記録しない。
- 業務データの更新と同じトランザクションで、Action から明示的に記録する。

## 削除できるかの判定（参照として数えるもの）

| 対象 | 参照があれば削除できない（アーカイブにする） |
| --- | --- |
| 企業 | 担当者・商談・活動メモ・見積・受注・請求・タスク・問い合わせ |
| 担当者 | 商談・活動メモ・問い合わせ |
| 商談 | 活動メモ・見積・受注・タスク |
| 商品 | 見積明細・受注明細・在庫の増減履歴 |
| 部署 | 所属ユーザー |

ユーザーは削除せず、無効化（`is_active = false`）する。
