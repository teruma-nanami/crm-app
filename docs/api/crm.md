# CRM の API 仕様

- 関連要件：`docs/requirements/crm.md`
- 関連設計：`docs/decisions/0001-crm-architecture.md`（以下 ADR）、`docs/database/crm.md`（以下 DB 設計）

## 共通

### 認証・形式

- ベース URL：`/api`。認証は Sanctum の SPA 認証（Cookie。ADR 1）。`/api/login` と `/sanctum/csrf-cookie` 以外は認証が必要（未認証は 401 `{"message": "ログインしてください"}`）。無効化されたユーザーは次のリクエストで 401。更新系のリクエストで CSRF トークン（`X-XSRF-TOKEN`）がない・一致しない場合は 419。
- レスポンスは Laravel Resource の `data` で包む。一覧は `data`・`meta`（current_page・last_page・per_page・total）・`links`。
- 日付は `YYYY-MM-DD`、日時は ISO 8601（`+09:00`）。金額・数量は JSON の整数（範囲は ADR 8。上限内なら JavaScript で正確に扱える）。
- 成功：取得・更新・状態変更は 200、作成は 201、削除は 204。

### 一覧

- 共通クエリ：`page`（既定1）、`q`（キーワード）、`sort`（各一覧で許可した列名。`-` を付けると降順。許可していない値は既定の並び）、`include_archived`（`1` でアーカイブを含む。企業・担当者・商談・商品）。1ページ20件。
- 各一覧の行には、画面のリンクに使う関連の `id` と名前（例：`company: {id, name}`、`owner: {id, name}`）を含める。

### 権限・状態・競合

- 権限は ADR 3。操作ボタンを出す Resource（詳細・ボードのカード）は `can`（操作名 → 真偽値）を返す。各エンドポイントの「権限」列の操作名が `can` のキーになる。
- 権限がなければ 403 `{"message": "この操作を行う権限がありません"}`。存在しない ID は 404。
- 状態が合わない・参照がある・在庫が足りないなどの業務エラーは 422 `{"message": "...", "errors": {"<項目>": ["..."]}}`。項目に結び付かないものは `errors` を省く。
- `lock_version`：ADR 5 の対象のリソースは、詳細・編集用・カードの Resource で必ず返す。「版」列が ✓ の操作は本文に `lock_version` が必須で、一致しなければ 409 `{"message": "ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください"}`。成功したら新しい `lock_version` を含む Resource を返す。
- 関連の検証（ADR 14）：企業と担当者・商談を一緒に指定する場合、同じ企業に属していなければ 422（`errors.contact_id` など）。アーカイブ済みの企業・担当者・商談・商品を新しく関連づけると 422「アーカイブされた<対象>は選べません」。

### 権限の書き方（表の「権限」列）

- 「担当」：管理者、または ADR 3 の表の担当が自分の営業。
- 「管理者」：管理者だけ。「営業以上」：管理者と営業。「全員」：閲覧のみを含む全ロール。

## 認証・自分

| メソッド | パス | 概要 | 権限 |
| --- | --- | --- | --- |
| POST | /api/login | 本文：email・password。失敗は 422 `errors.email`「メールアドレスまたはパスワードが正しくありません」。ロック中は 429「ログインの試行回数が多すぎます。1分後にもう一度お試しください」（ADR 2）。成功は 200 と自分の情報 | 不要 |
| POST | /api/logout | 204 | 全員 |
| GET | /api/me | id・name・email・role・department{id,name} | 全員 |
| PUT | /api/me/password | current_password（必須、一致しなければ 422）・password（8〜72文字）・password_confirmation | 全員 |
| GET | /api/me/badges | `unread_chat`（参加する部屋の未読の合計）・`unread_notifications`・`tasks_due`（自分が担当で、期限が今日以前の未完了タスクの数） | 全員 |

## ユーザー・部署

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/users | 一覧（q：氏名・メール、department_id・role・is_active）。担当者の選択肢にも使う | 全員 | |
| POST | /api/users | name（必須・50文字）・email（必須・一意）・password（8〜72文字）・role・department_id（任意） | 管理者 | |
| GET | /api/users/{user} | 詳細 | 管理者 | |
| PUT | /api/users/{user} | name・email・role・department_id・is_active、password は任意。有効な管理者が0人になる変更は 422「管理者が1人もいなくなるため変更できません」（ADR 4 のロック） | 管理者 | ✓ |
| GET | /api/departments | 一覧（所属人数を含む） | 全員 | |
| POST | /api/departments | name（必須・50文字・一意） | 管理者 | |
| PUT | /api/departments/{department} | name | 管理者 | ✓ |
| DELETE | /api/departments/{department} | 所属ユーザーがいれば 422 | 管理者 | |

