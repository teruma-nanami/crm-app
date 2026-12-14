"use client";

import { Search } from "lucide-react";
import type { FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Input } from "@/components/elements/forms/Input";
import { useListQuery } from "@/components/elements/list/useListQuery";

type SearchBarProps = {
  /** 入力欄の説明（読み上げ用のラベルと placeholder に使う） */
  label: string;
};

/** キーワード検索。送信すると URL の `q` を変える */
export function SearchBar({ label }: SearchBarProps) {
  const { get, update } = useListQuery();
  const current = get("q");

  function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const value = new FormData(event.currentTarget).get("q");
    update({ q: typeof value === "string" ? value.trim() : null });
  }

  return (
    // URL の q が変わったら入力欄を作り直し、表示を URL に合わせる
    <form
      key={current}
      role="search"
      onSubmit={handleSubmit}
      className="flex w-full gap-3 sm:max-w-md"
    >
      <label htmlFor="list-search" className="sr-only">
        {label}
      </label>
      <Input
        id="list-search"
        name="q"
        type="search"
        maxLength={100}
        defaultValue={current}
        placeholder={label}
      />
      <Button type="submit" variant="secondary" className="shrink-0">
        <Search aria-hidden="true" className="size-4" />
        検索
      </Button>
    </form>
  );
}
