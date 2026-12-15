import { redirect } from "next/navigation";
import { Pagination } from "@/components/elements/list/Pagination";
import { fetchCompanyQuotes } from "@/features/quotes/api/quotesServer";
import { QuotesTable } from "@/features/quotes/components/QuotesTable";
import { buildQueryString } from "@/utils/listQuery";

type QuotesTabProps = {
  companyId: string;
  /** 企業詳細のパス（`tab` を含まない。ページ範囲外のときの戻り先に使う） */
  basePath: string;
  page: number;
};

/** 企業詳細の「見積」タブ。見積は商談の詳細から作成する */
export async function QuotesTab({ companyId, basePath, page }: QuotesTabProps) {
  const quotes = await fetchCompanyQuotes(companyId, {}, page);

  // 最後のページより先なら、最後のページへ移す
  if (page > quotes.meta.last_page) {
    redirect(
      `${basePath}?${buildQueryString({ tab: "quotes" }, quotes.meta.last_page)}`,
    );
  }

  return (
    <div className="space-y-4 p-4">
      <QuotesTable quotes={quotes.data} filtered={false} />
      <Pagination meta={quotes.meta} />
    </div>
  );
}
