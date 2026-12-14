import { NextResponse } from "next/server";
import type { NextRequest } from "next/server";
import {
  PATHNAME_HEADER,
  REDIRECT_PARAM,
  SESSION_COOKIE_NAME,
} from "@/constants/app";

const LOGIN_PATH = "/login";

/**
 * 認証の1層目（Next.js 16 では middleware が proxy に改名された）。
 * Cookie の有無だけを見て、なければ `/login?redirect=<元のパスとクエリ>` へ移す。
 * あわせて、layout・page が 401 のときの redirect 先に使うため、今のパスとクエリを渡す。
 */
export function proxy(request: NextRequest) {
  const { pathname, search } = request.nextUrl;
  const current = pathname + search;

  if (pathname !== LOGIN_PATH && !request.cookies.has(SESSION_COOKIE_NAME)) {
    const loginUrl = new URL(LOGIN_PATH, request.url);
    loginUrl.searchParams.set(REDIRECT_PARAM, current);
    return NextResponse.redirect(loginUrl);
  }

  const requestHeaders = new Headers(request.headers);
  requestHeaders.set(PATHNAME_HEADER, current);
  return NextResponse.next({ request: { headers: requestHeaders } });
}

export const config = {
  matcher: ["/((?!_next/static|_next/image|favicon.ico).*)"],
};
