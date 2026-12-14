"use client";

import { usePathname, useSearchParams } from "next/navigation";
import Link from "next/link";
import { cn } from "@/utils/cn";

const VIEWS = [
  { key: "table", label: "表" },
  { key: "board", label: "ボード" },
] as const;

type DealViewSwitchProps = {
  current: "table" | "board";
};

/** 表・ボードの切り替え。URL の `view` を変え、検索・絞り込みは引き継ぐ（ページ・並び順は除く） */
export function DealViewSwitch({ current }: DealViewSwitchProps) {
  const pathname = usePathname();
  const searchParams = useSearchParams();

  function hrefFor(view: string): string {
    const next = new URLSearchParams(searchParams.toString());
    next.delete("page");
    next.delete("sort");
    if (view === "board") {
      // ボードで使わない絞り込みは外す
      next.delete("stage");
      next.delete("include_archived");
    }
    next.set("view", view);
    return `${pathname}?${next.toString()}`;
  }

  return (
    <nav aria-label="表示の切り替え" className="inline-flex gap-1">
      {VIEWS.map((view) => (
        <Link
          key={view.key}
          href={hrefFor(view.key)}
          aria-current={view.key === current ? "page" : undefined}
          className={cn(
            "inline-flex h-10 items-center rounded-lg px-4 text-sm font-medium",
            view.key === current
              ? "bg-primary-600 text-white"
              : "border border-zinc-300 bg-white text-zinc-700 hover:bg-zinc-50",
          )}
        >
          {view.label}
        </Link>
      ))}
    </nav>
  );
}
