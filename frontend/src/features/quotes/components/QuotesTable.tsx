"use client";

import { FileText } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { QUOTE_STATUS, QUOTE_STATUS_LABELS } from "@/features/quotes/constants";
import type { QuoteRow } from "@/features/quotes/types";
import { formatYen } from "@/utils/formatYen";

function StatusBadge({ status }: { status: number }) {
  const tone =
    status === QUOTE_STATUS.ORDERED
      ? "success"
      : status === QUOTE_STATUS.LOST
        ? "danger"
        : status === QUOTE_STATUS.SUBMITTED
          ? "primary"
          : "neutral";

  return <Badge tone={tone}>{QUOTE_STATUS_LABELS[status] ?? "不明"}</Badge>;
}

const COLUMNS: Column<QuoteRow>[] = [
  {
    key: "number",
    header: "番号",
    sortKey: "number",
    primary: true,
    cell: (quote) => (
      <Link
        href={`/quotes/${encodeURIComponent(quote.id)}`}
        className="font-medium text-primary-600 hover:text-primary-700"
      >
        {quote.number}
      </Link>
    ),
  },
  { key: "subject", header: "件名", cell: (quote) => quote.subject },
  {
    key: "company",
    header: "企業",
    cell: (quote) => (
      <Link
        href={`/companies/${encodeURIComponent(quote.company.id)}`}
        className="text-primary-600 hover:text-primary-700"
      >
        {quote.company.name}
      </Link>
    ),
  },
  {
    key: "status",
    header: "状態",
    cell: (quote) => <StatusBadge status={quote.status} />,
  },
  {
    key: "issue_date",
    header: "発行日",
    sortKey: "issue_date",
    cell: (quote) => quote.issue_date,
  },
  {
    key: "valid_until",
    header: "有効期限",
    cell: (quote) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        {quote.valid_until}
        {quote.is_expired && <Badge tone="danger">期限切れ</Badge>}
      </span>
    ),
  },
  {
    key: "total",
    header: "合計（税込）",
    sortKey: "total",
    cell: (quote) => formatYen(quote.total),
  },
  { key: "owner", header: "担当営業", cell: (quote) => quote.owner.name },
];

type QuotesTableProps = {
  quotes: QuoteRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
  /** 列見出しで並び替えられるか（企業・商談の詳細の中では並び替えない） */
  sortable?: boolean;
};

export function QuotesTable({
  quotes,
  filtered,
  sortable = false,
}: QuotesTableProps) {
  const columns = sortable
    ? COLUMNS
    : COLUMNS.map((column) => ({ ...column, sortKey: undefined }));

  return (
    <DataTable
      caption="見積一覧"
      columns={columns}
      rows={quotes}
      getRowKey={(quote) => quote.id}
      emptyState={
        filtered ? (
          <EmptyState
            icon={FileText}
            title="条件に合う見積がありません"
            description="検索や絞り込みの条件を変えてお試しください。"
          />
        ) : (
          <EmptyState
            icon={FileText}
            title="見積はまだありません"
            description="見積は商談の詳細から作成します。"
          />
        )
      }
    />
  );
}
