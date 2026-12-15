import { DEFAULT_REDIRECT_PATH, REDIRECT_PARAM } from "@/constants/app";
import { toApiError } from "@/lib/errors";

const API_BASE_URL = process.env.NEXT_PUBLIC_API_URL ?? "";
const CSRF_COOKIE_PATH = "/sanctum/csrf-cookie";
const XSRF_COOKIE_NAME = "XSRF-TOKEN";
const UNAUTHORIZED = 401;

type HttpMethod = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

type HttpOptions = {
  method?: HttpMethod;
  body?: unknown;
  /** 成功した応答の読み方。ファイルのダウンロードでは `blob`（既定は JSON） */
  responseType?: "json" | "blob";
};

function readXsrfToken(): string {
  const prefix = `${XSRF_COOKIE_NAME}=`;
  const entry = document.cookie
    .split("; ")
    .find((cookie) => cookie.startsWith(prefix));

  return entry ? decodeURIComponent(entry.slice(prefix.length)) : "";
}

async function fetchCsrfCookie(): Promise<void> {
  await fetch(`${API_BASE_URL}${CSRF_COOKIE_PATH}`, {
    credentials: "include",
    headers: { Accept: "application/json" },
  });
}

/**
 * ブラウザから API を呼ぶ（Sanctum の SPA 認証）。
 * 更新系は先に CSRF の Cookie を取り、`X-XSRF-TOKEN` を付ける。
 * 401 はログイン画面へ移す。それ以外の失敗は `ApiError` を投げる。
 * `responseType: "blob"` のときは、成功した応答を `Blob` で返す。
 */
export async function http<T>(
  path: string,
  { method = "GET", body, responseType = "json" }: HttpOptions = {},
): Promise<T> {
  const headers: Record<string, string> = { Accept: "application/json" };

  if (method !== "GET") {
    await fetchCsrfCookie();
    headers["X-XSRF-TOKEN"] = readXsrfToken();
  }
  if (body !== undefined) {
    headers["Content-Type"] = "application/json";
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    headers,
    credentials: "include",
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  if (
    response.status === UNAUTHORIZED &&
    window.location.pathname !== "/login"
  ) {
    const current = window.location.pathname + window.location.search;
    const target = current === "/" ? DEFAULT_REDIRECT_PATH : current;
    // 画面の状態を捨てるため、ルーターを使わず全体を読み込み直す
    // eslint-disable-next-line @next/next/no-location-assign-relative-destination
    window.location.href = `/login?${REDIRECT_PARAM}=${encodeURIComponent(target)}`;
  }

  if (!response.ok) {
    throw await toApiError(response);
  }
  if (response.status === 204) {
    return undefined as T;
  }

  if (responseType === "blob") {
    return (await response.blob()) as T;
  }

  // 呼び出し側が型 T を指定する（API 仕様どおりの形を前提にする）
  return (await response.json()) as T;
}
