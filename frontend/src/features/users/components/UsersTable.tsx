"use client";

import { Users } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { USER_ROLE_LABELS } from "@/constants/userRole";
import type { UserRow } from "@/features/users/types";

const COLUMNS: Column<UserRow>[] = [
  {
    key: "name",
    header: "氏名",
    sortKey: "name",
    primary: true,
    cell: (user) => (
      <Link
        href={`/admin/users/${encodeURIComponent(user.id)}/edit`}
        className="font-medium text-primary-600 hover:text-primary-700"
      >
        {user.name}
      </Link>
    ),
  },
  {
    key: "email",
    header: "メールアドレス",
    sortKey: "email",
    cell: (user) => user.email,
  },
  {
    key: "role",
    header: "ロール",
    sortKey: "role",
    cell: (user) => (
      <Badge tone="primary">{USER_ROLE_LABELS[user.role] ?? "不明"}</Badge>
    ),
  },
  {
    key: "department",
    header: "部署",
    cell: (user) => user.department?.name ?? "未所属",
  },
  {
    key: "is_active",
    header: "状態",
    sortKey: "is_active",
    cell: (user) => (
      <Badge tone={user.is_active ? "success" : "neutral"}>
        {user.is_active ? "有効" : "無効"}
      </Badge>
    ),
  },
];

type UsersTableProps = {
  users: UserRow[];
  /** 検索や絞り込みの条件が付いているか（0件の案内を変える） */
  filtered: boolean;
};

export function UsersTable({ users, filtered }: UsersTableProps) {
  return (
    <DataTable
      caption="ユーザー一覧"
      columns={COLUMNS}
      rows={users}
      getRowKey={(user) => user.id}
      emptyState={
        <EmptyState
          icon={Users}
          title={
            filtered
              ? "条件に合うユーザーがいません"
              : "ユーザーがまだ登録されていません"
          }
          description={
            filtered
              ? "検索や絞り込みの条件を変えてお試しください。"
              : "「ユーザーを追加」から登録できます。"
          }
        />
      }
    />
  );
}
