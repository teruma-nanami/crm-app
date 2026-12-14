---
name: test-gen
description: 実装がある程度完成した時点で、docs/test-cases/のテストケースをもとにテスト用ブランチでテストコードを作成・実行し、結果を報告する。承認後にコミット・Push・PR作成まで行う。
argument-hint: "[テストケースドキュメントのパス]"
disable-model-invocation: true
allowed-tools:
  - Read
  - Glob
  - Grep
  - Bash
  - Agent
disallowed-tools:
  - Write
  - Edit
  - NotebookEdit
  - Skill
---

# test-gen

## 目的

実装がある程度完成した時点で、`/test-case`で作成したテストケースドキュメントのうち、確認方法が`自動`のケースをテストコードにして実行する。

Issueごとには実行しない。実行するタイミングは人間が決める。

テストで見つかった実装の不具合は修正せず、一覧にして報告する。修正は別途Issueなどで行う。

## 担当エージェント

このSkillはリーダー（メインのClaude Code）が実行し、テストコードの作成と実行を`developer`エージェントへ依頼する。

- リーダー：テスト用ブランチの作成（手順1〜2）、結果の人間への報告とGOサインの取得（手順5）、承認後のコミット・Push・Pull Request作成（手順6）
- `developer`：実装済み範囲の確認、テストコードの作成と実行（手順3〜4）

`developer`へ依頼するときは、テストケースドキュメントのパス、このSkillの「修正してよい範囲」「コマンドの制限」を渡す。コミット・Push・Pull Request作成は行わないよう指示する。

## 使用方法

```text
/test-gen docs/test-cases/contact-form.md
```

## 手順

1. 指定されたテストケースドキュメントを読む。存在しない場合は停止する。

2. 作業ツリーに未コミットの変更がないことを確認し、`develop`を最新化してテスト用ブランチを作成する。

   ```bash
   git status --short
   git fetch origin
   git switch develop
   git pull --ff-only origin develop
   git switch -c "test/<内容の kebab-case>"
   ```

   未コミットの変更がある場合、fast-forwardで更新できない場合、同名ブランチが存在する場合は停止する。

3. 確認方法が`自動`のケースのうち、対象の機能が実装済みのものを特定する。未実装の機能のケースはテストコードにせず、「未実装のため未作成」として報告する。

4. 実装済みのケースを、既存テストの配置・命名・書き方に合わせてテストコードにし、実行する。テストメソッド名またはコメントに、対応するテストケースIDを残す。
   - バックエンド：`make test`
   - フロントエンドのテストやチェックがある場合：`make lint`、`make typecheck`

5. 結果を人間へ報告し、コミット・Push・Pull Request作成のGOサインを待つ。

6. GOサインを得た場合のみ、作成したテストファイルだけをステージしてコミットし、Pushして`develop`向けのPull Requestを作成する。

   ```bash
   git add -- '<テストファイルのパス>'
   git commit -m 'test: <日本語の内容>'
   git push -u origin "test/<内容の kebab-case>"
   gh pr create --base develop --head "test/<内容の kebab-case>" \
     --title "test: <日本語のタイトル>" --body-file -
   ```

   PR本文には、テスト結果と見つかった不具合の一覧をそのまま記載する。Draft PRは使用しない。

## 修正してよい範囲

- テストコードの誤りは修正して再実行してよい。
- 実装コードは変更しない。テストが実装の不具合で失敗した場合は、修正せず不具合として報告する。
- テストを通すために、テストケースの期待結果を変えたり、テストを削除・スキップしたりしない。

## コマンドの制限

テストの実行に必要なコマンドだけを使用する。

テストが開発用データベースを変更する設定になっている場合は、実行せず停止して報告する。

`make fresh`、`make migrate`、`make seed`、`php artisan migrate`などデータベースの状態を変更するコマンドは実行しない。

## 禁止事項

- 実装コードの変更
- テストケースドキュメントの変更（変更が必要な場合は人間へ報告する）
- 人間の承認前のコミット・Push・Pull Request作成
- `main`・`develop`への直接コミット
- PRの自動マージ

## 出力形式

### ステータス

`PASSED`（すべて成功）、`FAILED`（失敗あり）、`STOPPED`（途中で停止）のいずれか1つ。

### テスト結果

- 実行したコマンドと結果（失敗はそのまま記載する）
- テストケースIDごとの合否

### 見つかった不具合

失敗したテストケースID、期待結果、実際の結果、原因と思われる箇所。該当しない場合は「なし」と記載する。

### 未作成のケース

未実装のため作成しなかったケースと、確認方法が`手動`のケース。

### 変更ファイル

作成したテストファイル。

### 次の工程

- コミット・Push・PR作成へのGOサインを求める
- 見つかった不具合は、`/make-docs`や`/issue`で修正の流れに乗せるよう案内する

## 参照

- `.claude/skills/test-case/SKILL.md`
- `.claude/rules/project-principles.md`
- `.claude/rules/issue-workflow.md`
- `.claude/rules/testing.md`
- `docs/test-cases/`
