import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchCompany } from "@/features/companies/api/companiesServer";
import { CompanyForm } from "@/features/companies/components/CompanyForm";
import { ApiError } from "@/lib/errors";

const NOT_FOUND = 404;

type EditCompanyPageProps = {
  params: Promise<{ id: string }>;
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

async function EditCompanyContent({ params }: EditCompanyPageProps) {
  const { id } = await params;
  const company = await loadCompany(id);

  // 担当外の企業は編集できない（API の更新も 403 になる）
  if (!company.can.update) {
    return (
      <Forbidden
        backHref={`/companies/${encodeURIComponent(id)}`}
        backLabel="企業の詳細へ戻る"
      />
    );
  }

  return <CompanyForm company={company} />;
}

export default function EditCompanyPage({ params }: EditCompanyPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          企業を編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">企業の情報を変更します。</p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditCompanyContent params={params} />
      </Suspense>
    </div>
  );
}
