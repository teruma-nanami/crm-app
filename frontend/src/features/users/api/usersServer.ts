import type { Paginated } from "@/components/elements/list/types";
import type { UserResponse, UserRow } from "@/features/users/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchUsers(query: string): Promise<Paginated<UserRow>> {
  return fetchServer<Paginated<UserRow>>(withQuery("/api/users", query));
}

/** `/api/users` の全ページをたどって結合する。`query` は検証済みのクエリ文字列（空でなく、`page` を含めない） */
export async function fetchAllUsers(query: string): Promise<UserRow[]> {
  const first = await fetchUsers(`${query}&page=1`);
  const rest = await Promise.all(
    Array.from({ length: Math.max(first.meta.last_page - 1, 0) }, (_, index) =>
      fetchUsers(`${query}&page=${index + 2}`),
    ),
  );
  return [first, ...rest].flatMap((result) => result.data);
}

export async function fetchUser(id: string) {
  const { data } = await fetchServer<UserResponse>(
    `/api/users/${encodeURIComponent(id)}`,
  );
  return data;
}
