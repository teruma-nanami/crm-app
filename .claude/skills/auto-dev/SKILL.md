---
name: auto-dev
description: 起票済みのIssueを、Issueごとに新しい会話（claude -p）を自動で起動して、実装方針の確認から develop へのマージまで人間の指示なしで全件進める。リーダーはループの管理だけを行い、仕様の好みの判断が必要なときとエラーのときだけ人間へ報告する。
argument-hint: "[省略可]"
disable-model-invocation: true
allowed-tools:
  - Read
  - Glob
  - Grep
  - Bash
  - Agent
  - AskUserQuestion
disallowed-tools:
  - NotebookEdit
  - Skill
---

# auto-dev

## 目的

`/issue`で起票したIssueを、実装順に「方針 → 実装 → 動作確認 → コミット → レビュー → PR → マージ」まで、1回の実行で全件進める。

使用量を抑えるため、Issueごとに新しい会話（`claude -p`）で作業する。会話の切り替えは`loop.sh`が自動で行う。人間が打つのは`/auto-plan`と`/auto-dev`を1回ずつだけである。

人間に聞くのは、仕様の好み（アプリの挙動）を決める必要があるときと、エラーのときだけとする。

## 使用方法

```text
/auto-dev
```

`/test-case`の後、`/issue`でIssueを起票したら実行する。

## 構成

| ファイル | 役割 |
| --- | --- |
| `.claude/skills/auto-dev/SKILL.md`（本書） | ループの管理（リーダーの手順） |
| `.claude/skills/auto-dev/issue.md` | 子の会話が読む、Issue 1件分の手順（工程表・指摘の採否・停止条件・引き継ぎ） |
| `.claude/skills/auto-dev/scripts/loop.sh` | 次のIssueの選択、子の会話の起動、結果の判定、利用上限時の待機と再開 |

## 手順

### 1. 実装方針の準備

未完了のIssueのうち「## 実装方針（承認済み）」のコメントがないものを確認する。

- すべてに承認済み方針があれば、そのまま2へ進む（通常は`/auto-plan`の中でまとめて作成済み）。
- ない Issue があれば、それらすべてを`analyze/SKILL.md`の「まとめて作る場合」で1回のCodexレビューにかけ、各Issueへ投稿してから進める。Issueごとに方針レビューを繰り返さない。
- `/analyze`が`NEEDS_CLARIFICATION`・`BLOCKED`、または`/codex-doc-review`がエラー（`AUTH_ERROR`・`RATE_LIMITED`・`TIMEOUT`など）で停止した場合は、状況を人間へ報告する。

### 2. ループの実行

`.claude/skills/auto-dev/scripts/loop.sh`を、Bashの`run_in_background`で実行する（リーダーは`.sh`を直接呼ぶ。`bash loop.sh`の形はフックで通らない）。

`loop.sh`は、前提Issueがすべてクローズ済みの未完了Issueのうち番号が最小のものを選び、`issue.md`に従って子の会話で1件ずつマージまで進める。全件がマージされるか、停止するまで繰り返す。進み具合は`.auto-dev/loop.log`に追記される。

### 3. 終了後の対応

`loop.sh`が終了したら、`.auto-dev/state.json`を読む。

| `result` | 対応 |
| --- | --- |
| `ALL_DONE` | 下記「最終報告」を行う |
| `NEEDS_HUMAN` | `reason`（子の質問と選択肢）をAskUserQuestionで人間に聞き、回答を得たら`.claude/skills/auto-dev/scripts/loop.sh --resume <session_id> "<回答1行>"`を、2と同じくバックグラウンドで実行する。終了したら3に戻る |
| `ERROR` | Issue番号・`reason`・`session_id`を人間に報告して終了する。人間の指示があれば、その内容で`--resume`する |

## 最終報告

全件がマージされたら、各PR本文（「受け入れた限界」「承認済み方針との差異」など）から、次をまとめて報告する。

- マージしたIssueとPRの一覧
- 自動で確認できなかった項目
- 人間に確認してほしいこと（アプリの起動手順、ログイン用のシードユーザー〈`test@example.com` / `password`〉、見てほしい画面・操作）
- 「判断が分かれた点」（何が分かれたか・どちらに決めたか・理由を1〜2行。どのPRのどこを見ればよいか分かるようにする）
- 子の会話が報告した「手順書の改善候補」

## 制約

- 実行中は`.claude/**`・CLAUDE.md・AGENTS.md を編集しない。気付いた不備は最終報告に書く。
- `git commit`・push・PR・マージ・Issueへの書き込みは、子の会話のリーダーだけが行う。
- Release PR（`develop`→`main`）は作成・マージしない。