## 自社情報

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/company-settings | 取得 | 全員 | |
| PUT | /api/company-settings | name（必須・100文字）・postal_code（任意、`123-4567`）・address（255文字）・phone（20文字）・invoice_registration_number（任意、`T` + 13桁）・bank_account（500文字） | 管理者 | ✓ |

## 企業・担当者・活動メモ

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/companies | 一覧（q：会社名・電話、status・industry・owner_id・department_id（担当営業の部署））。既定はアーカイブを除き更新日の新しい順。sort：name・status・updated_at | 全員 | |
| GET | /api/companies/duplicates?name=&exclude_id= | 同名の企業があるか `{"data": {"exists": bool}}`。編集時は exclude_id に自分の ID | 営業以上 | |
| POST | /api/companies | name（必須・100文字）・industry（50）・postal_code・address（255）・phone（20）・website（URL・255）・status（必須）・owner_id（省略時は自分）・memo。同名があっても 201 で保存し、`meta.duplicate_name: true` | 営業以上 | |
| GET | /api/companies/{company} | 詳細。`counts`（各タブの件数）、`can`（update・delete・archive・unarchive・changeOwner） | 全員 | |
| PUT | /api/companies/{company} | 作成と同じ項目。owner_id を変えられるのは現在の担当営業と管理者（`changeOwner`） | 担当（update） | ✓ |
| POST | /api/companies/{company}/archive・unarchive | アーカイブ・解除 | 担当 | |
| DELETE | /api/companies/{company} | 参照（DB 設計「削除できるかの判定」）があれば 422「関連するデータがあるため削除できません。アーカイブしてください」 | 担当 | |
| GET | /api/companies/{company}/contacts・deals・quotes・orders・invoices・tasks・inquiries・activities | 各タブ（一覧と同じ形式。activities は occurred_at の新しい順） | 全員 | |
| GET | /api/contacts | 一覧（q・company_id） | 全員 | |
| POST | /api/contacts | company_id（必須。アーカイブ済みは 422）・name（必須・50）・department・title（50）・email・phone・memo | 営業以上 | |
| GET | /api/contacts/{contact} | 詳細（所属企業・関連する商談・活動メモ）、`can` | 全員 | |
| PUT | /api/contacts/{contact} | company_id 以外の項目（所属企業は変えられない） | 担当（所属企業の担当営業） | ✓ |
| POST | /api/contacts/{contact}/archive・unarchive | | 担当 | |
| DELETE | /api/contacts/{contact} | 参照があれば 422 | 担当 | |
| POST | /api/activities | company_id（必須）・contact_id・deal_id（同じ企業のもの）・type・occurred_at（必須）・content（必須・2,000文字） | 営業以上 | |
| PUT | /api/activities/{activity} | 作成と同じ項目（company_id は変えられない） | 記録した本人・管理者 | ✓ |
| DELETE | /api/activities/{activity} | | 記録した本人・管理者 | |

## 商談

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/deals | 表の一覧（q・stage・owner_id・company_id・department_id）。sort：name・amount・expected_close_date・updated_at | 全員 | |
| GET | /api/deals/board | ボード（下記） | 全員 | |
| POST | /api/deals | company_id（必須）・contact_id・owner_id（省略時は自分）・name（必須・100）・amount（0〜999,999,999）・expected_close_date・stage（1〜5、必須） | 営業以上 | |
| GET | /api/deals/{deal} | 詳細（見積の一覧・活動メモ・タスク）、`can`（update・changeStage・lose・reopen・createQuote・archive・delete） | 全員 | |
| PUT | /api/deals/{deal} | 作成と同じ項目。stage は 1〜5。受注・失注の商談は 422。見積がある商談の company_id 変更は 422 | 担当 | ✓ |
| PATCH | /api/deals/{deal}/stage | stage（1〜5）。受注・失注の商談は 422 | 担当（changeStage） | ✓ |
| POST | /api/deals/{deal}/lose | lost_reason（必須）・lost_note（500文字）。受注・失注の商談は 422。商談を失注（closed_on は今日）にし、同じ商談の「提出済み」の見積を失注にする（ADR 4 のロック順） | 担当（lose） | |
| POST | /api/deals/{deal}/reopen | stage（1〜5）。失注の商談だけ（それ以外は 422）。lost_reason・lost_note・closed_on を消す。見積の状態は戻さない | 管理者（reopen） | |
| POST | /api/deals/{deal}/archive・unarchive | | 担当 | |
| DELETE | /api/deals/{deal} | 参照（活動メモ・見積・受注・タスク）があれば 422 | 担当 | |

