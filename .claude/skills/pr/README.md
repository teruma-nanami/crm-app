# 🚀 pr — Pull Request 作成

コミット済みの作業ブランチをPushし、`develop`向けの通常Pull Requestを作成するスキル。

## 使い方

```
/pr 12
```

## パイプライン

```
前提: /review・/deep-review（対象の Issue では /codex-review も）が完了していること
読込: Issueコメントの承認済み実装方針 / develop との差分・コミット履歴
出力: develop向け通常Pull Request
次:   人間による確認とdevelopへのマージ
```

## 手順

1. 対象Issueと承認済み実装方針（`## 実装方針（承認済み）`）を取得（なければ停止）
2. 現在のブランチ・未コミット変更・developとの差分コミットの有無を確認（`main`/`develop`上や未コミット変更があれば停止）
3. デフォルトブランチが`develop`であることを確認
4. 現在のブランチを対象とする既存PRがないことを確認（あれば新規作成せず停止）
5. Issue・方針シート・コミット履歴からPRタイトル・本文を作成
6. `git push -u origin`でPush
7. `develop`向けの通常PR（Draftではない）を作成

## PR本文の構成

概要 / 主な実装 / Figma・設計書との差異（該当時）/ 本PR対象外（該当時）/ Test plan（受け入れ条件・リグレッション確認）/ `Closes #<Issue番号>`

## ルール

- 承認なしにPRを作成しない
- `main`向けPR・Draft PRは作成しない
- 既存PRを更新・上書きしない
- 実施していないテストや確認を完了扱いにしない
- PRを自動でマージしない
- CI監視・自動修正は行わない（このスキルの範囲外）
