import { redirect } from "next/navigation";
import { IncludeArchivedToggle } from "@/components/elements/list/IncludeArchivedToggle";
import { Pagination } from "@/components/elements/list/Pagination";
import { fetchCompanyContacts } from "@/features/contacts/api/contactsServer";
import { AddContactLink } from "@/features/contacts/components/AddContactLink";
import { ContactsTable } from "@/features/contacts/components/ContactsTable";
import { buildQueryString } from "@/utils/listQuery";

type ContactsTabProps = {
  companyId: string;
  /** 企業詳細のパス（`tab` を含まない。ページ範囲外のときの戻り先に使う） */
  basePath: string;
  includeArchived: boolean;
  page: number;
};

/** 企業詳細の「担当者」タブ */
export async function ContactsTab({
  companyId,
  basePath,
  includeArchived,
  page,
}: ContactsTabProps) {
  const params: Record<string, string> = includeArchived
    ? { include_archived: "1" }
    : {};
  const contacts = await fetchCompanyContacts(companyId, params, page);

  // 最後のページより先なら、最後のページへ移す
  if (page > contacts.meta.last_page) {
    redirect(
      `${basePath}?${buildQueryString({ tab: "contacts", ...params }, contacts.meta.last_page)}`,
    );
  }

  return (
    <div className="space-y-4 p-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <IncludeArchivedToggle />
        {contacts.data.length > 0 && <AddContactLink companyId={companyId} />}
      </div>
      <ContactsTable contacts={contacts.data} companyId={companyId} />
      <Pagination meta={contacts.meta} />
    </div>
  );
}
