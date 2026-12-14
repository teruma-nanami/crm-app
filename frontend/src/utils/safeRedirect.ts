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
    if (url.origin !== APP_ORIGIN) {
      return DEFAULT_REDIRECT_PATH;
    }
    return url.pathname + url.search + url.hash;
  } catch {
    return DEFAULT_REDIRECT_PATH;
  }
}
