import type { Paginated } from "@/components/elements/list/types";
import type { AuditLogRow } from "@/features/auditLogs/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchAuditLogs(query: string): Promise<Paginated<AuditLogRow>> {
  return fetchServer<Paginated<AuditLogRow>>(
    withQuery("/api/audit-logs", query),
  );
}
