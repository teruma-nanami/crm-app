"use client";

import { ShoppingCart } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { ORDER_STATUS, ORDER_STATUS_LABELS } from "@/features/orders/constants";
import type { OrderRow } from "@/features/orders/types";
import { formatYen } from "@/utils/formatYen";

function StatusBadge({ status }: { status: number }) {
  const tone =
    status === ORDER_STATUS.ORDERED
      ? "primary"
      : status === ORDER_STATUS.INVOICED
        ? "success"
        : "neutral";

  return <Badge tone={tone}>{ORDER_STATUS_LABELS[status] ?? "不明"}</Badge>;
}

const COLUMNS: Column<OrderRow>[] = [
  {
    key: "number",
    header: "番号",
    sortKey: "number",
    primary: true,
    cell: (order) => (
      <Link
        href={`/orders/${encodeURIComponent(order.id)}`}
        className="font-medium text-primary-600 hover:text-primary-700"
      >
        {order.number}
      </Link>
    ),
  },
  {
    key: "company",
    header: "企業",
    cell: (order) => (
      <Link
        href={`/companies/${encodeURIComponent(order.company.id)}`}
        className="text-primary-600 hover:text-primary-700"
      >
        {order.company.name}
      </Link>
    ),
  },
  {
    key: "deal",
    header: "商談",
    cell: (order) => (
      <Link
        href={`/deals/${encodeURIComponent(order.deal.id)}`}
        className="text-primary-600 hover:text-primary-700"
      >
        {order.deal.name}
      </Link>
    ),
  },
  {
    key: "status",
    header: "状態",
    cell: (order) => <StatusBadge status={order.status} />,
  },
  {
    key: "ordered_on",
    header: "受注日",
    sortKey: "ordered_on",
    cell: (order) => order.ordered_on,
  },
  {
    key: "total",
    header: "合計（税込）",
    sortKey: "total",
    cell: (order) => formatYen(order.total),
  },
  { key: "owner", header: "担当営業", cell: (order) => order.owner.name },
];

type OrdersTableProps = {
  orders: OrderRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
  /** 列見出しで並び替えられるか（企業の詳細の中では並び替えない） */
  sortable?: boolean;
};

export function OrdersTable({
  orders,
  filtered,
  sortable = false,
}: OrdersTableProps) {
  const columns = sortable
    ? COLUMNS
    : COLUMNS.map((column) => ({ ...column, sortKey: undefined }));

  return (
    <DataTable
      caption="受注一覧"
      columns={columns}
      rows={orders}
      getRowKey={(order) => order.id}
      emptyState={
        filtered ? (
          <EmptyState
            icon={ShoppingCart}
            title="条件に合う受注がありません"
            description="検索や絞り込みの条件を変えてお試しください。"
          />
        ) : (
          <EmptyState
            icon={ShoppingCart}
            title="受注はまだありません"
            description="受注は提出済みの見積の詳細から作成します。"
          />
        )
      }
    />
  );
}
