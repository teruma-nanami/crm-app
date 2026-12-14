"use client";

import { useEffect, useRef, useState } from "react";
import { Input } from "@/components/elements/forms/Input";
import type { Paginated } from "@/components/elements/list/types";
import { http } from "@/lib/fetch";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** 選べる対象。名前で検索して選ぶ（アーカイブ済みは API が既定で除く） */
export type PickerOption = {
  id: string;
  name: string;
};

/** 一覧 API の行（`PickerOption` に加えて、絞り込みに使う値を持つことがある） */
type PickerRow = PickerOption & { role?: number };

type EntityPickerProps = {
  /** ラベルと関連づける入力欄の id */
  id: string;
  /** 候補を返す一覧 API のパス（例：`/api/users`）。`q` で検索できるもの */
  endpoint: string;
  /** 候補を絞る固定のクエリ（例：`{ is_active: "1" }`） */
  params?: Record<string, string>;
  /** 候補から除く行を決める（API の絞り込みで足りないときだけ使う） */
  isSelectable?: (row: PickerRow) => boolean;
  value: PickerOption | null;
  onChange: (option: PickerOption | null) => void;
  placeholder?: string;
  invalid?: boolean;
  "aria-describedby"?: string;
};

const SEARCH_DELAY_MS = 300;

/** 検索して1件選ぶ入力欄。入力を変えると選択が外れ、候補から選び直す */
export function EntityPicker({
  id,
  endpoint,
  params = {},
  isSelectable,
  value,
  onChange,
  placeholder = "名前で検索",
  invalid = false,
  "aria-describedby": describedBy,
}: EntityPickerProps) {
  const [text, setText] = useState(value?.name ?? "");
  const [options, setOptions] = useState<PickerOption[] | null>(null);
  const [open, setOpen] = useState(false);
  const [failed, setFailed] = useState(false);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const requestId = useRef(0);
  const listId = `${id}-options`;

  useEffect(
    () => () => {
      if (timer.current !== null) {
        clearTimeout(timer.current);
      }
    },
    [],
  );

  async function search(keyword: string) {
    const current = ++requestId.current;
    try {
      const query = buildQueryString({ ...params, q: keyword.trim() });
      const result = await http<Paginated<PickerRow>>(
        withQuery(endpoint, query),
      );
      // 後から入力が変わっていたら、古い結果は捨てる
      if (current === requestId.current) {
        setOptions(
          (isSelectable ? result.data.filter(isSelectable) : result.data).map(
            ({ id, name }) => ({ id, name }),
          ),
        );
        setFailed(false);
      }
    } catch {
      if (current === requestId.current) {
        setFailed(true);
      }
    }
  }

  function handleChange(next: string) {
    setText(next);
    setOpen(true);
    if (value !== null) {
      onChange(null);
    }
    if (timer.current !== null) {
      clearTimeout(timer.current);
    }
    timer.current = setTimeout(() => void search(next), SEARCH_DELAY_MS);
  }

  function handleFocus() {
    setOpen(true);
    if (options === null) {
      void search(text);
    }
  }

  function handleBlur() {
    setOpen(false);
    // 候補から選ばれていない入力は残さない
    if (value === null) {
      setText("");
    }
  }

  function handleSelect(option: PickerOption) {
    setText(option.name);
    setOpen(false);
    onChange(option);
  }

  return (
    <div className="relative">
      <Input
        id={id}
        type="search"
        role="combobox"
        aria-expanded={open}
        aria-controls={listId}
        aria-autocomplete="list"
        autoComplete="off"
        placeholder={placeholder}
        invalid={invalid}
        aria-describedby={describedBy}
        value={text}
        onChange={(event) => handleChange(event.target.value)}
        onFocus={handleFocus}
        onBlur={handleBlur}
      />
      {open && (
        <ul
          id={listId}
          role="listbox"
          aria-label="候補"
          // 候補をクリックしても入力欄のフォーカスを外さない
          onMouseDown={(event) => event.preventDefault()}
          className="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-lg border border-zinc-200 bg-white py-1 text-sm shadow-lg"
        >
          {failed && (
            <li className="px-3 py-2 text-red-600">
              候補を取得できませんでした
            </li>
          )}
          {!failed && options !== null && options.length === 0 && (
            <li className="px-3 py-2 text-zinc-500">候補がありません</li>
          )}
          {!failed &&
            options?.map((option) => (
              <li
                key={option.id}
                role="option"
                aria-selected={option.id === value?.id}
              >
                <button
                  type="button"
                  onClick={() => handleSelect(option)}
                  className="block w-full px-3 py-2 text-left hover:bg-primary-50 focus-visible:bg-primary-50 focus-visible:outline-none"
                >
                  {option.name}
                </button>
              </li>
            ))}
        </ul>
      )}
    </div>
  );
}
