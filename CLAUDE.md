必ず日本語で回答する。

# CLAUDE.md

応答・コード内コメント・コミットメッセージはすべて日本語で記述する。

各サブディレクトリの CLAUDE.md も自動でロードされる。

- `backend/` 作業時は `backend/CLAUDE.md` を参照
- `frontend/` 作業時は `frontend/CLAUDE.md` を参照

---

## マーキング定義

```text
[MUST]   例外が一切想定できないルール。
[SHOULD] 原則従う。合理的な理由がありレビュアーが合意した場合のみ例外可。
[FYI]    ルールではなく背景情報。「なぜそう決めたか」の補足。
```

---

## プロジェクト定義

| 項目                 | 値                                                                                                                                     |
| -------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| 構成                 | モノレポ（`frontend/` + `backend/`）                                                                                                   |
| フロントエンド       | TypeScript 5, Next.js 16 (App Router), React 19, Tailwind CSS 4, Radix UI                                                              |
| バックエンド         | PHP 8.4, Laravel 12                                                                                                                    |
| DB                   | MySQL 8.4 LTS                                                                                                                          |
| インフラ             | Docker, Terraform (AWS)                                                                                                                |
| パッケージマネージャ | npm (frontend), Composer (backend)                                                                                                     |
| タスクランナー       | Makefile                                                                                                                               |
| 認証                 | Laravel Sanctum の SPA 認証（メールアドレス＋パスワード、Cookie セッション）。ロールは users.role（管理者・営業・閲覧のみ） |

---

## リポジトリ構造

```
project/
├── CLAUDE.md                    # アーキテクチャ・規約・ルール（常時ロード）
├── README.md                    # プロジェクト概要（人間向け）
├── .claude/
│   ├── settings.json            # 権限・hooks 設定
│   ├── settings.local.json      # ローカル設定（.gitignore 対象）
│   ├── agents/                  # 特化型AIエージェント
│   └── skills/                  # 再利用可能なAIワークフロー（スラッシュコマンド）
├── .mcp.json                    # GitHub MCP 設定
├── docs/                        # 仕様・設計ドキュメント
│   ├── README.md                # オンボーディング起点（新規参画者の入口）
│   ├── requirements/            # 要件定義書
│   ├── test-cases/              # テストケース（/test-case で初回のみ作成）
│   ├── design/                  # デザイン・基盤方針（design-guideline.md が全画面の見た目の基準）
│   ├── features/                # 機能設計書（機能一覧・画面フロー・状態遷移）
│   ├── decisions/               # ADR（アーキテクチャ決定記録）
│   ├── api/                     # API仕様（自サービスが提供する正本）
│   ├── database/                # DB設計
│   ├── runbooks/                # 運用手順書（setup / deployment / incident-response 等）
│   ├── reference/               # 既知の罠・Enum 一覧などのリファレンス
│   ├── integrations/            # 連携開発の基本ルール
│   └── maintenance/             # 進行中の連携案件（{連携先}/ 配下に進行中ドキュ）
├── backend/                     # Laravel
├── frontend/                    # Next.js
├── infra/                       # Terraform
├── docker-compose.yml
├── Makefile
├── .gitignore
└── .claudeignore
```

### 仕様ドキュメント（docs/）

仕様駆動開発（SDD）に基づき、**仕様を先に書き、仕様に対して実装する。**

```
1. 仕様作成（初回のみ /auto-plan で /requirements → /more-requirements → /detail → /test-case → /issue の案まで続けて実行し、報告したうえで止まらずに起票と、全 Issue の実装方針（/analyze。/plan-review の後に Codex レビュー1回）のまとめ作成まで行う。以降は /make-docs）
2. 仕様レビュー（要件は人間。設計・テストケース・実装方針は /codex-doc-review（1ラウンド）の合格で承認とする。実装方針は先に /plan-review で独立レビューする）
3. 実装（/issue の後は /auto-dev で、方針未記録の Issue をまとめて /analyze したうえで、Issue ごとに /implement → 動作確認 → /commit → /review → /deep-review（reviewer エージェントの独立レビュー。最大2ラウンド）→ すべての Issue で /codex-review（1ラウンド）→ /pr（マージまで）を自動実行する。/auto-dev を1回実行すると、Issue ごとに新しい会話を自動で起動して全 Issue をマージまで進める）
4. テスト（/test-gen：仕様との整合性を検証）
```

---

## Git 運用

