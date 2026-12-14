"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { buttonClassName } from "@/components/elements/Button";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";

/** 「企業を登録」。登録できないロール（閲覧のみ）には出さない */
export function CreateCompanyLink() {
  const me = useMe();

  if (me.role === USER_ROLE.VIEWER) {
    return null;
  }

  return (
    <Link href="/companies/new" className={buttonClassName("primary")}>
      <Plus aria-hidden="true" className="size-4" />
      企業を登録
    </Link>
  );
}
