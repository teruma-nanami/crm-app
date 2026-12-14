import { APP_ORIGIN, DEFAULT_REDIRECT_PATH } from "@/constants/app";

// バックスラッシュと制御文字（タブ・改行など）は、ブラウザが別の URL として解釈しうるため拒否する
const FORBIDDEN_CHARACTERS = /[\\\u0000-\u001f\u007f]/;

/**
 * ログイン後の遷移先を検証する。
 * アプリ内のパス（`/` で始まり `//` で始まらず、同じオリジンに解決されるもの）だけを返し、
 * それ以外は `/dashboard` にする。
 */
export function safeRedirect(redirect: string | null | undefined): string {
  if (
    !redirect ||
    FORBIDDEN_CHARACTERS.test(redirect) ||
    !redirect.startsWith("/") ||
    redirect.startsWith("//")
  ) {
    return DEFAULT_REDIRECT_PATH;
  }

  try {
    const url = new URL(redirect, APP_ORIGIN);
    // ドットセグメントの除去で先頭が `//` になる入力（`/a/..//evil.example` など）も、正規化後に拒否する
    if (
      url.origin !== APP_ORIGIN ||
      !url.pathname.startsWith("/") ||
      url.pathname.startsWith("//")
    ) {
      return DEFAULT_REDIRECT_PATH;
    }
    return url.pathname + url.search + url.hash;
  } catch {
    return DEFAULT_REDIRECT_PATH;
  }
}
