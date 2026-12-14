"use client";

import { usePathname, useRouter, useSearchParams } from "next/navigation";
import { useCallback } from "react";
import { withQuery } from "@/utils/listQuery";

/**
 * 一覧の検索・絞り込み・並び替え・ページを URL のクエリと同期する。
 * 呼び出すコンポーネントは `<Suspense>` の中に置く（`useSearchParams` を使うため）。
 */
export function useListQuery() {
  const router = useRouter();
  const pathname = usePathname();
  const searchParams = useSearchParams();

  const get = useCallback(
    (key: string): string => searchParams.get(key) ?? "",
    [searchParams],
  );

  /** 指定したキーを変える（`null` か空文字で消す）。条件が変わるため、ページは1へ戻す */
  const update = useCallback(
    (changes: Record<string, string | null>) => {
      const next = new URLSearchParams(searchParams.toString());
      for (const [key, value] of Object.entries(changes)) {
        if (value === null || value === "") {
          next.delete(key);
        } else {
          next.set(key, value);
        }
      }
      next.delete("page");
      router.push(withQuery(pathname, next.toString()));
    },
    [pathname, router, searchParams],
  );

  /** 指定のページへのリンク先 */
  const hrefForPage = useCallback(
    (page: number): string => {
      const next = new URLSearchParams(searchParams.toString());
      if (page > 1) {
        next.set("page", String(page));
      } else {
        next.delete("page");
      }
      return withQuery(pathname, next.toString());
    },
    [pathname, searchParams],
  );

  return { get, update, hrefForPage };
}