### Issue 管理（タスク・改善・バグの起票ルール）

エンハンス・改善・バグ・調査タスクは **GitHub Issue で管理する**。docs には「現状の仕様・運用手順」のみ記載し、`[ ]` 形式の TODO リストは原則残さない。気付き次第 Issue に登録すること。

- 起票には `.github/ISSUE_TEMPLATE/` のテンプレートを使う
  - **bug_report**: 既存機能が期待通りに動かない
  - **feature_request**: 新機能の追加
  - **improvement**: 既存機能の改善・リファクタ・性能改善・UX 改善
  - **task**: 調査・ドキュメント・運用準備など、コード変更を伴わない作業
- ブランチ命名は `<type>/#<Issue番号>-<内容>`。Issue 番号と type を揃える（`feat` Issue なら `feat/` ブランチ）
- docs に「将来やること」を書きたくなった時は、まず Issue を立てて docs からはリンクのみ貼る

### ブランチ

```
main       ← 本番。直接コミット禁止
develop    ← ステージング。機能ブランチのマージ先
  ├── feat/#123-user-registration       ← 新機能
  ├── fix/#456-csv-export-bug           ← バグ修正（緊急修正含む）
  ├── refactor/#789-auth-logic          ← リファクタリング
  ├── docs/user-registration            ← ドキュメント作成（/make-docs、Issue番号なし）
  └── test/user-registration            ← テスト作成（/test-gen、Issue番号なし）
# 命名規則: <type>/#<Issue番号>-<内容の kebab-case>
# docs・testブランチのみ例外でIssue番号なし（docsはIssue未起票のため、testは特定のIssueに紐づかないため）
# すべてのブランチは develop から作成する（緊急修正も例外なし、`hotfix` type は廃止）
# 緊急バグ修正も fix/ を使う。緊急性は GitHub のラベル等で表現する
```

### rebase 運用

[MUST] タスクブランチへの develop / main の取り込みは `git merge` ではなく `git rebase` を使う
[MUST] PR を出す前に必ず `git rebase origin/develop` を実行する（レビュー開始時点で最新差分を見せるため）
[SHOULD] レビュー期間中はコンフリクト発生時のみ追加で rebase（マージ直前の強制 rebase は不要）

❌ `git merge origin/develop`
✅ `git fetch origin && git rebase origin/develop`

コンフリクト解消後は `git rebase --continue` で再開する。

[MUST] force push は `--force-with-lease`。`--force` 禁止

❌ `git push --force`
✅ `git push --force-with-lease`

[MUST] develop / main ブランチでは rebase 禁止（共有ブランチの歴史を書き換えない）

### マージ戦略

| マージ方向               | マージ方法                              | 理由                                     |
| ------------------------ | --------------------------------------- | ---------------------------------------- |
| タスクブランチ → develop | **Squash and merge**                    | 作業コミットを整理して履歴をきれいに保つ |
| develop → main           | **Create a merge commit（通常マージ）** | 履歴を繋げて次回PRの差分を正しく保つ     |

[FYI] develop → main でスカッシュマージすると、Git が履歴の親子関係を認識できなくなり、次回 PR で過去の全差分が再表示される。必ず通常マージを使うこと。

### コミットメッセージ

```
<type>: <概要>
```

| type     | 用途                     |
| -------- | ------------------------ |
| feat     | 新機能                   |
| fix      | バグ修正（緊急修正含む） |
| refactor | リファクタリング         |
| docs     | ドキュメント             |
| style    | フォーマット             |
| test     | テスト                   |
| chore    | ビルド・設定             |

### PR

**タスクブランチ → develop:**

[MUST] 1 PR = 1 機能
[MUST] タイトルはコミットメッセージ規約に準拠

**develop → main（Release PR）:**

[MUST] タイトル: `Release: YYYY/MM/DD`
[SHOULD] 本文: 含まれる PR の一覧 + 確認状況チェックリスト
[MUST] `.github/workflows/release-pr.yml` の `workflow_dispatch` 経由でのみ作成（手動 `gh pr create` 禁止）

### approve ルール

| PR の種類                    | 必要な approve | 担当   |
| ---------------------------- | -------------- | ------ |
| タスクブランチ → develop     | **不要**（`/deep-review` 合格で代替） | `/pr` が自動マージ |
| develop → main（Release PR） | **最低 1 名**  | **PM** |

