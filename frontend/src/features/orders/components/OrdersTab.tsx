import { redirect } from "next/navigation";
import { Pagination } from "@/components/elements/list/Pagination";
import { fetchCompanyOrders } from "@/features/orders/api/ordersServer";
import { OrdersTable } from "@/features/orders/components/OrdersTable";
import { buildQueryString } from "@/utils/listQuery";

type OrdersTabProps = {
  companyId: string;
  /** 企業詳細のパス（`tab` を含まない。ページ範囲外のときの戻り先に使う） */
  basePath: string;
  page: number;
};

/** 企業詳細の「受注」タブ。受注は提出済みの見積の詳細から作成する */
export async function OrdersTab({ companyId, basePath, page }: OrdersTabProps) {
  const orders = await fetchCompanyOrders(companyId, {}, page);

  // 最後のページより先なら、最後のページへ移す
  if (page > orders.meta.last_page) {
    redirect(
      `${basePath}?${buildQueryString({ tab: "orders" }, orders.meta.last_page)}`,
    );
  }

  return (
    <div className="space-y-4 p-4">
      <OrdersTable orders={orders.data} filtered={false} />
      <Pagination meta={orders.meta} />
    </div>
  );
}