### GET /api/deals/board

- クエリ：q・owner_id・company_id・department_id（表の一覧と同じ絞り込み）。
- 応答：ステージ1〜7の7列を、0件の列も含めて必ず返す。各列は `stage`・`count`（絞り込み後の列全体の件数）・`total_amount`（列全体の見込み金額の合計）・`cards`（最大50件、更新日の新しい順）・`has_more`。
- 受注・失注の列は、`closed_on` が「今日（日本時間）から89日前」以降のものだけを、件数・合計・カードの対象にする（今日を含めて90日）。
- カード：id・name・company{id,name}・owner{id,name}・amount・expected_close_date・stage・lock_version・`can.changeStage`。

## 商品・在庫

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/products | 一覧（q：商品コード・商品名、`low_stock=1`）。各行に `is_low_stock`（stock_quantity < reorder_point）。sort：code・name・stock_quantity | 全員 | |
| POST | /api/products | code（必須・50・一意）・name（必須・100）・unit_price（0〜99,999,999）・reorder_point（0〜999,999）・memo。在庫数は0 | 管理者 | |
| GET | /api/products/{product} | 詳細、`can`（update・archive・delete・stockIn・stocktake） | 全員 | |
| PUT | /api/products/{product} | 作成と同じ項目（在庫数は変えない） | 管理者 | ✓ |
| POST | /api/products/{product}/archive・unarchive | | 管理者 | |
| DELETE | /api/products/{product} | 参照（見積明細・受注明細・在庫の増減履歴）があれば 422 | 管理者 | |
| GET | /api/products/{product}/stock-movements | 在庫の増減履歴（新しい順、20件ずつ） | 全員 | |
| POST | /api/products/{product}/stock-in | quantity（1〜999,999）・note（255）。増やした後の在庫が 999,999 を超えれば 422 | 営業以上（stockIn） | |
| POST | /api/products/{product}/stocktake | quantity（0〜999,999：新しい在庫数）・note（255）。ロック後の在庫と同じなら履歴を残さず 200 | 営業以上（stocktake） | |

入庫・棚卸しは商品行をロックして行う（ADR 4）。棚卸しで在庫が発注点以上から発注点未満になったら、在庫不足の通知を作る（ADR 11）。

## 見積

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/quotes | 一覧（q：番号・件名・会社名、status・owner_id・company_id、`include_superseded=1` で旧版も）。sort：number・issue_date・total | 全員 | |
| POST | /api/quotes | deal_id（必須）・subject（必須・100）・issue_date（必須）・valid_until（省略時は issue_date + 30日、issue_date 以降）・notes（2,000）・items。商談が受注・失注・アーカイブ、または商談の企業・担当者がアーカイブ済みなら 422。owner_id・company_id は商談から決める | 商談の担当（createQuote） | |
| GET | /api/quotes/{quote} | 詳細（明細・同じ base_number の版の一覧・商談・企業・受注へのリンク）、`can`（update・delete・submit・revise・order・pdf）、`is_expired`（今日 > valid_until） | 全員 | |
| PUT | /api/quotes/{quote} | 作成と同じ項目（deal_id 以外）。下書き以外は 422 | 担当 | ✓ |
| DELETE | /api/quotes/{quote} | 下書きだけ（それ以外は 422） | 担当 | |
| POST | /api/quotes/{quote}/submit | 下書き → 提出済み。商談が受注・失注なら 422。商談のステージが 1〜3 なら 4（見積提出）にする | 担当（submit） | ✓ |
| POST | /api/quotes/{quote}/revise | 提出済みを複製して新しい版（下書き、version+1、番号 `<base_number>-<version>`）を作り、元を旧版にする。商談が受注・失注なら 422。新しい版の詳細を 201 で返す | 担当（revise） | |
| POST | /api/quotes/{quote}/order | 受注にする（下記） | 担当（order） | |
| GET | /api/quotes/{quote}/pdf | PDF（`application/pdf`、ファイル名は `<番号>.pdf`）。下書きは「下書き」の透かし | 全員 | |

