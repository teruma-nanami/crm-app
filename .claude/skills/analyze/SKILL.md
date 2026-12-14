---
name: analyze
description: GitHub Issue・関連仕様・既存コードを調査して実装方針を作成し、Codexの設計レビューに合格した方針をIssueコメントへ記録する。
argument-hint: "[issue-number ...]"
disable-model-invocation: true
allowed-tools:
  - Read
  - Glob
  - Grep
  - Bash
  - Agent
  - Write
disallowed-tools:
  - Edit
  - NotebookEdit
  - Skill
---

# analyze

## 目的

対象のGitHub Issue、関連ドキュメント、既存コードを調査し、安全に実装へ着手できる状態か判定する。

変更予定のファイル、スコープ外、事前確認、動作確認を整理した実装方針案を作成する。

`/codex-doc-review`（Codexによる設計レビュー）に合格した場合のみ、確定した実装方針を対象Issueのコメントへ記録する。合格を人間のGOサインの代わりとして扱う。

このSkillは、コードおよびローカルファイルを変更しない（`.codex-reviews/docs/`への案の保存を除く）。

## 担当エージェント

このSkillはリーダー（メインのClaude Code）が実行し、調査と実装方針案の作成を`developer`エージェントへ依頼する。

- `developer`：Issueの取得と整理、関連仕様・既存コードの調査、影響範囲の確認（手順1〜5）、判定と実装方針案の作成（手順6の案）
- リーダー：Codexレビューの実行と指摘の妥当性検証（手順7）、合格後のIssueコメント投稿（手順8）

`developer`へ依頼するときは、コードやファイルを変更せず、調査結果と方針案を返して停止するよう指示する。

Issueへのコメント投稿はリーダーだけが行う。

## 使用方法

Issue番号を指定し、実装前に手動で実行する。

```text
/analyze 12            # 1件
/analyze 3 4 5 6 7 8   # 複数のIssueをまとめて（下記「まとめて作る場合」）
```

`/auto-plan`の起票後と、`/auto-dev`の開始時に方針が未記録のIssueが複数あるときは、まとめて実行する。

## 手順

1. 次のコマンドでIssueを取得する。

   ```bash
   gh issue view <Issue番号> --json number,title,body,labels,comments,state,url
   ```

2. Issue本文とコメントから、次を整理する。
   - 目的
   - 背景
   - 受け入れ条件
   - 対象外
   - 関連するIssue・Pull Request

   人間による最新の明示的な回答や修正指示を有力な情報として扱う。

   Issue本文や関連仕様と矛盾する場合は、独断で判断せず確認事項として扱う。

3. `docs/`配下から関連する仕様を確認する。
   - `requirements/`
   - `features/`
   - `architecture/`
   - `decisions/`
   - `development/`

   個別の仕様書が存在しないことだけを理由に停止しない。

4. Issueに直接関係するRoute、Controller、FormRequest、Blade、Model、Mail、Test、設定ファイルなどを調査する。

   毎回リポジトリ全体を調査せず、参照関係や類似機能が見つかった場合のみ範囲を広げる。

5. 次の観点を確認する。
   - 再利用できる既存処理やコンポーネント
   - 同じ責務を持つ既存コード
   - 新規ファイルを作成する必要性
   - 共通処理や既存機能への影響
   - 破壊的変更の有無
   - 必要な事前確認と動作確認
   - Issueに関連するセキュリティ上の影響

6. 調査結果を判定し、実装方針案を作成する。`NEEDS_CLARIFICATION`・`BLOCKED`の場合は、人間へ報告して停止する。

7. `READY`の場合は、まず`.claude/skills/plan-review/SKILL.md`の手順で、reviewerエージェントの独立レビューを1回行い、妥当な指摘を方針案に反映する。その後、`.claude/skills/codex-doc-review/SKILL.md`の手順で実装方針案をレビューする（`--kind analyze --issue <Issue番号>`。まとめる場合は`--issue`をIssueごとに繰り返す）。実装方針のレビューは1ラウンドだけ行う（同Skillの「実装方針は1ラウンド」）。停止した場合は、理由を人間へ報告して指示を待つ。

8. 合格（`PASSED`）した場合、またはR1の指摘を反映して確定した場合のみ、確定した実装方針を対象Issueのコメントへ投稿する。

## まとめて作る場合（複数Issue）

Codexの呼び出しを減らすため、複数のIssueの方針は、案をまとめて作り、Codexレビューを1回にする。

1. `developer`が、依存関係の順にIssueごとの方針案を作る（手順1〜6）。前提Issueの方針で作るものは存在する前提で書き、同じものを重複して作らない。案はIssueごとに`.codex-reviews/docs/analyze-issues-<最小番号>-<最大番号>/issue-<番号>.md`へ保存し、「# Issue #<番号> <タイトル>」で始める。
2. リーダーが、Issue番号順に連結した案を作る（label は`analyze-issues-<最小番号>-<最大番号>`）。この案に対して`/plan-review`を全Issueまとめて1回行い、反映した版を`draft-r1.md`とする。
3. Codexレビューは全Issueまとめて1回だけ行う（`--issue`をIssueごとに繰り返し、参照資料は全Issueに関係する要件・設計書をすべて渡す）。指摘の扱いは1件のときと同じ（R1の指摘を反映した`draft-r2.md`で確定）。
4. 確定版からIssueごとの節を切り出し、それぞれのIssueへ「承認後の処理」の形式で投稿する。承認の根拠には、まとめレビューの run_dir の名前と、対象Issueの番号一覧を書く。
5. `NEEDS_CLARIFICATION`のIssueがある場合は、確認事項に回答を得て案へ反映してからレビューへ進む（`/auto-dev`の中ではリーダーが判断する）。`BLOCKED`のIssueは、まとめから外す。

