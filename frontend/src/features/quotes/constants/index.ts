/** `quotes.status` の値（backend の QuoteStatus と同じ） */
export const QUOTE_STATUS = {
  DRAFT: 1,
  SUBMITTED: 2,
  ORDERED: 3,
  LOST: 4,
  SUPERSEDED: 5,
} as const;

/** 画面に出す状態名（backend の QuoteStatus::label() と同じ。並びは絞り込みの順） */
export const QUOTE_STATUS_LABELS: Record<number, string> = {
  [QUOTE_STATUS.DRAFT]: "下書き",
  [QUOTE_STATUS.SUBMITTED]: "提出済み",
  [QUOTE_STATUS.ORDERED]: "受注",
  [QUOTE_STATUS.LOST]: "失注",
  [QUOTE_STATUS.SUPERSEDED]: "旧版",
};

/** 明細の上限と入力の範囲（ADR 8） */
export const QUOTE_ITEMS_MAX = 50;
export const QUOTE_QUANTITY_MAX = 9_999;
export const QUOTE_UNIT_PRICE_MAX = 99_999_999;
export const QUOTE_ITEM_NAME_MAX_LENGTH = 100;

export const QUOTE_SUBJECT_MAX_LENGTH = 100;
export const QUOTE_NOTES_MAX_LENGTH = 2_000;

/** 有効期限の初期値：発行日からの日数 */
export const QUOTE_DEFAULT_VALID_DAYS = 30;

/** 消費税率（%）。1円未満は切り捨てる（ADR 8） */
export const QUOTE_TAX_RATE = 10;
