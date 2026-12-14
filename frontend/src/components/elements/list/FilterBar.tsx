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
  | { type: "date"; name: string; label: string };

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
