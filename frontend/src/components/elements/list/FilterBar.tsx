"use client";

import { Input } from "@/components/elements/forms/Input";
import { Select } from "@/components/elements/forms/Select";
import { useListQuery } from "@/components/elements/list/useListQuery";

export type FilterField =
  | {
      type: "select";
      name: string;
      label: string;
      /** 「すべて」の選択肢の文言 */
      allLabel: string;
      options: { value: string; label: string }[];
    }
  | { type: "date"; name: string; label: string }
  /** 自由入力。Enter か入力欄を離れたときに絞り込む */
  | { type: "text"; name: string; label: string; maxLength: number };

type FilterBarProps = {
  fields: FilterField[];
};

/** 絞り込み。値を変えると URL のクエリを変える */
export function FilterBar({ fields }: FilterBarProps) {
  const { get, update } = useListQuery();

  return (
    <div className="flex flex-col gap-4 sm:flex-row sm:flex-wrap">
      {fields.map((field) => {
        const id = `filter-${field.name}`;
        return (
          <div key={field.name} className="space-y-1.5 sm:w-48">
            <label
              htmlFor={id}
              className="block text-sm font-medium text-zinc-700"
            >
              {field.label}
            </label>
            {field.type === "select" ? (
              <Select
                id={id}
                value={get(field.name)}
                onChange={(event) =>
                  update({ [field.name]: event.target.value })
                }
              >
                <option value="">{field.allLabel}</option>
                {field.options.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </Select>
            ) : field.type === "text" ? (
              <TextFilter
                key={get(field.name)}
                id={id}
                maxLength={field.maxLength}
                current={get(field.name)}
                onApply={(value) => update({ [field.name]: value })}
              />
            ) : (
              <Input
                id={id}
                type="date"
                value={get(field.name)}
                onChange={(event) =>
                  update({ [field.name]: event.target.value })
                }
              />
            )}
          </div>
        );
      })}
    </div>
  );
}

type TextFilterProps = {
  id: string;
  maxLength: number;
  /** URL に入っている今の値 */
  current: string;
  onApply: (value: string) => void;
};

function TextFilter({ id, maxLength, current, onApply }: TextFilterProps) {
  // URL の値と同じなら、再検索しない
  function apply(value: string) {
    const trimmed = value.trim();
    if (trimmed !== current) {
      onApply(trimmed);
    }
  }

  return (
    <Input
      id={id}
      type="text"
      maxLength={maxLength}
      defaultValue={current}
      onBlur={(event) => apply(event.target.value)}
      onKeyDown={(event) => {
        if (event.key === "Enter") {
          apply(event.currentTarget.value);
        }
      }}
    />
  );
}
