"use client";

import { Building2 } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { COMPANY_STATUS_LABELS } from "@/features/companies/constants";
import { CreateCompanyLink } from "@/features/companies/components/CreateCompanyLink";
import type { CompanyRow } from "@/features/companies/types";
import { formatDateTime } from "@/utils/formatDateTime";

const COLUMNS: Column<CompanyRow>[] = [
  {
    key: "name",
    header: "会社名",
    sortKey: "name",
    primary: true,
    cell: (company) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        <Link
          href={`/companies/${encodeURIComponent(company.id)}`}
          className="font-medium text-primary-600 hover:text-primary-700"
        >
          {company.name}
        </Link>
        {company.archived_at !== null && <Badge>アーカイブ</Badge>}
      </span>
    ),
  },
  {
    key: "status",
    header: "区分",
    sortKey: "status",
    cell: (company) => (
      <Badge tone="primary">
        {COMPANY_STATUS_LABELS[company.status] ?? "不明"}
      </Badge>
    ),
  },
  {
    key: "industry",
    header: "業種",
    cell: (company) => company.industry ?? "-",
  },
  {
    key: "owner",
    header: "担当営業",
    cell: (company) => company.owner.name,
  },
  {
    key: "phone",
    header: "電話",
    cell: (company) => company.phone ?? "-",
  },
  {
    key: "updated_at",
    header: "更新日",
    sortKey: "updated_at",
    cell: (company) => formatDateTime(company.updated_at).slice(0, 10),
  },
];

type CompaniesTableProps = {
  companies: CompanyRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
};

export function CompaniesTable({ companies, filtered }: CompaniesTableProps) {
  return (
    <DataTable
      caption="企業一覧"
      columns={COLUMNS}
      rows={companies}
      getRowKey={(company) => company.id}
      emptyState={
        filtered ? (
          <EmptyState
            icon={Building2}
            title="条件に合う企業がありません"
            description="検索や絞り込みの条件を変えてお試しください。"
          />
        ) : (
          <EmptyState
            icon={Building2}
            title="まだ企業がありません"
            description="取引先の企業を登録しましょう。"
            action={<CreateCompanyLink />}
          />
        )
      }
    />
  );
}
