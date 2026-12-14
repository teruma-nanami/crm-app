import type { Paginated } from "@/components/elements/list/types";
import type { CompanyResponse, CompanyRow } from "@/features/companies/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchCompanies(query: string): Promise<Paginated<CompanyRow>> {
  return fetchServer<Paginated<CompanyRow>>(withQuery("/api/companies", query));
}

export async function fetchCompany(id: string) {
  const { data } = await fetchServer<CompanyResponse>(
    `/api/companies/${encodeURIComponent(id)}`,
  );
  return data;
}
