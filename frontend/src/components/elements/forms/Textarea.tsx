import type { ComponentProps } from "react";
import { cn } from "@/utils/cn";
import {
  FIELD_CLASS,
  FIELD_INVALID_CLASS,
  FIELD_VALID_CLASS,
} from "@/components/elements/forms/Input";

type TextareaProps = ComponentProps<"textarea"> & {
  invalid?: boolean;
};

export function Textarea({
  invalid = false,
  className,
  ...props
}: TextareaProps) {
  return (
    <textarea
      aria-invalid={invalid || undefined}
      className={cn(
        FIELD_CLASS,
        "py-2",
        invalid ? FIELD_INVALID_CLASS : FIELD_VALID_CLASS,
        className,
      )}
      {...props}
    />
  );
}
