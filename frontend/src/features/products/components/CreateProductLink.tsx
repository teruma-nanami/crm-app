"use client";

import { Plus } from "lucide-react";
import Link from "next/link";
import { buttonClassName } from "@/components/elements/Button";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";

/** 「商品を登録」。登録できるのは管理者だけ */
export function CreateProductLink() {
  const me = useMe();

  if (me.role !== USER_ROLE.ADMIN) {
    return null;
  }

  return (
    <Link href="/products/new" className={buttonClassName("primary")}>
      <Plus aria-hidden="true" className="size-4" />
      商品を登録
    </Link>
  );
}
