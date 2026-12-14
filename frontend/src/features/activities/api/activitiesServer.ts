import type { Paginated } from "@/components/elements/list/types";
import type { ActivityRow } from "@/features/activities/types";
import { fetchServer } from "@/lib/fetchServer";
import { buildQueryString, withQuery } from "@/utils/listQuery";

/** Server Component から、企業の活動メモ（日時の新しい順）を取得する */
export function fetchCompanyActivities(
  companyId: string,
  page: number,
): Promise<Paginated<ActivityRow>> {
  return fetchServer<Paginated<ActivityRow>>(
    withQuery(
      `/api/companies/${encodeURIComponent(companyId)}/activities`,
      buildQueryString({}, page),
    ),
  );
}