[MUST] Release PR は approve なしのマージ禁止
[FYI] タスクブランチのコードレビューは自動レビュー（`/review`・`/deep-review`・`/codex-review`（1ラウンド））で代替する。人間は、出来上がったアプリが正常に動くかの確認と、Release PR のレビューを担う

---

## 開発環境

### コマンド

```
make install              # 初期セットアップ
make up / down / restart  # コンテナ管理
make fresh                # DB初期化 + シード
make migrate              # マイグレーション
make seed                 # シーディング
make test                 # PHPUnit
make pint                 # PHP フォーマット
make lint / lintfix       # Next.js リント
make format               # Next.js フォーマット
make typecheck            # Next.js 型チェック（tsc --noEmit）
make api-export           # OpenAPI YAML エクスポート
make run-daily-batches    # 日次バッチ
make run-monthly-batches  # 月次バッチ
```

### アクセス先

| サービス         | URL                            |
| ---------------- | ------------------------------ |
| フロントエンド   | http://localhost:3000          |
| バックエンド API | http://localhost:8000          |
| API ドキュメント | http://localhost:8000/docs/api |
| Swagger UI       | http://localhost:8082          |
| phpMyAdmin       | http://localhost:8080          |
| MailHog          | http://localhost:8025          |

---

## サービス間連携

詳細は `docs/integrations/` を参照。

[MUST] 他サービスの内部 docs は参照しない。API 仕様等の接点情報は自サービス内に持つ
[MUST] 自サービスが提供する API の仕様は `docs/api/` に正本を置く

[SHOULD] 連携案件の進行中は `docs/maintenance/{連携先}/` で管理し、完了後に正式ドキュメントへ統合する

---

## MCP（GitHub 連携）

- 設定: `.mcp.json`（プロジェクトスコープ、GitHub リモート MCP サーバー）
- 認証: GitHub Personal Access Token。シェルの環境変数 `GITHUB_PERSONAL_ACCESS_TOKEN` に設定してから Claude Code を起動する（`.mcp.json` にトークンを直接書かない）

[MUST] push は `git push` で行う（MCP 経由禁止）
[MUST] Issue 作成は必ずユーザーに確認してから実行（例外：`/auto-plan` は成果を報告したうえで、確認を待たずに Issue 案を起票する）
[FYI] タスクブランチの PR 作成と develop へのマージは確認不要（`/deep-review` 合格後に `/pr` が行う）。PR は人間が後から見返すための記録として残す

| 操作                              | 権限  |
| --------------------------------- | ----- |
| 読み取り（参照・検索）            | allow |
| 書き込み（作成・更新）            | ask   |
| リモート直接変更（push_files 等） | deny  |

---

## Agent team 運用

メインの Claude Code（リーダー）と、`.claude/agents/` に定義された役割を持つメンバーで開発する。役割の詳細は `.claude/agents/README.md` を参照。

| 役割       | 担当                                                 | 定義                          |
| ---------- | ---------------------------------------------------- | ----------------------------- |
| リーダー   | 人間との対話・承認取得・タスク分配・統合・git/gh操作 | 本ファイル                    |
| planner    | 企画・市場調査・要件定義ドラフト                     | `.claude/agents/planner.md`   |
| developer  | 承認済み方針に基づく設計詳細化・実装・テスト         | `.claude/agents/developer.md` |

[MUST] メンバーは自分の役割定義（`.claude/agents/{役割}.md`）の担当範囲・制約に従う。ツール制限が効かない環境でも同様
[MUST] `git commit` / `git push` / Issue・PR 操作はリーダーのみが行う
[MUST] 人間の承認・判断が必要な事項はメンバーが直接決めず、リーダーへ返す。人間への確認はリーダーが行う
[MUST] 承認前の要件・実装方針で実装を始めない
[MUST] 同じファイルを複数のメンバーが同時に編集しない。リーダーはタスク分配時に担当ファイルを明示する

[SHOULD] メンバーへの依頼には、Issue 番号・承認済み方針・担当ファイル・完了条件を含める
[SHOULD] メンバーは完了時に、役割定義の形式（変更ファイル・実装内容・テスト結果・懸念点）でリーダーへ報告する
[SHOULD] リーダーはメンバーの成果物を統合した後、`make test` 等で全体を検証してから `/commit` する

[FYI] Agent team のメンバーはサブエージェントと異なり独立したセッションとして動くため、役割定義のツール制限だけに頼らず、本ファイルでルールを明示している
