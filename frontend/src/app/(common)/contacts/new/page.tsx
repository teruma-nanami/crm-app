import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { USER_ROLE } from "@/constants/userRole";
import type { MeResponse } from "@/features/auth/types";
import { fetchCompany } from "@/features/companies/api/companiesServer";
import { ContactForm } from "@/features/contacts/components/ContactForm";
import { ApiError } from "@/lib/errors";
import { fetchServer } from "@/lib/fetchServer";
import type { RawSearchParams } from "@/utils/listQuery";

const NOT_FOUND = 404;
const ID_PATTERN = /^[0-9A-Za-z]{26}$/;

type NewContactPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function loadCompany(id: string) {
  try {
    return await fetchCompany(id);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

/** 閲覧のみは登録できない。API でも拒否するため、ここは画面の入口の防御 */
async function NewContactContent({ searchParams }: NewContactPageProps) {
  const { company_id: companyId } = await searchParams;
  // 企業詳細の「担当者を追加」から開く。企業が分からなければ登録できない
  if (typeof companyId !== "string" || !ID_PATTERN.test(companyId)) {
    notFound();
  }

  const { data: me } = await fetchServer<MeResponse>("/api/me");
  if (me.role === USER_ROLE.VIEWER) {
    return (
      <Forbidden
        backHref={`/companies/${encodeURIComponent(companyId)}?tab=contacts`}
        backLabel="企業の詳細へ戻る"
      />
    );
  }

  const company = await loadCompany(companyId);

  return <ContactForm company={{ id: company.id, name: company.name }} />;
}

export default function NewContactPage({ searchParams }: NewContactPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          担当者を登録
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          企業の担当者の情報を入力してください。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewContactContent searchParams={searchParams} />
      </Suspense>
    </div>
  );
}
