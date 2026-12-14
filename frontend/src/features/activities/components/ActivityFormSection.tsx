"use client";

import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";
import { ActivityForm } from "@/features/activities/components/ActivityForm";

type ActivityFormSectionProps = {
  companyId: string;
};

/** 活動メモを追加するフォーム。追加できないロール（閲覧のみ）には出さない */
export function ActivityFormSection({ companyId }: ActivityFormSectionProps) {
  const me = useMe();

  if (me.role === USER_ROLE.VIEWER) {
    return null;
  }

  return (
    <section
      aria-label="活動メモを追加"
      className="rounded-xl border border-zinc-200 bg-zinc-50 p-4"
    >
      <h3 className="mb-4 text-sm font-semibold">活動メモを追加</h3>
      <ActivityForm companyId={companyId} />
    </section>
  );
}
