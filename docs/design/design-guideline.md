# デザイン方針

## 目的・背景

- デザインの指定がないと、各 Issue は「受け入れ条件を満たす最小限の UI」で作られ、素朴な見た目のまま固定される。
- そこで、全画面が最初から整って見えるための基準を、テンプレートとして持っておく。
- 目指すのは「余白がたっぷりあり、要素が揃っていて、今どきの Web サービスに見える」水準。凝った装飾やアニメーションは求めない。

## 利用者

- すべての画面（`/implement` で UI を作る developer、`/review` で確認するリーダー）

## 基本の考え方

1. **余白を惜しまない**：詰めて並べるより、余白で区切る。迷ったら一段広い余白を選ぶ。
2. **揃える**：中央揃えか左揃えかを画面ごとに決め、要素の端を揃える。ボタンの中の文字やアイコンは必ず上下左右の中央に置く。
3. **1 画面に主役は 1 つ**：主ボタン（`primary` の塗り）は 1 画面に 1 つまで。他は副ボタンかリンクにする。
4. **面で分ける**：内容はカード（白い面）に載せ、背景（薄い灰色）から浮かせる。
5. **アイコンを添える**：見出し・ボタン・空の状態・エラーには、意味の合うアイコンを添える。

## ベースカラー

`/requirements`（または `/auto-plan`）で人間に必ず確認し、ここへ記入する。未記入のまま実装へ進まない。

| 項目 | 値 |
| --- | --- |
| ベースカラー | インディゴ（落ち着いた青紫） |
| Tailwind のパレット名 | `indigo` |

- ベースカラーは Tailwind の既定パレット（`indigo`・`emerald`・`sky`・`rose`・`violet`・`amber` など）から選ぶ。独自の色コードは使わない。
- `globals.css` の `@theme inline` で、選んだパレットを `primary` という名前に割り当てる。画面のコードではパレット名を直接書かず、`primary-600` のように書く。

```css
@import "tailwindcss";

@theme inline {
  --color-primary-50: var(--color-indigo-50);
  --color-primary-100: var(--color-indigo-100);
  --color-primary-200: var(--color-indigo-200);
  --color-primary-500: var(--color-indigo-500);
  --color-primary-600: var(--color-indigo-600);
  --color-primary-700: var(--color-indigo-700);
  --font-sans: var(--font-noto-sans-jp), ui-sans-serif, system-ui, sans-serif;
}
```

## 配色

| 用途 | クラス |
| --- | --- |
| ページの背景 | `bg-zinc-50` |
| カード・入力欄・ダイアログの背景 | `bg-white` |
| 本文 | `text-zinc-900` |
| 補足・ラベル | `text-zinc-500` |
| 枠線・区切り線 | `border-zinc-200` |
| 主ボタン・リンク・選択中 | `primary-600`（ホバーは `primary-700`） |
| 選択中の背景・バッジ・アイコンの下地 | `bg-primary-50 text-primary-600` |
| エラー | `text-red-600`・`border-red-500`・`bg-red-50` |
| 成功 | `text-emerald-600`・`bg-emerald-50` |
| 注意 | `text-amber-700`・`bg-amber-50` |

- 無彩色は `zinc` に統一する（`gray`・`slate` と混ぜない）。
- 色だけで状態を伝えず、文言やアイコンを添える。

## 文字

- フォントは `next/font/google` の `Noto Sans JP` を使い、`--font-noto-sans-jp` として `<html>` に設定する。
- 本文は `text-sm leading-relaxed`（説明文は `text-zinc-500`）。

| 用途 | クラス |
| --- | --- |
| ページ見出し | `text-2xl font-bold tracking-tight sm:text-3xl` |
| ページの説明 | `mt-2 text-sm text-zinc-500` |
| セクション見出し | `text-lg font-semibold` |
| カードの見出し | `text-base font-semibold` |
| 大きな数字（合計など） | `text-3xl font-bold tracking-tight tabular-nums` |
| 金額・件数・日付 | `tabular-nums` |

