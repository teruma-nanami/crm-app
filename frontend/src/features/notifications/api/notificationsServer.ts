import type { Paginated } from "@/components/elements/list/types";
import type { NotificationRow } from "@/features/notifications/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchNotifications(
  query: string,
): Promise<Paginated<NotificationRow>> {
  return fetchServer<Paginated<NotificationRow>>(
    withQuery("/api/notifications", query),
  );
}
