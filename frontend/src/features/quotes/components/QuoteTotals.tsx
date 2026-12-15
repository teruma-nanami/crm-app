import { formatYen } from "@/utils/formatYen";

type QuoteTotalsProps = {
  subtotal: number;
  taxAmount: number;
  total: number;
  taxRate: number;
};

/** 小計・消費税・合計（見積の詳細とフォームで共通） */
export function QuoteTotals({
  subtotal,
  taxAmount,
  total,
  taxRate,
}: QuoteTotalsProps) {
  return (
    <dl className="ml-auto w-full max-w-xs space-y-2 text-sm">
      <div className="flex justify-between gap-4">
        <dt className="text-zinc-500">小計（税抜）</dt>
        <dd className="tabular-nums">{formatYen(subtotal)}</dd>
      </div>
      <div className="flex justify-between gap-4">
        <dt className="text-zinc-500">消費税（{taxRate}%）</dt>
        <dd className="tabular-nums">{formatYen(taxAmount)}</dd>
      </div>
      <div className="flex justify-between gap-4 border-t border-zinc-200 pt-2 text-base font-semibold">
        <dt>合計（税込）</dt>
        <dd className="tabular-nums">{formatYen(total)}</dd>
      </div>
    </dl>
  );
}
