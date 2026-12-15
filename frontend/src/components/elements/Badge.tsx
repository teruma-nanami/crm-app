import type { ComponentProps } from "react";
import { cn } from "@/utils/cn";

type BadgeTone = "primary" | "success" | "danger" | "neutral";

type BadgeProps = ComponentProps<"span"> & {
  tone?: BadgeTone;
};

const TONES: Record<BadgeTone, string> = {
  primary: "bg-primary-50 text-primary-700",
  success: "bg-emerald-50 text-emerald-700",
  danger: "bg-red-100 text-red-700",
  neutral: "bg-zinc-100 text-zinc-600",
};

export function Badge({ tone = "neutral", className, ...props }: BadgeProps) {
  return (
    <span
      className={cn(
        "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium",
        TONES[tone],
        className,
      )}
      {...props}
    />
  );
}
