import { CircleAlert } from "lucide-react";
import type { ReactNode } from "react";

type FormFieldProps = {
  /** 入力欄の id。ラベルと関連づけ、エラー文は `${id}-error` になる */
  id: string;
  label: string;
  required?: boolean;
  hint?: string;
  error?: string;
  children: ReactNode;
};

export function FormField({
  id,
  label,
  required = false,
  hint,
  error,
  children,
}: FormFieldProps) {
  return (
    <div className="space-y-1.5">
      <label htmlFor={id} className="block text-sm font-medium text-zinc-700">
        {label}
        {required && (
          <>
            <span aria-hidden="true" className="ml-1 text-red-600">
              *
            </span>
            <span className="sr-only">（必須）</span>
          </>
        )}
      </label>
      {children}
      {hint && <p className="text-xs text-zinc-500">{hint}</p>}
      {error && (
        <p
          id={`${id}-error`}
          className="flex items-center gap-1 text-xs text-red-600"
        >
          <CircleAlert aria-hidden="true" className="size-4 shrink-0" />
          {error}
        </p>
      )}
    </div>
  );
}
