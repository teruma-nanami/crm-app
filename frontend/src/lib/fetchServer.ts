import { cookies, headers } from "next/headers";
import { redirect } from "next/navigation";
import {
  APP_ORIGIN,
  DEFAULT_REDIRECT_PATH,
  PATHNAME_HEADER,
  REDIRECT_PARAM,
} from "@/constants/app";
import { toApiError } from "@/lib/errors";

const API_INTERNAL_URL = process.env.API_INTERNAL_URL ?? "";
const UNAUTHORIZED = 401;

type FetchServerOptions = {
  /** false にすると 401 でも移動せず `null` を返す（ログイン画面用） */
  redirectOnUnauthorized?: boolean;
};

/**
 * Server Component から API を GET する。
 * ブラウザから届いた Cookie を転送し、401 は `/login?redirect=<元のパス>` へ移す。
 * `cookies()`・`headers()` を読むため、呼び出し側は `<Suspense>` の中に置く。
 */
export async function fetchServer<T>(path: string): Promise<T>;
export async function fetchServer<T>(
  path: string,
  options: { redirectOnUnauthorized: false },
): Promise<T | null>;
export async function fetchServer<T>(
  path: string,
  { redirectOnUnauthorized = true }: FetchServerOptions = {},
): Promise<T | null> {
  const cookieStore = await cookies();
  const headerStore = await headers();

  const response = await fetch(`${API_INTERNAL_URL}${path}`, {
    headers: {
      Accept: "application/json",
      Cookie: cookieStore.toString(),
      Origin: APP_ORIGIN,
      Referer: `${APP_ORIGIN}/`,
    },
    cache: "no-store",
  });

  if (response.status === UNAUTHORIZED) {
    if (!redirectOnUnauthorized) {
      return null;
    }
    const current = headerStore.get(PATHNAME_HEADER) ?? DEFAULT_REDIRECT_PATH;
    redirect(`/login?${REDIRECT_PARAM}=${encodeURIComponent(current)}`);
  }
  if (!response.ok) {
    throw await toApiError(response);
  }

  // 呼び出し側が型 T を指定する（API 仕様どおりの形を前提にする）
  return (await response.json()) as T;
}
