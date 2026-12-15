# Issue Workflow

このファイルは、Issue・ブランチ・コミット・Pull Requestの運用ルールを定める。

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

`/issue`の後は`/auto-dev`を実行し、`/analyze`から`develop`へのマージまでを自動実行する。`/auto-dev`を1回実行すると、Issueごとに新しい会話を自動で起動して全Issueをマージまで進める（`.claude/skills/auto-dev/SKILL.md`）。`/analyze`は、方針が未記録のIssueをまとめて作り、Codexレビューを1回だけ行う（`/auto-plan`では起票直後に全Issue分を作成する）。`/implement`以降はIssueごとに進める。`/auto-dev`の中では、`/review`・`/refactor`の指摘の採否をリーダーが判断し、実装・動作確認はdeveloperが行う。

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
/deep-review（reviewerエージェントの独立レビュー・指摘の修正・再レビューを自動実行）
↓
すべてのIssueで /codex-review（Codex独立レビュー。1ラウンド）
↓
/pr（PR作成とdevelopへのマージまで自動）
```

### テストの作成・実行（実装がある程度完成した時点）

```text
/test-gen
```

`/test-gen`はIssueごとには実行しない。実装がある程度完成した時点で人間が実行を決め、`/test-case`で作成した`docs/test-cases/`のテストケースをもとにテストを作成・実行する。見つかった不具合は修正せず報告し、`/make-docs`・`/issue`から修正の流れに乗せる。

`/requirements` → `/more-requirements` → `/detail` → `/test-case`はプロジェクト全体の大元要件を作る最初の1回だけ実行し、以降は再実行しない。個別の新機能・修正・改善の要件定義（技術設計を含む）は`/make-docs`から始める。

1回目の`/commit`では、初回実装を1ファイルずつコミットする。

`/review`・`/refactor`後に変更が発生した場合のみ、2回目の`/commit`を実行し、追加修正をまとめてコミットする。

`/deep-review`・`/codex-review`は、作業ツリーがコミット済みの状態で実行する。指摘のうち、妥当性を検証して承認済み方針の範囲内と判断したものに限り、各Skillがラウンドごとに修正を1コミットにまとめる。自動修正・自動コミットはこのループ内に限る。レビューが合格したら、人間の確認を待たずに`/pr`の手順でPRを作成する。

`/detail`・`/test-case`・`/analyze`の案は`/codex-doc-review`でCodexが1ラウンドだけレビューし、合格（またはR1の指摘を反映して確定した版）を人間の承認の代わりとする。`/analyze`の案は、その前に`/plan-review`でreviewerエージェントが独立レビューする。人間へは、要件の決め方による判断（要判断）と、Codexと判断が一致しない場合だけ確認する。

人間の承認が必要な工程を飛ばして進めない。

## Issue

- 実装作業はGitHub Issueを起点とする。
- Issueには目的・受け入れ条件・対象外・制約を記載する。
- 受け入れ条件は、完了したか明確に判定できる内容にする。
- Issueに記載されていない機能を追加しない。
- 範囲外の問題は、必要に応じて別Issueとして扱う。
- 依存するIssueがある場合は、本文に前提Issue番号を記載する。

## Issueのラベル

内容に応じて、以下の既存GitHubラベルから選択する。

| ラベル     | 用途                     |
| ---------- | ------------------------ |
| `feat`     | 新機能・画面・処理の追加 |
| `fix`      | 不具合修正               |
| `refactor` | 挙動を変えないコード整理 |
| `docs`     | ドキュメント変更         |
| `style`    | CSS・表示上の変更        |
| `chore`    | 設定・環境・CI・保守作業 |

起票時は`gh label list`で存在を確認する。上表の6ラベルが存在しない場合は、人間に確認せず`gh label create`で作成してから起票する。

上表以外のラベルは`--label`へ指定せず、新規作成もしない。

## 実装方針

実装前に`/analyze`を実行し、`/codex-doc-review`に合格した実装方針をIssueコメントへ記録する。複数のIssueの方針は、まとめて1回のCodexレビューにかける（`.claude/skills/analyze/SKILL.md`の「まとめて作る場合」）。

```markdown
## 実装方針（承認済み）
```

`/implement`は、このコメントを実装範囲の正本として扱う。

承認済み実装方針が存在しない場合は、実装へ進まない。

## ブランチ

基準ブランチは`develop`とする。

Issue用ブランチは、最新の`develop`から作成する。

基本形式:

```text
<種類>/#<Issue番号>-<短いkebab-case>
```

例:

```text
feat/#12-contact-form
```

主な種類:

| 種類       | 用途                 |
| ---------- | -------------------- |
| `feat`     | 新機能               |
| `fix`      | 不具合修正           |
| `refactor` | 挙動を変えない整理   |
| `docs`     | ドキュメント変更     |
| `style`    | 表示・CSS変更        |
| `chore`    | 設定・環境・保守作業 |

ブランチ名には`#`などの特殊文字が含まれるため、Gitコマンドで使用する際は必ず引用符で囲む。

