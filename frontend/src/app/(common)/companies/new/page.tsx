import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { USER_ROLE } from "@/constants/userRole";
import type { MeResponse } from "@/features/auth/types";
import { CompanyForm } from "@/features/companies/components/CompanyForm";
import { fetchServer } from "@/lib/fetchServer";

/** 閲覧のみは登録できない。API でも拒否するため、ここは画面の入口の防御 */
async function NewCompanyContent() {
  const { data: me } = await fetchServer<MeResponse>("/api/me");
  if (me.role === USER_ROLE.VIEWER) {
    return <Forbidden backHref="/companies" backLabel="企業一覧へ戻る" />;
  }

  return <CompanyForm />;
}

export default function NewCompanyPage() {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          企業を登録
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          新しい企業の情報を入力してください。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewCompanyContent />
      </Suspense>
    </div>
  );
}
