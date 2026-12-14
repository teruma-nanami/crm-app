import { redirect } from "next/navigation";
import { Pagination } from "@/components/elements/list/Pagination";
import { fetchCompanyDeals } from "@/features/deals/api/dealsServer";
import { CreateDealLink } from "@/features/deals/components/CreateDealLink";
import { DealsTable } from "@/features/deals/components/DealsTable";
import { buildQueryString } from "@/utils/listQuery";

type DealsTabProps = {
  companyId: string;
  /** 企業詳細のパス（`tab` を含まない。ページ範囲外のときの戻り先に使う） */
  basePath: string;
  page: number;
};

/** 企業詳細の「商談」タブ。「商談を作成」で企業を引き継いで登録画面を開く */
export async function DealsTab({ companyId, basePath, page }: DealsTabProps) {
  const deals = await fetchCompanyDeals(companyId, {}, page);

  // 最後のページより先なら、最後のページへ移す
  if (page > deals.meta.last_page) {
    redirect(
      `${basePath}?${buildQueryString({ tab: "deals" }, deals.meta.last_page)}`,
    );
  }

  return (
    <div className="space-y-4 p-4">
      {deals.data.length > 0 && (
        <div className="flex justify-end">
          <CreateDealLink companyId={companyId} label="商談を作成" />
        </div>
      )}
      <DealsTable deals={deals.data} filtered={false} companyId={companyId} />
      <Pagination meta={deals.meta} />
    </div>
  );
}
