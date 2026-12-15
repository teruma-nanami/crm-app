import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchQuote } from "@/features/quotes/api/quotesServer";
import { QuoteForm } from "@/features/quotes/components/QuoteForm";
import { ApiError } from "@/lib/errors";
import { todayInTokyo } from "@/utils/dateInput";

const NOT_FOUND = 404;

type EditQuotePageProps = {
  params: Promise<{ id: string }>;
};

async function loadQuote(id: string) {
  try {
    return await fetchQuote(id);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

async function EditQuoteContent({ params }: EditQuotePageProps) {
  const { id } = await params;
  const quote = await loadQuote(id);

  // 見積の担当営業と管理者だけが、下書きを編集できる（API の更新も 403・422 になる）
  if (!quote.can.update) {
    return (
      <Forbidden
        backHref={`/quotes/${encodeURIComponent(id)}`}
        backLabel="見積の詳細へ戻る"
      />
    );
  }

  return <QuoteForm quote={quote} today={todayInTokyo()} />;
}

export default function EditQuotePage({ params }: EditQuotePageProps) {
  return (
    <div className="mx-auto max-w-4xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          見積を編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">下書きの内容を変更します。</p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditQuoteContent params={params} />
      </Suspense>
    </div>
  );
}
