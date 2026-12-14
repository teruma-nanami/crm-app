import { redirect } from "next/navigation";
import { Suspense } from "react";
import {
  FilterBar,
  type FilterField,
} from "@/components/elements/list/FilterBar";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import { AUDITABLE_TYPE_LABELS } from "@/features/auditLogs/constants";
import { fetchAuditLogs } from "@/features/auditLogs/api/auditLogsServer";
import { AuditLogTable } from "@/features/auditLogs/components/AuditLogTable";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/admin/audit-logs";

const FIELDS: Record<string, FieldSpec> = {
  auditable_type: { kind: "enum", values: Object.keys(AUDITABLE_TYPE_LABELS) },
  from: { kind: "date" },
  to: { kind: "date" },
};

const FILTERS: FilterField[] = [
  {
    type: "select",
    name: "auditable_type",
    label: "対象",
    allLabel: "すべての対象",
    options: Object.entries(AUDITABLE_TYPE_LABELS).map(([value, label]) => ({
      value,
      label,
    })),
  },
  { type: "date", name: "from", label: "開始日" },
  { type: "date", name: "to", label: "終了日" },
];

type AuditLogsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function AuditLogsContent({ searchParams }: AuditLogsPageProps) {
  const { params, page, clean } = parseListQuery(
    await searchParams,
    FIELDS,
    [],
  );
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString(params, page)));
  }

  const logs = await fetchAuditLogs(buildQueryString(params, page));
  // 最後のページより先なら、最後のページへ移す
  if (page > logs.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(params, logs.meta.last_page)),
    );
  }

  return (
    <div className="space-y-6">
      <FilterBar fields={FILTERS} />
      <AuditLogTable
        logs={logs.data}
        filtered={Object.keys(params).length > 0}
      />
      <Pagination meta={logs.meta} />
    </div>
  );
}

export default function AuditLogsPage({ searchParams }: AuditLogsPageProps) {
  return (
    <>
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          操作履歴
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          ユーザーと部署の変更内容を、新しい順に表示します。パスワードは記録しません。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <AuditLogsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
