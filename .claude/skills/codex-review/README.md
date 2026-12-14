# 🤝 codex-review — Codex 独立レビューの自動連携

Codex CLI の `$quality-review` を非対話で実行し、重大指摘の妥当性検証・修正・再レビューを最大2ラウンドで自動化するスキル。合否判定・回数制限・履歴保存はシェルスクリプトで強制する。

## 使い方

```
/codex-review 12
```

## パイプライン

```
前提: /review（必要に応じて /refactor）完了・作業ツリーがコミット済み
読込: Issue（受け入れ条件）/ 承認済み実装方針 / base〜head の差分 / テスト結果
出力: 最終 status・ラウンド別結果・指摘の扱い・.codex-reviews/ の履歴
次:   PASSED→人間の指示で /pr ／ それ以外→人間が判断
```

## 構成

| ファイル | 役割 |
| --- | --- |
| `SKILL.md` | ループの手順と、指摘の妥当性検証・修正の判断ルール |
| `scripts/run-review.sh` | 1ラウンドの実行・検証・最終判定・履歴保存 |
| `schema/review-result.schema.json` | Codex の出力形式（`--output-schema`） |
| `templates/request.md` | Codex への依頼文の固定部分 |

## 安全設計

- レビューは head の SHA を切り出した一時 Worktree（リポジトリ外の `mktemp -d`）で行い、未コミットの変更を混入させない。
- Codex は `--sandbox read-only`・`--ignore-user-config`・`--ignore-rules`・承認なし・`--ephemeral` で実行する。グローバル設定は変更しない。
- ChatGPT アカウントの連携アプリ（Gmail・Notion 等）は Codex の設定では無効化できないため、イベントログに外部ツールの呼び出しが 1 件でもあれば `TOOL_VIOLATION` として停止する。
- PASSED は、Codex の監査判定に加えて、SHA 一致・全受け入れ条件の充足・全変更ファイルの確認・必須テストの確認・確認不能事項なし・判定と内容の整合をすべて満たした場合だけ。

## 終了コード

| コード | status | コード | status |
| --- | --- | --- | --- |
| 0 | PASSED | 20 | AUTH_ERROR |
| 10 | CHANGES_REQUIRED | 21 | RATE_LIMITED |
| 11 | NEEDS_DECISION / NEEDS_REVIEW | 22 | TIMEOUT |
| 12 | BLOCKED | 23 | INVALID_OUTPUT |
| 13 | INCOMPLETE | 24 | REVIEW_ERROR |
| | | 25 | TOOL_VIOLATION |
| | | 26 | PRECONDITION_FAILED |
| | | 27 | ROUND_LIMIT |

## 履歴

`.codex-reviews/issue-<番号>/<日時>-r<ラウンド>-XXXX/` に `request.md`・`events.jsonl`・`stderr.log`・`result.json`・`report.md`・`meta.json` を保存し、`history.jsonl` にラウンドごとの要約を追記する（Git 管理外）。

## 設定（環境変数）

`CODEX_REVIEW_MAX_ROUNDS`（既定 3）・`CODEX_REVIEW_TIMEOUT`（既定 1200 秒）・`CODEX_REVIEW_MODEL`（既定は `~/.codex/config.toml` の model）・`CODEX_REVIEW_EFFORT`（既定 high）・`CODEX_REVIEW_BASE_BRANCH`
