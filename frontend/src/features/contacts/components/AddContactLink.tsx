"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { buttonClassName } from "@/components/elements/Button";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";

type AddContactLinkProps = {
  /** 所属企業（登録画面へ引き継ぐ） */
  companyId: string;
};

/** 「担当者を追加」。登録できないロール（閲覧のみ）には出さない */
export function AddContactLink({ companyId }: AddContactLinkProps) {
  const me = useMe();

  if (me.role === USER_ROLE.VIEWER) {
    return null;
  }

  return (
    <Link
      href={`/contacts/new?company_id=${encodeURIComponent(companyId)}`}
      className={buttonClassName("primary")}
    >
      <Plus aria-hidden="true" className="size-4" />
      担当者を追加
    </Link>
  );
}
