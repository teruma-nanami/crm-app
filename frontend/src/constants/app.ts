/** フロントエンドのオリジン（ADR 1。Sanctum がステートフルなリクエストと判定するために Origin・Referer へ付ける） */
export const APP_ORIGIN = "http://localhost:3000";

/** ログイン後の既定の遷移先 */
export const DEFAULT_REDIRECT_PATH = "/dashboard";

/** 未認証時にログイン画面へ移す際、元のパスを入れるクエリ名 */
export const REDIRECT_PARAM = "redirect";

/** Laravel のセッション Cookie 名 */
export const SESSION_COOKIE_NAME = "laravel_session";

/** proxy が現在のパスとクエリを渡すリクエストヘッダー名 */
export const PATHNAME_HEADER = "x-pathname";