items（1〜50行、配列の順が表示順）：

| 項目 | ルール |
| --- | --- |
| id | 既存の行を保つ場合に指定（任意）。同じ見積の明細だけ |
| product_id | 任意。新しく追加する行・商品を変えた行で、アーカイブ済みを指定すると 422 |
| name | 自由入力の行は必須（100文字）。商品の行は無視し、商品名を写す（既存の行で商品が同じなら保存済みの写しを保つ） |
| quantity | 必須、1〜9,999 |
| unit_price | 必須、0〜99,999,999（商品の行も入力値を保存する。画面は商品を選んだ時に商品の単価を初期値として入れる） |

金額（amount・subtotal・tax_amount・total）はサーバーが ADR 8 の式で計算し、クライアントが送った値は使わない。

### POST /api/quotes/{quote}/order（受注にする）

1. トランザクションの中で、商談 → 同じ商談の全見積 → 明細の商品（ID の昇順）の順にロックする（ADR 4）。
2. 商談が受注・失注なら 422「この商談は終了しています」。見積が提出済みでなければ 422「この見積は受注にできません」（既に受注済みなら「この見積は既に受注済みです」）。
3. 商品ごとに数量を合計して在庫と比べる。足りない商品があれば 422「在庫が不足しています」と `errors.items`（`["商品A（在庫 2／必要 3）", ...]`、足りない商品すべて）。何も変えない。
4. 受注（採番、ordered_on は今日）と受注明細を作り、相手先と自社情報を今の値から写す。在庫を減らし、`stock_movements`（受注）を追加する。発注点以上から未満になった商品は在庫不足の通知を作る。
5. 見積を受注、同じ商談のほかの提出済みの見積を失注、商談を受注（closed_on は今日）にし、操作履歴を記録してコミットする。
- 有効期限切れでも受注できる（画面で警告する）。応答：201 と受注の詳細。

## 受注

| メソッド | パス | 概要 | 権限 |
| --- | --- | --- | --- |
| GET | /api/orders | 一覧（q：番号・会社名、status・owner_id・company_id・ordered_from・ordered_to）。sort：number・ordered_on・total | 全員 |
| GET | /api/orders/{order} | 詳細（明細・見積・商談・企業・請求へのリンク）、`can`（cancel・createInvoice） | 全員 |
| POST | /api/orders/{order}/cancel | 受注行 → 商品の順にロックし、受注済みでなければ 422「この受注はキャンセルできません」。戻すと在庫が 999,999 を超える商品があれば 422「在庫の上限を超えるためキャンセルできません」（何も変えない）。在庫を戻して `stock_movements`（受注キャンセル）を追加し、キャンセルにする。見積・商談の状態は変えない | 担当（cancel） |
| POST | /api/orders/{order}/invoice | 本文：issue_date（省略時は今日）・due_date（省略時は issue_date の翌月末、issue_date 以降）。受注行をロックし、受注済みでなければ 422「この受注には請求を作成できません」。請求を作り（採番、相手先と自社情報を今の値から写す）、受注を請求済みにする。201 と請求の詳細 | 担当（createInvoice） |

## 請求

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/invoices | 一覧（q：番号・会社名、payment_status：unpaid・paid・overdue、owner_id・company_id）。sort：number・issue_date・due_date・total | 全員 | |
| GET | /api/invoices/{invoice} | 詳細。`payment_status`（paid・unpaid・overdue：今日 > due_date かつ未入金）、`can`（updateDueDate・markPaid・markUnpaid・pdf） | 全員 | |
| PUT | /api/invoices/{invoice} | due_date（issue_date 以降）。入金済みは 422 | 担当（updateDueDate） | ✓ |
| POST | /api/invoices/{invoice}/mark-paid | paid_on（必須、issue_date 以降、今日以前）。入金済みは 422 | 担当（markPaid） | |
| POST | /api/invoices/{invoice}/mark-unpaid | paid_on を消す。未入金は 422。応答の payment_status はサーバーで計算し直す | 管理者（markUnpaid） | |
| GET | /api/invoices/{invoice}/pdf | PDF | 全員 | |

