"use client";

import { ArrowDown, ArrowUp, ChevronsUpDown } from "lucide-react";
import type { ReactNode } from "react";
import { useListQuery } from "@/components/elements/list/useListQuery";
import { cn } from "@/utils/cn";

export type Column<T> = {
  key: string;
  header: string;
  /** 指定すると、列見出しで並び替えられる（API の `sort` の値） */
  sortKey?: string;
  /** カード表示（md 未満）で見出しとして使う列 */
  primary?: boolean;
  cell: (row: T) => ReactNode;
};

type DataTableProps<T> = {
  columns: Column<T>[];
  rows: T[];
  getRowKey: (row: T) => string;
  /** 表の読み上げ用の名前 */
  caption: string;
  /** 0件のときに表の代わりに出す表示 */
  emptyState: ReactNode;
  /** 行の強調など、行ごとに足すクラス（表の行・カードの両方に付く） */
  rowClassName?: (row: T) => string | undefined;
};

type SortDirection = "ascending" | "descending" | "none";

function directionOf(sort: string, sortKey: string): SortDirection {
  if (sort === sortKey) {
    return "ascending";
  }
  if (sort === `-${sortKey}`) {
    return "descending";
  }
  return "none";
}

/** 並び替えの次の値：昇順 → 降順 → 解除 */
function nextSort(direction: SortDirection, sortKey: string): string | null {
  if (direction === "none") {
    return sortKey;
  }
  return direction === "ascending" ? `-${sortKey}` : null;
}

/**
 * 一覧の表。列見出しで並び替え、md 未満は1行を1枚のカードにして表示する。
 * 並び替えは URL の `sort` と同期する。
 */
export function DataTable<T>({
  columns,
  rows,
  getRowKey,
  caption,
  emptyState,
  rowClassName,
}: DataTableProps<T>) {
  const { get, update } = useListQuery();
  const sort = get("sort");

  if (rows.length === 0) {
    return (
      <div className="rounded-2xl border border-zinc-200 bg-white shadow-sm">
        {emptyState}
      </div>
    );
  }

  const primary = columns.find((column) => column.primary) ?? columns[0];
  const secondary = columns.filter((column) => column !== primary);

  return (
    <>
      <div className="hidden overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm md:block">
        <table className="w-full text-left text-sm">
          <caption className="sr-only">{caption}</caption>
          <thead className="border-b border-zinc-200 text-zinc-500">
            <tr>
              {columns.map((column) => {
                const direction = column.sortKey
                  ? directionOf(sort, column.sortKey)
                  : "none";
                return (
                  <th
                    key={column.key}
                    scope="col"
                    aria-sort={column.sortKey ? direction : undefined}
                    className="px-4 py-3 font-medium whitespace-nowrap"
                  >
                    {column.sortKey ? (
                      <SortButton
                        label={column.header}
                        direction={direction}
                        onClick={() =>
                          update({
                            sort: nextSort(direction, column.sortKey as string),
                          })
                        }
                      />
                    ) : (
                      column.header
                    )}
                  </th>
                );
              })}
            </tr>
          </thead>
          <tbody className="divide-y divide-zinc-200">
            {rows.map((row) => (
              <tr key={getRowKey(row)} className={rowClassName?.(row)}>
                {columns.map((column) => (
                  <td key={column.key} className="px-4 py-3 align-middle">
                    {column.cell(row)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <ul className="space-y-3 md:hidden">
        {rows.map((row) => (
          <li
            key={getRowKey(row)}
            className={cn(
              "rounded-xl border border-zinc-200 p-4 shadow-sm",
              // 背景クラスが重ならないよう、強調の指定があるときは白にしない
              rowClassName?.(row) ?? "bg-white",
            )}
          >
            <div className="text-base font-semibold">{primary.cell(row)}</div>
            <dl className="mt-3 space-y-2 text-sm">
              {secondary.map((column) => (
                <div
                  key={column.key}
                  className="flex items-start justify-between gap-4"
                >
                  <dt className="shrink-0 text-zinc-500">{column.header}</dt>
                  <dd className="min-w-0 text-right break-words">
                    {column.cell(row)}
                  </dd>
                </div>
              ))}
            </dl>
          </li>
        ))}
      </ul>
    </>
  );
}

function SortButton({
  label,
  direction,
  onClick,
}: {
  label: string;
  direction: SortDirection;
  onClick: () => void;
}) {
  const Icon =
    direction === "ascending"
      ? ArrowUp
      : direction === "descending"
        ? ArrowDown
        : ChevronsUpDown;

  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        "inline-flex items-center gap-1 rounded font-medium hover:text-zinc-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500",
        direction !== "none" && "text-zinc-900",
      )}
    >
      {label}
      <Icon aria-hidden="true" className="size-4" />
    </button>
  );
}
