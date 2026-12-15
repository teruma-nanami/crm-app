# .claude/skills/ 構成・運用ガイド

## 概要

このディレクトリは、要件整理からPull Request作成までの開発工程で使用するClaude CodeのSkillを格納する。

各Skillは`<skill-name>/SKILL.md`で定義し、原則として1つの工程・1つの責務だけを担当する。

すべてのSkillは手動で実行する。AIが独断で別のSkillを起動したり、後続工程へ進んだりしない。

例外として`/auto-plan`は、初回チェーン（`/requirements`〜`/issue`）を続けて実行し、成果を報告したうえで止まらずにIssueを起票する。`/auto-plan`は起票後に、全Issueの実装方針（`/analyze`）をまとめて作り、`/plan-review`の後にCodexレビューを1回だけ行う。`/auto-dev`は、起票済みのIssueを実装順に、実装から`develop`へのマージまで全件実行する（1回の実行で、Issueごとに新しい会話を自動で起動する。方針が未記録のIssueがあれば、開始時にまとめて`/analyze`する。各工程のSKILL.mdの手順に従う）。また`/deep-review`（独立レビュー）と`/codex-review`は、`/review`・`/refactor`の後にリーダー（メインのClaude Code）が実行でき、合格したら続けて`/pr`の手順を実行できる。`/codex-doc-review`は、`/detail`・`/test-case`・`/analyze`の中でリーダーが実行する。人間がレビュー依頼や結果の受け渡しをしなくても外部レビューを完了させるためである。

## 共通原則

すべてのSkillは、次の原則に従う。

1. **1つのSkillは1つの目的に限定する**
2. **調査・設計・実装・レビューなど、異なる工程を混在させない**
3. **承認が必要な工程では、GOサイン（設計・テストケース・実装方針は`/codex-doc-review`の合格）を得るまで成果物を変更しない**
4. **不明点を推測で補わない**
5. **Issue・承認済み実装方針・既存規約の範囲を超えない**
6. **別Skillの責務を勝手に実行しない**
7. **将来の拡張だけを理由に機能・抽象化・レイヤーを追加しない**
8. **後続工程が利用できる明確な形式で結果を報告する**
9. **問題がなければ、無理に変更や提案を作らない**

詳細な判断原則は`.claude/rules/project-principles.md`を正とする。

## フロントマター

各`SKILL.md`の先頭に、用途に応じたYAMLメタデータを定義する。

```yaml
---
name: skill-name
description: Skillの短い説明
argument-hint: "[必要な引数]"
disable-model-invocation: true
allowed-tools:
  - Read
  - Glob
  - Grep
disallowed-tools:
  - Write
  - Edit
  - NotebookEdit
  - Skill
---
```

- `disable-model-invocation: true`を設定し、手動実行のみとする。
- 使用しないツールを安易に許可しない。
- 読み取り専用Skillでは、`Write`と`Edit`を禁止する。
- `Bash`を許可する場合も、Skill本文で使用可能な用途を制限する。
- `Skill`ツールを禁止し、別Skillの自動実行を防ぐ。

## Skillの記述

各Skillには、責務に応じて次の内容を明記する。

- 目的
- 使用方法または入力
- 手順
- 承認が必要なタイミング
- 停止条件または禁止事項
- 出力または完了報告
- 関連するRules・Skill・ドキュメント

すべてのSkillへ同一の見出しを機械的に強制しない。短く明確に伝わる構成を優先する。

## Skill一覧

