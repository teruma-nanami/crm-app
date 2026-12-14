---
name: detail
description: 指定された種別の設計案を整理し、Codexの設計レビューに合格した後に設計ドキュメントを1件作成または更新する。
argument-hint: "[database|api|feature|architecture|decision] [概要]"
disable-model-invocation: true
allowed-tools:
  - Read
  - Glob
  - Grep
  - Bash
  - Write
  - Edit
disallowed-tools:
  - NotebookEdit
  - Skill
---

# detail

## 目的

要件・Issue・既存コード・既存ドキュメントを調査し、指定された種別の設計案を作成する。

`/codex-doc-review`（Codexによる設計レビュー）に合格した場合のみ、対応する`docs/`配下へ設計ドキュメントを1件作成または更新する。合格を人間のGOサインの代わりとして扱う。

要件定義、Issue起票、コード実装は行わない。

## 使用方法

```text
/detail database お問い合わせデータの保存設計
/detail api お問い合わせ送信API
/detail feature お問い合わせ機能
/detail architecture メール送信構成
/detail decision メール送信方式の選定
```

## 種別

| 種別           | 保存先               |
| -------------- | -------------------- |
| `database`     | `docs/database/`     |
| `api`          | `docs/api/`          |
| `feature`      | `docs/features/`     |
| `architecture` | `docs/architecture/` |
| `decision`     | `docs/decisions/`    |

指定された種別が一覧にない場合は停止する。

## 手順

1. 指定された種別に対応する`references/`のテンプレートが存在する場合は読む。
2. テンプレートが存在しない場合は、同種の既存ドキュメントの構成を参考にする。既存ドキュメントもない場合は、共通の設計原則に従って必要最小限の構成を作る。
3. 関連する要件、Issue、既存ドキュメント、既存コードを調査する。
4. 既存設計との重複・矛盾・影響範囲を確認する。
5. 判断できる点は既存資料と設計原則に沿って自分で決め、設計案を一気に作る。要件の決め方（アプリの挙動の好み）によって答えが変わる点だけを、AskUserQuestionで選択式に質問する（1回に最大4問）。
6. `.claude/skills/codex-doc-review/SKILL.md`の手順で、設計案をレビューする（`--kind design`）。
7. 合格（`PASSED`、またはR1の指摘を反映して確定。`codex-doc-review/SKILL.md`の「すべて1ラウンド」）したら、設計ドキュメントを1件作成または更新する。停止した場合は、理由を人間へ報告して指示を待つ。
8. 作成結果と関連する次の工程を報告する。人間の承認は求めない。

## 設計原則

- 現在必要な設計だけを記載する
- 既存コードと既存設計のパターンを優先する
- 要件やIssueにない機能を追加しない
- 不明点を推測で補わない
- 将来の拡張だけを理由に抽象化しない
- 選択肢がある場合は、採用案と判断理由を示す
- 実装方法を過度に固定しない
- 同じ内容のドキュメントを重複して作成しない

## 承認後の処理

新規作成の場合、ファイル名は内容を表す短いkebab-caseにする。

```text
docs/database/contact-submissions.md
docs/api/contact-api.md
docs/features/contact-form.md
docs/architecture/mail-delivery.md
docs/decisions/mail-provider.md
```

同じ設計を扱う既存ドキュメントがある場合は、新規作成せず更新案を提示する。

既存ドキュメントを更新する場合も、Codexの設計レビューに合格するまで変更しない。

## 禁止事項

- Codexの設計レビュー合格前のファイル作成・更新
- 不明な仕様や設計判断の推測
- 要件外の機能追加
- 不要なクラス・レイヤー・パターンの提案
- 複数ドキュメントの同時作成
- コード・Migration・設定ファイルの変更
- Issue起票、ブランチ操作、コミット、Push、PR作成
- `references/`が存在しないことだけを理由とした停止

`Write`と`Edit`は、`.codex-reviews/docs/`への設計案の保存と、合格後の対象ドキュメントの作成・更新だけに使用する。

`Bash`は、Issue・Git履歴・既存情報の確認と、`run-doc-review.sh`の実行だけに使用する。

## 完了報告

- 種別
- 作成または更新したファイル
- 設計概要
- Codexレビューの結果（ラウンド数・修正した指摘・反映しなかった注意/提案）
- 未決事項
- 関連する要件・Issue

次の工程として案内する。

```text
次は /test-case <要件ドキュメントのパス> で、テストケースの切り出しを進めてください。
```

## 参照

- `.claude/skills/codex-doc-review/SKILL.md`
- `.claude/rules/project-principles.md`
- `.claude/rules/laravel.md`
- `.claude/rules/database.md`
- `.claude/rules/api.md`
- `docs/database/`
- `docs/api/`
- `docs/features/`
- `docs/architecture/`
- `docs/decisions/`
