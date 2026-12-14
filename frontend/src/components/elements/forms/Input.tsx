import type { ComponentProps } from "react";
import { cn } from "@/utils/cn";

export const FIELD_CLASS =
  "w-full rounded-lg border bg-white px-3 text-sm shadow-sm placeholder:text-zinc-400 focus:outline-none focus:ring-4";

export const FIELD_VALID_CLASS =
  "border-zinc-300 focus:border-primary-500 focus:ring-primary-500/10";

export const FIELD_INVALID_CLASS =
  "border-red-500 focus:border-red-500 focus:ring-red-500/10";

type InputProps = ComponentProps<"input"> & {
  invalid?: boolean;
};

export function Input({ invalid = false, className, ...props }: InputProps) {
  return (
    <input
      aria-invalid={invalid || undefined}
      className={cn(
        FIELD_CLASS,
        "h-10",
        invalid ? FIELD_INVALID_CLASS : FIELD_VALID_CLASS,
        className,
      )}
      {...props}
    />
  );
}
