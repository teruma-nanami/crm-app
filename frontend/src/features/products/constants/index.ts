/** `stock_movements.type` の値（backend の StockMovementType と同じ） */
export const STOCK_MOVEMENT_TYPE_LABELS: Record<number, string> = {
  1: "入庫",
  2: "棚卸し",
  3: "受注",
  4: "受注キャンセル",
};

/** 在庫数・発注点の上限 */
export const STOCK_QUANTITY_MAX = 999_999;

/** 単価の上限 */
export const UNIT_PRICE_MAX = 99_999_999;

/** 入庫・棚卸しの理由の最大文字数 */
export const STOCK_NOTE_MAX_LENGTH = 255;
