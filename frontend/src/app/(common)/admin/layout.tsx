import { Suspense, type ReactNode } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { USER_ROLE } from "@/constants/userRole";
import type { MeResponse } from "@/features/auth/types";
import { fetchServer } from "@/lib/fetchServer";

/**
 * 管理画面（/admin/**）は管理者だけ。管理者でなければ 403 の画面を出す（認証の2層目）。
 * API 側でも Policy で拒否するため、ここは画面の入口の防御になる。
 */
async function AdminGuard({ children }: { children: ReactNode }) {
  const { data: me } = await fetchServer<MeResponse>("/api/me");
  if (me.role !== USER_ROLE.ADMIN) {
    return <Forbidden />;
  }

  return <>{children}</>;
}

export default function AdminLayout({ children }: { children: ReactNode }) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <AdminGuard>{children}</AdminGuard>
    </Suspense>
  );
}
