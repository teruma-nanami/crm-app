"use client";

import { ScrollText } from "lucide-react";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import {
  AUDIT_ACTION,
  AUDIT_ACTION_LABELS,
  AUDIT_FIELD_LABELS,
  AUDITABLE_TYPE_LABELS,
  formatAuditValue,
} from "@/features/auditLogs/constants";
import type { AuditLogRow } from "@/features/auditLogs/types";
import { formatDateTime } from "@/utils/formatDateTime";

/** 変更内容：変更前 → 変更後を項目ごとに出す（作成は変更後だけ、削除は変更前だけ） */
function Changes({ log }: { log: AuditLogRow }) {
  const keys = Object.keys(log.after ?? log.before ?? {});

  return (
    <ul className="space-y-1 text-left">
      {keys.map((key) => (
        <li key={key} className="break-all">
          <span className="text-zinc-500">
            {AUDIT_FIELD_LABELS[key] ?? key}：
          </span>
          {log.before !== null && log.after !== null ? (
            <>
              {formatAuditValue(key, log.before[key], log.auditable_type)}
              <span aria-label="から"> → </span>
              {formatAuditValue(key, log.after[key], log.auditable_type)}
            </>
          ) : (
            formatAuditValue(
              key,
              (log.after ?? log.before)?.[key],
              log.auditable_type,
            )
          )}
        </li>
      ))}
    </ul>
  );
}

const COLUMNS: Column<AuditLogRow>[] = [
  {
    key: "created_at",
    header: "日時",
    primary: true,
    cell: (log) => (
      <span className="tabular-nums">{formatDateTime(log.created_at)}</span>
    ),
  },
  {
    key: "user",
    header: "操作した人",
    cell: (log) => log.user?.name ?? "システム",
  },
  {
    key: "action",
    header: "操作",
    cell: (log) => (
      <Badge tone={log.action === AUDIT_ACTION.DELETED ? "neutral" : "primary"}>
        {AUDIT_ACTION_LABELS[log.action] ?? "不明"}
      </Badge>
    ),
  },
  {
    key: "auditable_type",
    header: "対象",
    cell: (log) => (
      <>
        {AUDITABLE_TYPE_LABELS[log.auditable_type] ?? log.auditable_type}
        <span className="block text-xs text-zinc-500 break-all">
          {log.auditable_id}
        </span>
      </>
    ),
  },
  { key: "changes", header: "変更内容", cell: (log) => <Changes log={log} /> },
];

type AuditLogTableProps = {
  logs: AuditLogRow[];
  filtered: boolean;
};

export function AuditLogTable({ logs, filtered }: AuditLogTableProps) {
  return (
    <DataTable
      caption="操作履歴"
      columns={COLUMNS}
      rows={logs}
      getRowKey={(log) => String(log.id)}
      emptyState={
        <EmptyState
          icon={ScrollText}
          title={
            filtered
              ? "条件に合う操作履歴がありません"
              : "操作履歴がまだありません"
          }
          description={
            filtered
              ? "絞り込みの条件を変えてお試しください。"
              : "ユーザーや部署を変更すると、ここに記録されます。"
          }
        />
      }
    />
  );
}