## タスク

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/tasks | 一覧（assignee_id：既定は自分、`all` で全員。status：open（既定）・done・all。company_id・deal_id）。期限の近い順 | 全員 | |
| GET | /api/tasks/calendar?month=YYYY-MM&assignee_id= | その月に due_date があるタスク（完了を含む）。assignee_id 省略時は全員 | 全員 | |
| POST | /api/tasks | title（必須・100）・description（2,000）・assignee_id（省略時は自分）・company_id・deal_id（同じ企業のもの、アーカイブ済みは 422）・is_all_day（必須）。is_all_day=true は due_date 必須、false は start_at・end_at 必須（end_at > start_at）。日時のタスクの due_date は end_at の日本時間の日付 | 営業以上 | |
| GET | /api/tasks/{task} | 詳細、`can`（update・delete・complete・reopen） | 全員 | |
| PUT | /api/tasks/{task} | 作成と同じ項目 | 担当 | ✓ |
| DELETE | /api/tasks/{task} | | 担当 | |
| POST | /api/tasks/{task}/complete・reopen | 完了（completed_at を入れる）・未完了に戻す | 担当 | |

## 問い合わせ

| メソッド | パス | 概要 | 権限 | 版 |
| --- | --- | --- | --- | --- |
| GET | /api/inquiries | 一覧（status：既定は完了以外、priority・assignee_id・company_id）。優先度の高い順・登録の古い順 | 全員 | |
| POST | /api/inquiries | company_id（必須）・contact_id（同じ企業）・subject（必須・100）・body（必須・2,000）・priority（必須）・assignee_id（省略時は自分）。状態は未対応。担当者が自分以外なら通知を作る | 営業以上 | |
| GET | /api/inquiries/{inquiry} | 詳細（対応履歴を含む）、`can`（update・changeStatus・addNote） | 全員 | |
| PUT | /api/inquiries/{inquiry} | subject・body・priority・assignee_id・contact_id。担当者が変わり、新しい担当者が自分以外なら通知を作る | 担当 | ✓ |
| POST | /api/inquiries/{inquiry}/status | status。許可する変更は 未対応→対応中、対応中→完了、完了→対応中 だけ（それ以外は 422）。完了にすると completed_at を入れ、完了から戻すと消す | 担当（changeStatus） | |
| POST | /api/inquiries/{inquiry}/notes | body（必須・2,000） | 営業以上（addNote） | |

## ダッシュボード

`GET /api/dashboard?scope=all|mine&department_id=`

| キー | 内容 | scope=mine の絞り込み | department_id の絞り込み |
| --- | --- | --- | --- |
| sales | `this_month`・`last_month`・`change_rate`（前月が0なら null）・`order_count_this_month` | 受注の担当営業が自分 | 受注の担当営業の部署 |
| monthly_sales | 今月を含む直近12か月の `[{month, amount, order_count}]`（0の月も返す） | 同上 | 同上 |
| sales_by_owner | 今月の担当営業ごとの合計（多い順） | 同上 | 同上 |
| pipeline | ステージ1〜5ごとの件数と見込み金額（アーカイブを除く） | 商談の担当営業が自分 | 商談の担当営業の部署 |
| low_stock_products | 発注点を下回る商品（最大10件）と `total_count` | 絞り込まない（全社） | 絞り込まない |
| tasks_due | 自分の、期限が今日以前の未完了タスク（最大10件）と `total_count` | 常に自分 | 絞り込まない |
| open_inquiries | 未対応の問い合わせ（最大10件）と `total_count` | 担当者が自分 | 担当者の部署 |
| unpaid_invoices | 未入金の請求（期限の近い順、最大10件）と `total_count` | 請求の担当営業が自分 | 担当営業の部署 |

- 売上＝キャンセルを除く受注の subtotal を ordered_on（日本時間）で集計する。
- 画面は、`order_count`・`total_count` などの件数が0のカードに「データがありません」を出す（合計が0円でも件数が1以上なら金額を出す）。

## 社内チャット

| メソッド | パス | 概要 | 権限 |
| --- | --- | --- | --- |
| GET | /api/chat/rooms | 自分が参加する部屋（全体＋自分のダイレクト）。各部屋：id・type・相手{id,name,is_active}（ダイレクト）・最後のメッセージ・unread_count | 全員 |
| POST | /api/chat/rooms/direct | user_id。同じ2人の部屋があれば 200 で返し、なければ作って 201。自分・無効のユーザーは 422 | 全員 |
| GET | /api/chat/rooms/{room}/messages | 下記 | 参加者 |
| POST | /api/chat/rooms/{room}/messages | body（1〜1,000文字、前後の空白を除いて空なら 422）。ダイレクトの相手が無効なら 422「このユーザーにはメッセージを送れません」。部屋をロックしてから保存（ADR 10）。201 とメッセージ | 参加者 |
| DELETE | /api/chat/messages/{message} | 自分のメッセージだけ（他人のものは 403）。deleted_at を入れ body を空にする。204 | 参加者かつ送信者 |
| POST | /api/chat/rooms/{room}/read | last_read_message_id（必須）。その部屋のメッセージでなければ 422。今の既読位置より大きい場合だけ更新する。204 | 参加者 |

