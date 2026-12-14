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
import { fetchUsers } from "@/features/users/api/usersServer";
import type { UserRow } from "@/features/users/types";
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
  user_id: { kind: "id" },
  auditable_type: { kind: "enum", values: Object.keys(AUDITABLE_TYPE_LABELS) },
  from: { kind: "date" },
  to: { kind: "date" },
};

function buildFilters(users: UserRow[]): FilterField[] {
  return [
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
    {
      type: "select",
      name: "user_id",
      label: "ユーザー",
      allLabel: "すべてのユーザー",
      options: users.map((user) => ({ value: user.id, label: user.name })),
    },
    { type: "date", name: "from", label: "開始日" },
    { type: "date", name: "to", label: "終了日" },
  ];
}

type AuditLogsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function AuditLogsContent({ searchParams }: AuditLogsPageProps) {
  const parsed = parseListQuery(await searchParams, FIELDS, []);
  const { params, page } = parsed;
  let clean = parsed.clean;
  // 開始日が終了日より後なら、終了日を外す
  if (
    params.from !== undefined &&
    params.to !== undefined &&
    params.from > params.to
  ) {
    delete params.to;
    clean = false;
  }
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString(params, page)));
  }

  const [logs, users] = await Promise.all([
    fetchAuditLogs(buildQueryString(params, page)),
    fetchUsers(""),
  ]);
  // 最後のページより先なら、最後のページへ移す
  if (page > logs.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(params, logs.meta.last_page)),
    );
  }

  return (
    <div className="space-y-6">
      <FilterBar fields={buildFilters(users.data)} />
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
          ユーザー・部署・自社情報の変更内容を、新しい順に表示します。パスワードは記録しません。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <AuditLogsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