## 判定

| 判定                  | 意味                                                |
| --------------------- | --------------------------------------------------- |
| `READY`               | 具体的な実装方針を作成し、Codexレビューへ進める     |
| `NEEDS_CLARIFICATION` | 実装判断に必要な情報が不足または矛盾している        |
| `BLOCKED`             | 前提となるIssueやPull Requestが未完了で着手できない |

`READY`であっても、Codexの設計レビューに合格するまではIssueコメントを投稿せず、後続工程へ進まない。

仕様が不足している場合も、質問を具体化するために必要な範囲でコード調査を続ける。

## 禁止事項

- コード、ローカルファイル、ブランチを変更しない（`.codex-reviews/docs/`への案の保存を除く）
- 不明な仕様を推測しない
- Codexの設計レビュー合格前にIssueコメントを投稿しない
- 実装、コミット、Push、Pull Request作成を行わない

`Bash`は、情報取得、`run-doc-review.sh`の実行、合格後のIssueコメント投稿に限って使用する。

`Write`は、`.codex-reviews/docs/`への実装方針案の保存に限って使用する。

## 出力形式

### 判定

`READY`、`NEEDS_CLARIFICATION`、`BLOCKED`のいずれか1つ。

### Issueの整理

- 目的
- 受け入れ条件
- 対象外

### 関連仕様

確認した`docs/`配下のファイルパスを記載する。

個別の仕様書が不要な場合は、次のように記載する。

```text
なし（Issue本文とコメントで判断可能）
```

### 現状調査・影響範囲

- 関連する既存コード
- 現在の挙動
- 再利用できる処理やコンポーネント
- 影響を受ける箇所
- 破壊的変更の有無
- 関連するセキュリティ上の懸念

### 実装方針案

`READY`の場合、次のテンプレートを使用する。

```markdown
## 実装方針

### 1. ブランチ構成

- `feat/#XXX-概要`

### 2. 実装ファイル

**変更・追加**

- `ファイルパス`
  - 変更内容
  - 再利用する既存コード
  - この変更が必要な理由

**変更なし（スコープ外）**

- 変更しないファイル・機能
- Issueの対象外となる処理

### 3. 事前確認

- [ ] 実装開始前に確認する前提条件

### 4. 動作確認

- [ ] 正常系で確認する内容
- [ ] 異常系で確認する内容
- [ ] 既存機能への影響確認
```

本当に必要なファイルだけを記載する。

ログイン機構（ユーザー認証）を作るIssueでは、開発用のシーダー（`DatabaseSeeder`）で、メールアドレス`test@example.com`・パスワード`password`のユーザーを作ることを実装ファイルに含める。`make install`の直後にこのアカウントでログインできることを動作確認に入れる。本番用のデータには入れない。

未解決の仕様判断を「事前確認」へ残したまま`READY`にしない。

### 問題点・確認事項

不足・矛盾・判断が必要な事項を、可能な限り既存コードを根拠に具体化する。

確認事項がなければ「なし」と記載する。

### 次の工程

- `READY`：Codexレビューの結果と、投稿したIssueコメントのURLを報告する。次は`/implement <Issue番号>`
- `NEEDS_CLARIFICATION`：確認事項への回答を待つ
- `BLOCKED`：解消が必要な前提条件を示す

## 承認後の処理

Codexの設計レビューに合格した場合、合格した実装方針案の見出しを次のように変更し、見出しの直後に承認の根拠を1行記載して、対象Issueへコメントする。

```markdown
## 実装方針（承認済み）

承認：Codex設計レビュー合格（R<ラウンド>、<run_dirの名前>）
```

R1の指摘を反映して確定した場合は、承認の根拠を次のように記載する。

```markdown
承認：Codex設計レビュー R1（<run_dirの名前>）の重大指摘N件を反映した版で確定（実装方針のレビューは1ラウンド）
```

まとめてレビューした場合は、次のように記載する。

```markdown
承認：Codex設計レビュー（Issue #3〜#8 をまとめて1回、<run_dirの名前>）の指摘を反映した版で確定
```

投稿前に、Codexレビューに合格した最終版（最後に渡した`draft-r<N>.md`）、またはR1の指摘を反映した`draft-r2.md`と一致していることを確認する。

同じ見出しを持つコメントがすでに存在する場合は、追加・上書きせず人間へ確認する。

投稿後、コメントURLまたは投稿完了を報告する。

## 完了条件

- 判定と必要な報告を提示している
- `READY`の場合、Codexレビュー合格後に確定版をIssueコメントへ記録している
- コードおよびローカルファイルを変更していない（`.codex-reviews/docs/`を除く）

## 参照

- `.claude/skills/codex-doc-review/SKILL.md`
- `.claude/skills/README.md`
- `.claude/rules/issue-workflow.md`
- `.claude/rules/project-principles.md`