## 余白

| 場所 | クラス |
| --- | --- |
| ページの上下 | `py-10 sm:py-14` |
| ページ見出しと本文の間 | `mb-8` |
| セクション同士の間 | `space-y-10` |
| カードの内側 | `p-6 sm:p-8` |
| カード同士の間 | `gap-4 sm:gap-6` |
| フォームの項目同士の間 | `space-y-5` |
| ラベルと入力欄の間 | `space-y-1.5` |
| ボタン同士の間 | `gap-3` |

- 余白は 4 の倍数だけを使う。上の表にない場所も、近い用途に合わせる。

## レイアウト

### 全体

- **ヘッダー**：`sticky top-0 z-10 h-16 border-b border-zinc-200 bg-white/80 backdrop-blur`。中身は `mx-auto flex h-full max-w-5xl items-center justify-between px-4 sm:px-6`。
  - 左にアプリ名（`primary-600` の角丸の四角にアイコンを入れたロゴ＋`font-semibold`）、右にナビゲーションとユーザーのメニュー。
- **本文**：`mx-auto max-w-5xl px-4 sm:px-6 py-10 sm:py-14`。
- モバイル（375px）で横スクロールが出ないこと。

### 画面の型

画面は次の型のどれかに当てはめる。

**A. 認証・単一操作の画面**（ログイン・会員登録・パスワード再設定・完了画面）

- 画面の上下左右の中央にカードを置く：`flex min-h-screen items-center justify-center px-4 py-12`。
- カードは `w-full max-w-md`。カードの上に、中央揃えでロゴ・見出し・説明を置く（`text-center`、ロゴと見出しの間は `mt-6`）。
- ボタンはカードの幅いっぱい（`w-full`）。補足のリンクはカードの下に中央揃え（`mt-6 text-center text-sm`）。
- 完了画面は、丸いアイコン（`mx-auto flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-600`）、見出し、説明、ボタンをすべて中央揃えにする。

**B. 一覧・ダッシュボードの画面**

- 上にページ見出しの行：`flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between`。左に見出しと説明、右に主ボタン。
- 合計などの要約は、見出しの下に要約カードを並べる（`grid gap-4 sm:grid-cols-3`）。要約カードは小さなラベル → 大きな数字 → 補足の順に縦に並べる。
- 一覧は、項目が少なければカードのグリッド（`grid gap-4 sm:grid-cols-2 lg:grid-cols-3`）、比べる列が多ければカードに入れた表にする。
- クリックできるカードは `transition hover:border-primary-200 hover:shadow-md` で反応させる。

**C. 入力・詳細・設定の画面**

- 本文の幅を絞る：`mx-auto max-w-2xl`。見出しは左揃え。
- 入力欄はカードに入れ、関連する項目ごとにセクションを分ける（セクションの間は `border-t border-zinc-200 pt-6`）。
- ボタンはカードの下端に置く：`flex flex-col-reverse gap-3 sm:flex-row sm:justify-end`。モバイルでは幅いっぱい、PC では右寄せで、主ボタンを右端にする。

## 部品

ボタン・入力欄・カード・バッジは、最初に画面を作る Issue で `components/elements/` に作り、以降の画面では作り直さず使い回す。

### ボタン

共通：`inline-flex items-center justify-center gap-2 rounded-lg text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500 disabled:pointer-events-none disabled:opacity-50`

| 種類 | 追加のクラス |
| --- | --- |
| 主ボタン | `bg-primary-600 text-white shadow-sm hover:bg-primary-700` |
| 副ボタン | `border border-zinc-300 bg-white text-zinc-700 shadow-sm hover:bg-zinc-50` |
| 削除ボタン | `bg-red-600 text-white shadow-sm hover:bg-red-700` |
| 文字だけのボタン | `text-zinc-600 hover:bg-zinc-100` |