| Skill            | 呼び出し            | 責務                                                                                  |
| ---------------- | ------------------- | ------------------------------------------------------------------------------------- |
| requirements     | `/requirements`     | 【初回のみ】プロジェクト全体の大元となる要件を最初の1回だけ整理し、承認後にドキュメントを1件作成する |
| more-requirements | `/more-requirements` | 【初回のみ】`/requirements`が作成したドキュメントを実装着手可能な粒度まで詳細化する    |
| detail           | `/detail`           | 【初回のみ】Database・API・機能・構成・意思決定の設計ドキュメントを作成または更新する  |
| test-case        | `/test-case`        | 【初回のみ】要件・設計からテストケースを網羅的に切り出し、Codexレビュー合格後に`docs/test-cases/`へ作成する（planner担当） |
| make-docs        | `/make-docs`        | 【日常の入口】新機能・修正・改善・デザイン基盤方針の要望を、必要に応じて技術設計まで含めて1件のドキュメントに整理する |
| issue            | `/issue`            | 要件ドキュメントを最小限の縦割りIssueへ分割し、承認後に起票する                       |
| analyze          | `/analyze`          | Issue・仕様・既存コードを調査し、Codexレビューに合格した実装方針をIssueコメントへ記録する |
| implement        | `/implement`        | `develop`を最新化し、Issueブランチを作成して承認済み方針の範囲で初回実装する          |
| commit           | `/commit`           | 初回実装または追加修正を判定し、適切な単位と日本語メッセージでコミットする            |
| review           | `/review`           | 方針逸脱・不要コード・規約・品質・セキュリティを読み取り専用で監査する                |
| refactor         | `/refactor`         | 現在必要な最小限のリファクタリング候補だけを提案する                                  |
| deep-review      | `/deep-review`      | 実装の経緯を知らないreviewerエージェントが差分を厳格に監査し、妥当な指摘の修正・再レビューを最大2ラウンドで自動実行する |
| codex-review     | `/codex-review`     | Codexの独立レビュー・重大指摘の妥当性検証と修正を自動実行する（`/auto-dev`ではすべてのIssueで1ラウンド） |
| auto-plan        | `/auto-plan`        | 【初回のみ】`/requirements`〜`/issue`を続けて実行し、成果を報告したうえで止まらずに起票と全Issueの実装方針の作成まで行う |
| plan-review      | `/plan-review`      | 実装方針の案を、経緯を知らないreviewerエージェントが監査する（`/analyze`の中で、Codexの方針レビューの前に実行） |
| auto-dev         | `/auto-dev`         | 起票済みのIssueを実装順に、`/analyze`からマージまで人間の指示なしで全件実行する（1回の実行で、Issueごとに新しい会話を自動で起動する） |
| codex-doc-review | `/codex-doc-review` | 設計書・テストケース・実装方針の案をCodexで1ラウンドだけ独立レビューし、合格を承認の代わりにする（`/detail`・`/test-case`・`/analyze`から実行） |
| test-gen         | `/test-gen`         | 【実装がある程度完成した時点】テストケースをもとにテスト用ブランチでテストを作成・実行し、承認後にPRを作成する（developer担当） |
| pr               | `/pr`               | 作業ブランチをPushし、`develop`向けの通常Pull Requestを作成する                       |

## 開発フロー

### 初回チェーン（プロジェクト全体の大元要件・最初の1回だけ）

`/auto-plan`で、次の工程を続けて実行する。planner フェーズの成果（要件・設計・テストケース・Issue案）をまとめて報告したら、止まらずにdocsのPRをマージしてIssueを起票し、全Issueの実装方針を作る。以降は`/auto-dev`で進める（`.claude/skills/auto-plan/SKILL.md`）。

```text
/requirements（ベースカラーを必ず確認する）
↓
/more-requirements
↓
/detail（技術設計が不要な場合は省略）
↓
/test-case
↓
/issue の案 → 報告 → 起票（止まらない）
↓
/analyze（全Issueまとめて。/plan-review → /codex-doc-review 1回）
↓
/auto-dev
```

### 日常の開発フロー（新機能・修正・改善のたびに）

`/issue`の後は`/auto-dev`で、下の`/analyze`〜`/pr`を全Issue分自動実行する（`/auto-dev`を1回実行すると、Issueごとに新しい会話を自動で起動する。`/analyze`は開始時に未記録のIssueをまとめて1回、`/implement`以降はIssueごと）。個別のSkillを手動で実行してもよい。

`/requirements` → `/more-requirements` → `/detail` → `/test-case`は再実行しない。`/make-docs`が入口になる。

