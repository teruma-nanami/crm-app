import type { Paginated } from "@/components/elements/list/types";
import type { QuoteResponse, QuoteRow } from "@/features/quotes/types";
import { fetchServer } from "@/lib/fetchServer";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchQuotes(query: string): Promise<Paginated<QuoteRow>> {
  return fetchServer<Paginated<QuoteRow>>(withQuery("/api/quotes", query));
}

/** 企業の「見積」タブ */
export function fetchCompanyQuotes(
  companyId: string,
  params: Record<string, string>,
  page: number,
): Promise<Paginated<QuoteRow>> {
  return fetchServer<Paginated<QuoteRow>>(
    withQuery(
      `/api/companies/${encodeURIComponent(companyId)}/quotes`,
      buildQueryString(params, page),
    ),
  );
}

export async function fetchQuote(id: string) {
  const { data } = await fetchServer<QuoteResponse>(
    `/api/quotes/${encodeURIComponent(id)}`,
  );
  return data;
}
