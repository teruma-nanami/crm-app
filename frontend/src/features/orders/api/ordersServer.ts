import type { Paginated } from "@/components/elements/list/types";
import type { OrderResponse, OrderRow } from "@/features/orders/types";
import { fetchServer } from "@/lib/fetchServer";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchOrders(query: string): Promise<Paginated<OrderRow>> {
  return fetchServer<Paginated<OrderRow>>(withQuery("/api/orders", query));
}

/** 企業の「受注」タブ */
export function fetchCompanyOrders(
  companyId: string,
  params: Record<string, string>,
  page: number,
): Promise<Paginated<OrderRow>> {
  return fetchServer<Paginated<OrderRow>>(
    withQuery(
      `/api/companies/${encodeURIComponent(companyId)}/orders`,
      buildQueryString(params, page),
    ),
  );
}

export async function fetchOrder(id: string) {
  const { data } = await fetchServer<OrderResponse>(
    `/api/orders/${encodeURIComponent(id)}`,
  );
  return data;
}
