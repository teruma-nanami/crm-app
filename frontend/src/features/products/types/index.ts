/** `GET /api/products` の1行 */
export type ProductRow = {
  id: string;
  code: string;
  name: string;
  unit_price: number;
  stock_quantity: number;
  reorder_point: number;
  /** 在庫数が発注点を下回っている */
  is_low_stock: boolean;
  archived_at: string | null;
  updated_at: string;
};

/** `GET /api/products/{id}`・作成・更新・状態変更・入庫・棚卸しの `data` */
export type ProductDetail = ProductRow & {
  memo: string | null;
  lock_version: number;
  can: {
    update: boolean;
    archive: boolean;
    unarchive: boolean;
    delete: boolean;
    stockIn: boolean;
    stocktake: boolean;
  };
};

export type ProductResponse = {
  data: ProductDetail;
};

/** 在庫の増減履歴の1行 */
export type StockMovementRow = {
  id: number;
  /** `STOCK_MOVEMENT_TYPE_LABELS` のキー */
  type: number;
  quantity_change: number;
  quantity_after: number;
  note: string | null;
  user: { id: string; name: string };
  created_at: string;
};

/** 作成・更新で送る値 */
export type ProductInput = {
  code: string;
  name: string;
  unit_price: number | null;
  reorder_point: number | null;
  memo: string | null;
  /** 更新のときだけ送る */
  lock_version?: number;
};

/** 入庫・棚卸しで送る値 */
export type StockOperationInput = {
  quantity: number | null;
  note: string | null;
};
