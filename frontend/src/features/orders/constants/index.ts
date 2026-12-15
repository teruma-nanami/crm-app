/** `orders.status` の値（backend の OrderStatus と同じ） */
export const ORDER_STATUS = {
  ORDERED: 1,
  INVOICED: 2,
  CANCELLED: 3,
} as const;

/** 画面に出す状態名（backend の OrderStatus::label() と同じ。並びは絞り込みの順） */
export const ORDER_STATUS_LABELS: Record<number, string> = {
  [ORDER_STATUS.ORDERED]: "受注済み",
  [ORDER_STATUS.INVOICED]: "請求済み",
  [ORDER_STATUS.CANCELLED]: "キャンセル",
};
