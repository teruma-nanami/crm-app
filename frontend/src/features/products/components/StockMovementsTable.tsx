import { History } from "lucide-react";
import { EmptyState } from "@/components/elements/EmptyState";
import { STOCK_MOVEMENT_TYPE_LABELS } from "@/features/products/constants";
import type { StockMovementRow } from "@/features/products/types";
import { formatDateTime } from "@/utils/formatDateTime";

type StockMovementsTableProps = {
  movements: StockMovementRow[];
};

function formatChange(change: number): string {
  return `${change > 0 ? "+" : ""}${change.toLocaleString("ja-JP")}`;
}

/** 在庫の増減履歴。新しい順で、修正・削除はできない */
export function StockMovementsTable({ movements }: StockMovementsTableProps) {
  if (movements.length === 0) {
    return (
      <div className="rounded-2xl border border-zinc-200 bg-white shadow-sm">
        <EmptyState
          icon={History}
          title="在庫の増減履歴はまだありません"
          description="入庫や棚卸しを行うと、ここに記録されます。"
        />
      </div>
    );
  }

  return (
    <div className="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm">
      <table className="w-full text-left text-sm">
        <caption className="sr-only">在庫の増減履歴</caption>
        <thead className="border-b border-zinc-200 text-zinc-500">
          <tr>
            <th scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
              日時
            </th>
            <th scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
              種類
            </th>
            <th
              scope="col"
              className="px-4 py-3 text-right font-medium whitespace-nowrap"
            >
              増減
            </th>
            <th
              scope="col"
              className="px-4 py-3 text-right font-medium whitespace-nowrap"
            >
              増減後の在庫
            </th>
            <th scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
              操作した人
            </th>
            <th scope="col" className="px-4 py-3 font-medium whitespace-nowrap">
              理由
            </th>
          </tr>
        </thead>
        <tbody className="divide-y divide-zinc-200">
          {movements.map((movement) => (
            <tr key={movement.id}>
              <td className="px-4 py-3 whitespace-nowrap tabular-nums">
                {formatDateTime(movement.created_at)}
              </td>
              <td className="px-4 py-3 whitespace-nowrap">
                {STOCK_MOVEMENT_TYPE_LABELS[movement.type] ?? "不明"}
              </td>
              <td className="px-4 py-3 text-right tabular-nums">
                {formatChange(movement.quantity_change)}
              </td>
              <td className="px-4 py-3 text-right tabular-nums">
                {movement.quantity_after.toLocaleString("ja-JP")}
              </td>
              <td className="px-4 py-3 whitespace-nowrap">
                {movement.user.name}
              </td>
              <td className="px-4 py-3 break-words">{movement.note ?? "-"}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
