import { Building2 } from "lucide-react";

export function Logo() {
  return (
    <span className="inline-flex items-center gap-2 font-semibold">
      <span className="flex size-8 items-center justify-center rounded-lg bg-primary-600 text-white">
        <Building2 aria-hidden="true" className="size-4" />
      </span>
      CRM
    </span>
  );
}
