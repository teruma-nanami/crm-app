"use client";

import { Users } from "lucide-react";
import Link from "next/link";
import { Badge } from "@/components/elements/Badge";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { AddContactLink } from "@/features/contacts/components/AddContactLink";
import type { ContactRow } from "@/features/contacts/types";

const COLUMNS: Column<ContactRow>[] = [
  {
    key: "name",
    header: "氏名",
    primary: true,
    cell: (contact) => (
      <span className="inline-flex flex-wrap items-center gap-2">
        <Link
          href={`/contacts/${encodeURIComponent(contact.id)}`}
          className="font-medium text-primary-600 hover:text-primary-700"
        >
          {contact.name}
        </Link>
        {contact.archived_at !== null && <Badge>アーカイブ</Badge>}
      </span>
    ),
  },
  {
    key: "department",
    header: "部署",
    cell: (contact) => contact.department ?? "-",
  },
  {
    key: "title",
    header: "役職",
    cell: (contact) => contact.title ?? "-",
  },
  {
    key: "email",
    header: "メール",
    cell: (contact) => contact.email ?? "-",
  },
  {
    key: "phone",
    header: "電話",
    cell: (contact) => contact.phone ?? "-",
  },
];

type ContactsTableProps = {
  contacts: ContactRow[];
  /** 担当者を追加するときの所属企業 */
  companyId: string;
};

export function ContactsTable({ contacts, companyId }: ContactsTableProps) {
  return (
    <DataTable
      caption="担当者一覧"
      columns={COLUMNS}
      rows={contacts}
      getRowKey={(contact) => contact.id}
      emptyState={
        <EmptyState
          icon={Users}
          title="担当者はまだありません"
          description="この企業の担当者を登録しましょう。"
          action={<AddContactLink companyId={companyId} />}
        />
      }
    />
  );
}