```bash
git switch -c "feat/#12-contact-form"
git switch "feat/#12-contact-form"
git push -u origin "feat/#12-contact-form"
```

シェルによる意図しない解釈を避けるため、引用符を省略しない。

ブランチ作成前に、次を確認する。

- 作業ツリーに未コミット変更がない
- `develop`が存在する
- `git pull --ff-only origin develop`で最新化できる
- 同名ブランチが存在しない

未コミット変更を勝手にstash・破棄・コミットしない。

### ドキュメント作成用ブランチ（例外）

`/make-docs`によるドキュメント作成・更新は、Issueが存在する前に行うため、Issue番号を持たない専用ブランチを使う。

形式:

```text
docs/<内容の kebab-case>
```

作成前に、次を確認する。

- 作業ツリーに未コミット変更がない
- `git pull --ff-only origin develop`で`develop`を最新化できる
- 同名ブランチが存在しない

`develop`から作成し、単独のPull Requestで`develop`へマージする。`/issue`は、このPRがマージされた後の最新`develop`を対象に実行する。

### テスト用ブランチ（例外）

`/test-gen`によるテストの作成は、特定のIssueに紐づかないため、Issue番号を持たない専用ブランチを使う。

形式:

```text
test/<内容の kebab-case>
```

作成前の確認事項は、ドキュメント作成用ブランチと同じとする。`develop`から作成し、単独のPull Requestで`develop`へマージする。

## コミット

コミットメッセージは、接頭辞付きの日本語とする。

```text
feat: お問い合わせ画面を追加
fix: 入力値の検証処理を修正
refactor: 条件分岐を整理
```

### 初回実装

`/implement`の完了後、レビュー前に`/commit`を実行する。

`develop`からの追加コミットがない場合は、新規作成・既存変更を問わず、変更したファイルを1ファイルずつコミットする。

原則として、1ファイルにつき1コミットとする。

### 追加修正

`/review`、`/refactor`後に変更が発生した場合は、再度`/commit`を実行する（`/deep-review`・`/codex-review`内の修正は各Skillがコミットする）。

初回実装のコミットが存在する場合は、関連する未コミット変更をまとめて1コミットにする。

変更がない場合、2回目の`/commit`は実行しない。

無関係な変更が混在している場合は、自動的にまとめず停止する。

### 禁止事項

- `git add .`
- `git add -A`
- `--no-verify`
- `--amend`
- 既存コミットのrebase・reset・squash
- `main`または`develop`への直接コミット

## レビュー

初回実装をコミットした後に`/review`を実行する。

レビューでは、次を確認する。

- Issueと承認済み実装方針との一致
- スコープ外の変更
- 不要なファイルや抽象化
- プロジェクト規約との整合性
- セキュリティ上の問題
- コード品質

レビューはコードを自動修正しない。

必要な修正は、人間の判断後に行う。`/auto-dev`の中では、リーダーが同Skillの「指摘の採否」の基準で判断する。

## リファクタリング

`/refactor`は必要な場合のみ実行する。

- 挙動を変更しない
- 現在のIssueと変更差分の範囲に限定する
- 将来の拡張だけを理由に提案しない
- 人間が採用した提案だけを反映する（`/auto-dev`の中では、リーダーが同Skillの「指摘の採否」の基準で採用する）

必要な改善がない場合は、変更しない。

## Pull Request

すべてのレビューと必要な追加コミットが完了した後、`/pr`を実行する。

作業ブランチをPushし、`develop`向けの通常Pull Requestを作成する。

```text
head: feat/#12-contact-form
base: develop
```

Draft PRは使用しない。

PR本文には、次を含める。

- Issueの概要
- 主な実装内容
- 承認済み方針との差異
- PR対象外
- 受け入れ条件
- 実施済み・未実施の確認内容
- `Closes #<Issue番号>`

実施していないテストや確認を完了済みとして記載しない。

## マージ

タスクブランチのPRは、`/deep-review`（`/codex-review`も）の合格後に`/pr`がSquash and mergeで`develop`へマージする。人間の確認は不要とする。

`develop`をGitHubのデフォルトブランチとし、PR本文の`Closes #<Issue番号>`によってマージ時にIssueを自動クローズする。

AIが自動でマージしてよいのは、`/pr`によるタスクブランチから`develop`へのマージと、`/auto-plan`で成果を報告した後のdocsブランチから`develop`へのマージだけとする。`develop`から`main`へのRelease PRは人間がマージする。

## 禁止事項

- Issueなしで実装を開始しない
- 承認済み実装方針なしで実装しない
- 初回コミット前にレビュー工程へ進まない
- Issueの範囲外を同じブランチへ混在させない
- 人間の確認なしに破壊的なGit操作を行わない
- `main`へ直接実装・コミット・PR作成を行わない
- `/pr`・`/auto-plan`（成果の報告後）以外でPRを自動マージしない。Release PR（`develop`→`main`）を自動マージしない
