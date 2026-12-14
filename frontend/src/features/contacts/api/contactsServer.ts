import type { Paginated } from "@/components/elements/list/types";
import type { ContactResponse, ContactRow } from "@/features/contacts/types";
import { fetchServer } from "@/lib/fetchServer";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** Server Component から、企業の担当者を取得する */
export function fetchCompanyContacts(
  companyId: string,
  params: Record<string, string>,
  page: number,
): Promise<Paginated<ContactRow>> {
  return fetchServer<Paginated<ContactRow>>(
    withQuery(
      `/api/companies/${encodeURIComponent(companyId)}/contacts`,
      buildQueryString(params, page),
    ),
  );
}

export async function fetchContact(id: string) {
  const { data } = await fetchServer<ContactResponse>(
    `/api/contacts/${encodeURIComponent(id)}`,
  );
  return data;
}
