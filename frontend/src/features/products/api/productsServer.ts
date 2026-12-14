import type { Paginated } from "@/components/elements/list/types";
import type {
  ProductResponse,
  ProductRow,
  StockMovementRow,
} from "@/features/products/types";
import { fetchServer } from "@/lib/fetchServer";
import { withQuery } from "@/utils/listQuery";

/** Server Component から一覧を取得する。`query` は検証済みのクエリ文字列 */
export function fetchProducts(query: string): Promise<Paginated<ProductRow>> {
  return fetchServer<Paginated<ProductRow>>(withQuery("/api/products", query));
}

export async function fetchProduct(id: string) {
  const { data } = await fetchServer<ProductResponse>(
    `/api/products/${encodeURIComponent(id)}`,
  );
  return data;
}

/** 在庫の増減履歴（新しい順、20件ずつ） */
export function fetchStockMovements(
  id: string,
  page: number,
): Promise<Paginated<StockMovementRow>> {
  return fetchServer<Paginated<StockMovementRow>>(
    withQuery(
      `/api/products/${encodeURIComponent(id)}/stock-movements`,
      page > 1 ? `page=${page}` : "",
    ),
  );
}