| 大きさ | クラス |
| --- | --- |
| 標準 | `h-10 px-4` |
| 大（認証画面・空の状態の主ボタン） | `h-11 px-6` |
| アイコンだけ | `size-9`（`aria-label` を付ける） |

- 送信中は、文言の左に回転するアイコンを出し、ボタンを無効にする。

### 入力欄

- 入力欄：`h-10 w-full rounded-lg border border-zinc-300 bg-white px-3 text-sm shadow-sm placeholder:text-zinc-400 focus:border-primary-500 focus:outline-none focus:ring-4 focus:ring-primary-500/10`
- ラベル：`text-sm font-medium text-zinc-700`。必須の項目は、ラベルの後ろに `text-red-600` の「*」と「必須」の読み上げ文言を付ける。
- 補足：入力欄の下に `text-xs text-zinc-500`。
- エラー：入力欄を `border-red-500 focus:ring-red-500/10` にし、下に小さなアイコン＋`text-xs text-red-600` で表示する。

### カード

- `rounded-2xl border border-zinc-200 bg-white shadow-sm`（内側の余白は「余白」の表に従う）。
- カードに見出しを付ける場合は、見出しの行を `flex items-center justify-between` にし、右に操作のリンクやボタンを置く。

### バッジ

- `inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium`
- 状態に合わせて `bg-primary-50 text-primary-700`・`bg-emerald-50 text-emerald-700`・`bg-zinc-100 text-zinc-600` などを使う。

### アイコン

- `lucide-react` を使う（このテンプレートで採用済みのライブラリとして扱う）。
- 大きさは、ボタン・本文の中では `size-4`、空の状態などの見せる場所では `size-6`。
- 装飾のアイコンには `aria-hidden="true"` を付ける。

### ダイアログ・メニュー

- Radix UI を使う。
- ダイアログ：背景を `bg-zinc-900/40 backdrop-blur-sm` で暗くし、`max-w-md rounded-2xl bg-white p-6 shadow-xl` を画面の中央に置く。ボタンは下端に右寄せ。
- 削除の確認は、赤い丸いアイコン・見出し・説明・「キャンセル」「削除する」の順に並べる。

### 通知（トースト）

- 保存・削除などの成功は、画面の右下（モバイルでは下の中央）に短く出し、数秒で消す。
- `rounded-xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-lg`、左に成功のアイコン。

## 状態の表示

- **データが 0 件**：カードの中で、すべて中央揃えにする（`flex flex-col items-center py-16 text-center`）。
  - 丸いアイコン（`flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary-600`）
  - 見出し（`mt-4 text-base font-semibold`）
  - 説明（`mt-1 max-w-sm text-sm text-zinc-500`）
  - 最初の操作の主ボタン（`mt-6`）
- **読み込み中**：表示する形に合わせた灰色の枠（`animate-pulse rounded-lg bg-zinc-100`）を出す。画面全体を回転アイコンだけにしない。
- **エラー**：入力のエラーは対象の近くに出す。画面全体の失敗は、カードの上部に `flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700`（左にアイコン、右に「再試行」）で出す。

## 確認の観点（`/review` で見ること）

- 画面が「画面の型」のどれかに沿っているか
- ボタンの中の文字・アイコンが中央に揃っているか、ボタンの高さが揃っているか
- 主ボタンが 1 画面に 1 つまでか
- 余白が「余白」の表に沿っているか（詰まりすぎていないか）
- 0 件・読み込み中・エラーの表示があるか
- 375px で横スクロールや文字の切れがないか
- パレット名（`indigo-600` など）を直接書いていないか

## 対象外

- ダークモード
- 要件にないアニメーション（`transition-colors`・`transition` によるホバーの変化と、読み込み中の `animate-pulse`・回転アイコンを除く）
- 独自のイラスト・写真の作成

## 制約

- ライブラリは Tailwind CSS・Radix UI・`next/font`・`lucide-react` の範囲で作る。これ以外は人間の承認なしに追加しない。
- この方針と異なる見た目にする場合は、要件ドキュメントか Issue に理由を書く。
