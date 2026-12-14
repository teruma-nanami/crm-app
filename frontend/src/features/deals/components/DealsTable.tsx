"use client";

import { Handshake } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { DEAL_STAGE_LABELS } from "@/features/deals/constants";
import { CreateDealLink } from "@/features/deals/components/CreateDealLink";
import type { DealRow } from "@/features/deals/types";
import { formatYen } from "@/utils/formatYen";

const COLUMNS: Column<DealRow>[] = [
  {
    key: "name",
    header: "商談名",
    sortKey: "name",
    primary: true,
    cell: (deal) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        <Link
          href={`/deals/${encodeURIComponent(deal.id)}`}
          className="font-medium text-primary-600 hover:text-primary-700"
        >
          {deal.name}
        </Link>
        {deal.archived_at !== null && <Badge>アーカイブ</Badge>}
      </span>
    ),
  },
  {
    key: "company",
    header: "企業",
    cell: (deal) => (
      <Link
        href={`/companies/${encodeURIComponent(deal.company.id)}`}
        className="text-primary-600 hover:text-primary-700"
      >
        {deal.company.name}
      </Link>
    ),
  },
  {
    key: "stage",
    header: "ステージ",
    cell: (deal) => (
      <Badge tone="primary">{DEAL_STAGE_LABELS[deal.stage] ?? "不明"}</Badge>
    ),
  },
  {
    key: "amount",
    header: "見込み金額",
    sortKey: "amount",
    cell: (deal) => formatYen(deal.amount),
  },
  {
    key: "expected_close_date",
    header: "受注予定日",
    sortKey: "expected_close_date",
    cell: (deal) => deal.expected_close_date ?? "-",
  },
  {
    key: "owner",
    header: "担当営業",
    cell: (deal) => deal.owner.name,
  },
];

type DealsTableProps = {
  deals: DealRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
  /** 企業詳細のタブで使うとき、商談を登録する企業 */
  companyId?: string;
  /** 列見出しで並び替えられるか（企業・担当者の詳細の中では並び替えない） */
  sortable?: boolean;
};

export function DealsTable({
  deals,
  filtered,
  companyId,
  sortable = false,
}: DealsTableProps) {
  const columns = sortable
    ? COLUMNS
    : COLUMNS.map((column) => ({ ...column, sortKey: undefined }));

  return (
    <DataTable
      caption="商談一覧"
      columns={columns}
      rows={deals}
      getRowKey={(deal) => deal.id}
      emptyState={
        filtered ? (
          <EmptyState
            icon={Handshake}
            title="条件に合う商談がありません"
            description="検索や絞り込みの条件を変えてお試しください。"
          />
        ) : (
          <EmptyState
            icon={Handshake}
            title="商談はまだありません"
            description="商談を登録して、進み具合を管理しましょう。"
            action={<CreateDealLink companyId={companyId} />}
          />
        )
      }
    />
  );
}
