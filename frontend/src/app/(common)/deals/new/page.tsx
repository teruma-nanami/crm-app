import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { USER_ROLE } from "@/constants/userRole";
import type { MeResponse } from "@/features/auth/types";
import { fetchCompany } from "@/features/companies/api/companiesServer";
import { DealForm } from "@/features/deals/components/DealForm";
import { ApiError } from "@/lib/errors";
import { fetchServer } from "@/lib/fetchServer";
import type { RawSearchParams } from "@/utils/listQuery";

const NOT_FOUND = 404;
const ID_PATTERN = /^[0-9A-Za-z]{26}$/;

type NewDealPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function loadInitialCompany(id: string) {
  try {
    const company = await fetchCompany(id);
    return { id: company.id, name: company.name };
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

/** 閲覧のみは登録できない。API でも拒否するため、ここは画面の入口の防御 */
async function NewDealContent({ searchParams }: NewDealPageProps) {
  const { company_id: companyId } = await searchParams;

  const { data: me } = await fetchServer<MeResponse>("/api/me");
  if (me.role === USER_ROLE.VIEWER) {
    return <Forbidden backHref="/deals" backLabel="商談一覧へ戻る" />;
  }

  // 企業詳細の「商談を作成」から開いたときは、その企業を入れておく
  const initialCompany =
    typeof companyId === "string" && ID_PATTERN.test(companyId)
      ? await loadInitialCompany(companyId)
      : undefined;

  return <DealForm initialCompany={initialCompany} />;
}

export default function NewDealPage({ searchParams }: NewDealPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          商談を登録
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          新しい商談の情報を入力してください。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewDealContent searchParams={searchParams} />
      </Suspense>
    </div>
  );
}
