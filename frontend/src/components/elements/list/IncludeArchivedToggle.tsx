"use client";

import { useListQuery } from "@/components/elements/list/useListQuery";

/** 「アーカイブを含む」のチェック。URL の `include_archived` と同期する */
export function IncludeArchivedToggle() {
  const { get, update } = useListQuery();

  return (
    <div className="flex items-center gap-2">
      <input
        id="filter-include-archived"
        type="checkbox"
        checked={get("include_archived") === "1"}
        onChange={(event) =>
          update({ include_archived: event.target.checked ? "1" : null })
        }
        className="size-4 rounded border-zinc-300 accent-primary-600"
      />
      <label
        htmlFor="filter-include-archived"
        className="text-sm font-medium text-zinc-700"
      >
        アーカイブを含む
      </label>
    </div>
  );
}
