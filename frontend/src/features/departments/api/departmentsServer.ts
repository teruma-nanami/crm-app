import type { Paginated } from "@/components/elements/list/types";
import type { DepartmentRow } from "@/features/departments/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchDepartments(
  query: string = "",
): Promise<Paginated<DepartmentRow>> {
  return fetchServer<Paginated<DepartmentRow>>(
    withQuery("/api/departments", query),
  );
}
