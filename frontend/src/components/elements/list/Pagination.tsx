"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import Link from "next/link";
import { useListQuery } from "@/components/elements/list/useListQuery";
import type { PaginationMeta } from "@/components/elements/list/types";
import { cn } from "@/utils/cn";

type PaginationProps = {
  meta: PaginationMeta;
};

const LINK_CLASS =
  "inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-zinc-300 bg-white px-4 text-sm font-medium text-zinc-700 shadow-sm transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500";

const DISABLED_CLASS =
  "inline-flex h-10 items-center justify-center gap-1 rounded-lg border border-zinc-200 bg-white px-4 text-sm font-medium text-zinc-400 opacity-50";

/** ページ送り（前へ・次へ）。リンクなのでブラウザの戻る・共有でも同じページを開ける */
export function Pagination({ meta }: PaginationProps) {
  const { hrefForPage } = useListQuery();

  if (meta.last_page <= 1) {
    return (
      <p className="text-sm text-zinc-500 tabular-nums">全{meta.total}件</p>
    );
  }

  const hasPrevious = meta.current_page > 1;
  const hasNext = meta.current_page < meta.last_page;

  return (
    <nav
      aria-label="ページ送り"
      className="flex flex-col items-center justify-between gap-4 sm:flex-row"
    >
      <p className="text-sm text-zinc-500 tabular-nums">
        全{meta.total}件（{meta.current_page} / {meta.last_page}ページ）
      </p>
      <div className="flex gap-3">
        {hasPrevious ? (
          <Link
            href={hrefForPage(meta.current_page - 1)}
            className={LINK_CLASS}
          >
            <ChevronLeft aria-hidden="true" className="size-4" />
            前へ
          </Link>
        ) : (
          <span aria-disabled="true" className={cn(DISABLED_CLASS)}>
            <ChevronLeft aria-hidden="true" className="size-4" />
            前へ
          </span>
        )}
        {hasNext ? (
          <Link
            href={hrefForPage(meta.current_page + 1)}
            className={LINK_CLASS}
          >
            次へ
            <ChevronRight aria-hidden="true" className="size-4" />
          </Link>
        ) : (
          <span aria-disabled="true" className={cn(DISABLED_CLASS)}>
            次へ
            <ChevronRight aria-hidden="true" className="size-4" />
          </span>
        )}
      </div>
    </nav>
  );
}
