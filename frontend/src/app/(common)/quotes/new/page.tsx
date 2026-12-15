import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchDeal } from "@/features/deals/api/dealsServer";
import { QuoteForm } from "@/features/quotes/components/QuoteForm";
import { ApiError } from "@/lib/errors";
import { todayInTokyo } from "@/utils/dateInput";
import type { RawSearchParams } from "@/utils/listQuery";

const NOT_FOUND = 404;
const ID_PATTERN = /^[0-9A-Za-z]{26}$/;

type NewQuotePageProps = {
  searchParams: Promise<RawSearchParams>;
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

/** 見積は商談から作る。商談の担当営業と管理者だけが作れる（API でも拒否するため、ここは画面の入口の防御） */
async function NewQuoteContent({ searchParams }: NewQuotePageProps) {
  const { deal_id: dealId } = await searchParams;
  if (typeof dealId !== "string" || !ID_PATTERN.test(dealId)) {
    notFound();
  }

  const deal = await loadDeal(dealId);
  if (!deal.can.createQuote) {
    return (
      <Forbidden
        backHref={`/deals/${encodeURIComponent(deal.id)}`}
        backLabel="商談の詳細へ戻る"
      />
    );
  }

  return (
    <QuoteForm
      deal={{ id: deal.id, name: deal.name, companyName: deal.company.name }}
      today={todayInTokyo()}
    />
  );
}

export default function NewQuotePage({ searchParams }: NewQuotePageProps) {
  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          見積を作成
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          明細を入力して下書きを保存します。提出するまでは何度でも修正できます。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewQuoteContent searchParams={searchParams} />
      </Suspense>
    </div>
  );
}