```text
/make-docs
↓
/issue
↓
/analyze
↓
/implement
↓
/commit
↓
/review
↓
必要に応じて /refactor
↓
/review・/refactor で修正がある場合は /commit
↓
/deep-review
↓
すべてのIssueで /codex-review（1ラウンド）
↓
/pr（PR作成とdevelopへのマージまで自動）
```

### テストの作成・実行（実装がある程度完成した時点）

```text
/test-gen
```

`/test-gen`はIssueごとには実行しない。実装がある程度完成した時点で人間が実行を決め、`/test-case`で作成した`docs/test-cases/`のテストケースをもとにテストを作成・実行する。見つかった不具合は修正せず報告し、`/make-docs`・`/issue`から修正の流れに乗せる。

### 初回コミット

`/implement`の直後に`/commit`を実行する。

初回実装では、新規・既存を問わず変更ファイルを1ファイルずつコミットする。

### レビュー後の修正

`/review`と`/refactor`はコードを変更しない。

指摘や提案を採用するかは人間が判断し、採用した内容だけを通常の指示で修正する。

`/review`・`/refactor`後に変更が発生した場合は、再度`/commit`を実行し、関連する修正をまとめてコミットする。

`/deep-review`では、実装の経緯を知らない`reviewer`エージェントが`checklists/`の観点で差分を監査し、リーダーが指摘の妥当性を検証して、妥当かつ承認済み方針の範囲内のものだけを`developer`に修正させてコミットする。

`/codex-review`では、Codexの重大指摘をClaude Codeが要件・設計・実際のコード・失敗シナリオと照合して妥当性を検証し、妥当かつ承認済み方針の範囲内のものだけを修正・コミットする。誤検知と判断した指摘は根拠を付けてCodexに再確認させ、判断が一致しない場合・判断不能・範囲外の場合は人間へ確認する。`注意`・`提案`は自動修正しない。

変更がなければ2回目の`/commit`は不要とする。

## Skill間の正本

各工程では、次の情報を正本として扱う。

| 工程      | 正本                                           |
| --------- | ---------------------------------------------- |
| 要件整理  | `docs/requirements/`または`docs/maintenance/`  |
| テストケース | 承認済み要件ドキュメント・設計ドキュメント |
| Issue分割 | 承認済み要件ドキュメント                       |
| 実装分析  | GitHub Issue・関連docs・既存コード             |
| 初回実装  | Issueコメントの`## 実装方針（承認済み）`       |
| レビュー  | Issue・承認済み実装方針・Git差分・Rules        |
| テスト    | `docs/test-cases/`のテストケース               |
| PR作成    | Issue・承認済み実装方針・コミット履歴・Git差分 |

要件、Issue、実装方針、設計ドキュメント、実装内容を矛盾させない。

## 人間の承認

次の処理は、人間のGOサインを得た場合だけ実行する。

- 要件ドキュメントの作成・更新
- `/test-gen`のコミット・Push・PR作成
- GitHub Issueの起票
- 初回実装
- レビュー・リファクタリング提案の反映

次の処理は、`/codex-doc-review`の合格を人間のGOサインの代わりとして実行する。人間へは、要件の決め方による判断（要判断）と、Codexと判断が一致しない場合だけ確認する。

- 設計ドキュメントの作成・更新（`/detail`）
- テストケースドキュメントの作成（`/test-case`）
- 実装方針のIssueコメント投稿（`/analyze`）

`/pr`によるPush・PR作成・`develop`へのマージは、`/deep-review`（`/codex-review`も）の合格後であれば人間の確認を必要としない。Release PR（`develop`→`main`）のマージは人間が行う。

レビュー後の修正内容は、自動的にすべて採用しない（`/deep-review`・`/codex-review`で妥当性を検証した指摘のみ例外）。

## 関連Rules

- プロジェクト共通方針：`.claude/rules/project-principles.md`
- Issue・ブランチ・コミット・PR：`.claude/rules/issue-workflow.md`
- Laravel：`.claude/rules/laravel.md`
- Blade / Tailwind CSS：`.claude/rules/blade-tailwind.md`
- Database：`.claude/rules/database.md`
- API：`.claude/rules/api.md`

テストの共通ルール（`.claude/rules/testing.md`）は、運用方針が確定するまで追加しない。
