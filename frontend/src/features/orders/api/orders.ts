import type { OrderResponse } from "@/features/orders/types";
import { http } from "@/lib/fetch";

/** 提出済みの見積を受注にする（在庫が減る） */
export function createOrderFromQuote(quoteId: string): Promise<OrderResponse> {
  return http<OrderResponse>(
    `/api/quotes/${encodeURIComponent(quoteId)}/order`,
    { method: "POST" },
  );
}

/** 請求前の受注をキャンセルする（在庫が戻る） */
export function cancelOrder(id: string): Promise<OrderResponse> {
  return http<OrderResponse>(`/api/orders/${encodeURIComponent(id)}/cancel`, {
    method: "POST",
  });
}
