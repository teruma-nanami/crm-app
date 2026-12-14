const YEN_FORMAT = new Intl.NumberFormat("ja-JP", {
  style: "currency",
  currency: "JPY",
});

/** 金額を `¥1,234,567` の形にする */
export function formatYen(amount: number): string {
  return YEN_FORMAT.format(amount);
}
