import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchDeal } from "@/features/deals/api/dealsServer";
import { DealForm } from "@/features/deals/components/DealForm";
import { ApiError } from "@/lib/errors";

const NOT_FOUND = 404;

type EditDealPageProps = {
  params: Promise<{ id: string }>;
};

async function loadDeal(id: string) {
  try {
    return await fetchDeal(id);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

async function EditDealContent({ params }: EditDealPageProps) {
  const { id } = await params;
  const deal = await loadDeal(id);

  // 担当営業と管理者だけが、進行中の商談を編集できる（API の更新も 403・422 になる）
  if (!deal.can.update) {
    return (
      <Forbidden
        backHref={`/deals/${encodeURIComponent(id)}`}
        backLabel="商談の詳細へ戻る"
      />
    );
  }

  return <DealForm deal={deal} />;
}

export default function EditDealPage({ params }: EditDealPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          商談を編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">商談の情報を変更します。</p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditDealContent params={params} />
      </Suspense>
    </div>
  );
}
