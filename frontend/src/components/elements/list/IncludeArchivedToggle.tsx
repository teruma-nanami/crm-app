"use client";

import { useListQuery } from "@/components/elements/list/useListQuery";

type IncludeArchivedToggleProps = {
  /** URL のクエリ名（既定は `include_archived`。見積の旧版は `include_superseded`） */
  name?: string;
  label?: string;
};

/** 「アーカイブを含む」のチェック。URL の `include_archived` と同期する */
export function IncludeArchivedToggle({
  name = "include_archived",
  label = "アーカイブを含む",
}: IncludeArchivedToggleProps) {
  const { get, update } = useListQuery();

  return (
    <div className="flex items-center gap-2">
      <input
        id={`filter-${name}`}
        type="checkbox"
        checked={get(name) === "1"}
        onChange={(event) =>
          update({ [name]: event.target.checked ? "1" : null })
        }
        className="size-4 rounded border-zinc-300 accent-primary-600"
      />
      <label
        htmlFor={`filter-${name}`}
        className="text-sm font-medium text-zinc-700"
      >
        {label}
      </label>
    </div>
  );
}
