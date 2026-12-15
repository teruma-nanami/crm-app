/** 消費税率（%）。ADR 8：税抜合計の10%、1円未満は切り捨て */
const TAX_RATE = 10;
const PERCENT = 100;

export type Totals = {
  subtotal: number;
  taxAmount: number;
  total: number;
};

/**
 * 明細金額の一覧から、小計・消費税・合計を求める（画面の表示用。保存する値はサーバーが計算する）。
 * 上限の組み合わせでも約55兆円で、JavaScript の安全な整数に収まるため number で計算する。
 */
export function calculateTotals(amounts: number[]): Totals {
  const subtotal = amounts.reduce((sum, amount) => sum + amount, 0);
  const taxAmount = Math.floor((subtotal * TAX_RATE) / PERCENT);

  return { subtotal, taxAmount, total: subtotal + taxAmount };
}
