import type { Paginated } from "@/components/elements/list/types";
import type { UserResponse, UserRow } from "@/features/users/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchUsers(query: string): Promise<Paginated<UserRow>> {
  return fetchServer<Paginated<UserRow>>(withQuery("/api/users", query));
}

export async function fetchUser(id: string) {
  const { data } = await fetchServer<UserResponse>(
    `/api/users/${encodeURIComponent(id)}`,
  );
  return data;
}
