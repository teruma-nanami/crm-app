import type { Paginated } from "@/components/elements/list/types";
import type {
  BoardResponse,
  DealResponse,
  DealRow,
} from "@/features/deals/types";
import { fetchServer } from "@/lib/fetchServer";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** Server Component から表の一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchDeals(query: string): Promise<Paginated<DealRow>> {
  return fetchServer<Paginated<DealRow>>(withQuery("/api/deals", query));
}

export function fetchDealBoard(query: string): Promise<BoardResponse> {
  return fetchServer<BoardResponse>(withQuery("/api/deals/board", query));
}

/** 企業の「商談」タブ */
export function fetchCompanyDeals(
  companyId: string,
  params: Record<string, string>,
  page: number,
): Promise<Paginated<DealRow>> {
  return fetchServer<Paginated<DealRow>>(
    withQuery(
      `/api/companies/${encodeURIComponent(companyId)}/deals`,
      buildQueryString(params, page),
    ),
  );
}

export async function fetchDeal(id: string) {
  const { data } = await fetchServer<DealResponse>(
    `/api/deals/${encodeURIComponent(id)}`,
  );
  return data;
}
