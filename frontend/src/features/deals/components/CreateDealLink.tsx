"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { buttonClassName } from "@/components/elements/Button";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";

type CreateDealLinkProps = {
  /** 企業詳細から開くときの企業（登録画面へ引き継ぐ） */
  companyId?: string;
  label?: string;
};

/** 「商談を登録」。登録できないロール（閲覧のみ）には出さない */
export function CreateDealLink({
  companyId,
  label = "商談を登録",
}: CreateDealLinkProps) {
  const me = useMe();

  if (me.role === USER_ROLE.VIEWER) {
    return null;
  }

  const href =
    companyId === undefined
      ? "/deals/new"
      : `/deals/new?company_id=${encodeURIComponent(companyId)}`;

  return (
    <Link href={href} className={buttonClassName("primary")}>
      <Plus aria-hidden="true" className="size-4" />
      {label}
    </Link>
  );
}
