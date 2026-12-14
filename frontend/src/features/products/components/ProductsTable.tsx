"use client";

import { Package } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { CreateProductLink } from "@/features/products/components/CreateProductLink";
import type { ProductRow } from "@/features/products/types";
import { formatYen } from "@/utils/formatYen";

const COLUMNS: Column<ProductRow>[] = [
  {
    key: "code",
    header: "商品コード",
    sortKey: "code",
    primary: true,
    cell: (product) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        <Link
          href={`/products/${encodeURIComponent(product.id)}`}
          className="font-medium text-primary-600 hover:text-primary-700"
        >
          {product.code}
        </Link>
        {product.archived_at !== null && <Badge>アーカイブ</Badge>}
      </span>
    ),
  },
  {
    key: "name",
    header: "商品名",
    sortKey: "name",
    cell: (product) => product.name,
  },
  {
    key: "unit_price",
    header: "単価",
    cell: (product) => formatYen(product.unit_price),
  },
  {
    key: "stock_quantity",
    header: "在庫数",
    sortKey: "stock_quantity",
    cell: (product) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        <span className="tabular-nums">
          {product.stock_quantity.toLocaleString("ja-JP")}
        </span>
        {product.is_low_stock && <Badge tone="danger">在庫不足</Badge>}
      </span>
    ),
  },
  {
    key: "reorder_point",
    header: "発注点",
    cell: (product) => (
      <span className="tabular-nums">
        {product.reorder_point.toLocaleString("ja-JP")}
      </span>
    ),
  },
];

type ProductsTableProps = {
  products: ProductRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
};

export function ProductsTable({ products, filtered }: ProductsTableProps) {
  return (
    <DataTable
      caption="商品一覧"
      columns={COLUMNS}
      rows={products}
      getRowKey={(product) => product.id}
      rowClassName={(product) =>
        product.is_low_stock ? "bg-red-50" : undefined
      }
      emptyState={
        filtered ? (
          <EmptyState
            icon={Package}
            title="条件に合う商品がありません"
            description="検索や絞り込みの条件を変えてお試しください。"
          />
        ) : (
          <EmptyState
            icon={Package}
            title="商品はまだありません"
            description="商品を登録して、在庫を管理しましょう。"
            action={<CreateProductLink />}
          />
        )
      }
    />
  );
}
