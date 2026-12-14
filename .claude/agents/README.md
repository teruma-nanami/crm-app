# 🤖 .claude/agents/ 構成・運用ガイド

## 📌 概要

このディレクトリは、Claude Code（CC）のカスタムSubagent定義を格納しています。

メインのClaude Codeがチームリーダーとして人間との対話・承認取得・Git/GitHub操作を担い、各Subagentへ作業を委譲する「AIアプリ会社の最小構成」を前提とします。

---

## 👥 登録エージェント一覧

### 1. 💡 Planner (`planner`)

- **使用モデル**: `opus`
- **役割**: 企画・市場/競合調査・要件定義
- **特徴**:
  - `.claude/skills/make-docs/SKILL.md` などの手順を正本として、要件ドラフトを作成。
  - 承認済みの内容のみ `docs/requirements/`・`docs/maintenance/`・`docs/design/`・`docs/test-cases/` へ書き込む。
  - プロジェクト初回に、要件・設計からテストケースを切り出す（`/test-case`）。
  - Issue分割（`/issue`）・実装方針（`/analyze`）・実装は担当外。

### 2. 🛠️ Developer (`developer`)

- **使用モデル**: `sonnet`
- **役割**: 承認済み方針に基づく設計詳細化・実装・テスト
- **特徴**:
  - `.claude/skills/analyze/SKILL.md`・`.claude/skills/implement/SKILL.md` の手順と `.claude/rules/` に従って実装。
  - 実装がある程度完成した時点で、テストケースをもとにテストを作成・実行する（`/test-gen`）。
  - コミット・Push・PR作成は行わない（リーダーが `/commit`・`/pr` で実施）。

---

## ⚙️ エージェント基本マトリクス

| エージェント名 | 想定モデル | メインツール                                       | 主な制約                                                      |
| -------------- | ---------- | -------------------------------------------------- | ------------------------------------------------------------- |
| **planner**    | `opus`     | Read, Glob, Grep, Write, Edit, WebSearch, WebFetch | 書き込みは承認済みの `docs/` 4ディレクトリのみ。Bash・MCP禁止 |
| **developer**  | `sonnet`   | Read, Glob, Grep, Write, Edit, Bash                | 承認範囲外の変更・コミット・Push・PR作成は禁止                |

---

## 🚀 運用フロー

```text
人間 ⇄ メインのClaude Code（リーダー：対話・承認取得・git/gh操作）
          ├─ planner   : ドラフト作成 → リーダーへ返却 → 人間が承認（設計・テストケースは Codex 合格）→ リーダーが再開指示 → docs/へ書き込み
          ├─ developer : 承認済み方針の範囲で実装・テスト → リーダーへ報告
          └─ reviewer  : 経緯を知らない立場で、実装方針（/plan-review）と差分（/deep-review）を厳格に監査 → リーダーへ報告（毎回新しく起動）
レビュー：/review（Skill）＋ /deep-review（reviewer の独立レビュー）＋ 認証・決済・個人情報の Issue だけ /codex-review（Codex） / コミット・PR：リーダーが /commit・/pr を実行
```

- Subagentは `AskUserQuestion` を使えない（公式仕様）。人間への確認事項は必ずリーダーへ返し、リーダーが承認を取る。
- 独立したコードレビューは`reviewer`が担当する。独立性を保つため、リーダーは実装の経緯や意図を`reviewer`へ渡さない。Codexの利用量を抑えるため、Codexのコードレビューは認証・決済・個人情報に関わるIssueに限る。

---

## 🛠️ メンテナンスと拡張について

- **新規エージェントの追加**: 本ディレクトリに `.md` ファイルを作成し、フロントマター（`name`・`description` は必須）を定義する。
- **普遍性と固有ルール**: 案件固有のコンテキストは `CLAUDE.md`・`.claude/rules/`・`docs/` 側に置き、エージェントからは参照させることで、このディレクトリの汎用性を保つ。
