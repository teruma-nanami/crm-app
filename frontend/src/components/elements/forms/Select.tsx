import type { ComponentProps } from "react";
import { cn } from "@/utils/cn";
import {
  FIELD_CLASS,
  FIELD_INVALID_CLASS,
  FIELD_VALID_CLASS,
} from "@/components/elements/forms/Input";

type SelectProps = ComponentProps<"select"> & {
  invalid?: boolean;
};

export function Select({ invalid = false, className, ...props }: SelectProps) {
  return (
    <select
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