### GET /api/chat/rooms/{room}/messages

| クエリ | 動き |
| --- | --- |
| なし | 最新50件（古い順に並べて返す） |
| before_id | before_id より古い50件（上へのスクロール） |
| after_id（＋ deleted_since） | after_id より新しいもの（最大200件）と、deleted_since 以降に削除されたメッセージの ID の一覧 `deleted_ids`（ポーリング） |

- 応答：`data`（メッセージ：id・user{id,name}・body・is_deleted・created_at）、`meta.server_time`（次の deleted_since に使う）、`meta.deleted_ids`（after_id のときだけ）、`meta.has_more`（before_id・なしのとき、さらに古いものがあるか）。
- 削除されたメッセージは、どの取得方法でも `is_deleted: true`・`body: ""` で返す。
- 参加していない部屋は 403。閲覧のみのロールもチャットは使える。

## 通知・横断検索・操作履歴

| メソッド | パス | 概要 | 権限 |
| --- | --- | --- | --- |
| GET | /api/notifications | 自分の通知（新しい順、20件ずつ。unread=1 で未読だけ）。各行：id・type・message・subject{type,id}・read_at・created_at | 全員 |
| POST | /api/notifications/{notification}/read | 既読（自分の通知だけ。他人のものは 404） | 全員 |
| POST | /api/notifications/read-all | 自分の通知をすべて既読 | 全員 |
| GET | /api/search?q= | q は前後の空白を除いて2文字以上（未満は 422 `errors.q`「2文字以上で検索してください」）。`companies`・`contacts`・`deals`・`quotes`・`invoices` の各キーに最大5件（id・表示名・補足：会社名など）。アーカイブを除く | 全員 |
| GET | /api/audit-logs | 操作履歴（auditable_type・user_id・from・to で絞り込み、新しい順、20件ずつ） | 管理者 |

## CSV

| メソッド | パス | 概要 | 権限 |
| --- | --- | --- | --- |
| POST | /api/imports/{type} | type：companies・contacts・products。multipart の `file` | companies・contacts：営業以上、products：管理者 |
| GET | /api/exports/{type} | type：companies・contacts・deals・products・orders・invoices。各一覧と同じ絞り込みのクエリを受け取り、`text/csv; charset=UTF-8`、BOM 付き、ファイル名 `<type>-YYYYMMDD.csv` | 全員 |

### 取り込みの規則（ADR 13）

- ファイル：UTF-8（BOM 可）、2MB まで、1行目は見出し（下の列名と順番が一致しなければ 422 `errors.file`）。データは2行目から1,000行まで（超えたら 422 `errors.file`「1,000行を超えています」）。
- 行のエラー：422 で `{"message": "取り込めない行があります", "errors": {"file": ["n行にエラーがあります"]}, "row_errors": [{"row": 3, "messages": ["会社名は必須です"]}]}`。`row` はファイルの行番号（見出しが1行目）。1行でもエラーがあれば何も保存しない。
- 成功：200 `{"data": {"created": n, "updated": m}}`。
- 列：
  - companies：会社名・業種・郵便番号・住所・電話・Webサイト・区分（見込み・取引中・休眠）・担当営業のメール（空なら取り込んだ人。存在しない・無効なメールはエラー）・メモ。常に新規登録。
  - contacts：会社名（アーカイブを除き、完全一致する企業が1件だけのとき。0件・2件以上はエラー）・氏名・部署・役職・メール・電話・メモ。常に新規登録。
  - products：商品コード・商品名・単価・発注点・メモ。商品コードが同じ商品があれば更新（`lock_version` を1増やす）、なければ作成。ファイル内の商品コードの重複はエラー。在庫数は取り込まない。
- 各値の検証は、通常の登録と同じルール（文字数・形式・範囲）。

### 出力の規則

- 列は取り込みと同じ見出し（deals・orders・invoices は一覧の列）。CSV の規則で引用符・改行をエスケープし、`=`・`+`・`-`・`@`・タブ・改行で始まる文字列の先頭に `'` を付ける。
