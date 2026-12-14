import { NotebookPen } from "lucide-react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Badge } from "@/components/elements/Badge";
import { Card } from "@/components/elements/Card";
import { EmptyState } from "@/components/elements/EmptyState";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { ActivityItem } from "@/features/activities/components/ActivityItem";
import { fetchContact } from "@/features/contacts/api/contactsServer";
import { DealsTable } from "@/features/deals/components/DealsTable";
import { ContactActions } from "@/features/contacts/components/ContactActions";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";

const NOT_FOUND = 404;

type ContactPageProps = {
  params: Promise<{ id: string }>;
};

async function loadContact(id: string) {
  try {
    return await fetchContact(id);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

function InfoItem({ label, value }: { label: string; value: string | null }) {
  return (
    <div className="space-y-1">
      <dt className="text-sm text-zinc-500">{label}</dt>
      <dd className="text-sm break-words whitespace-pre-wrap">
        {value === null || value === "" ? "-" : value}
      </dd>
    </div>
  );
}

async function ContactContent({ params }: ContactPageProps) {
  const { id } = await params;
  const contact = await loadContact(id);

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {contact.name}
            </h1>
            {contact.archived_at !== null && <Badge>アーカイブ</Badge>}
          </div>
          <p className="mt-2 text-sm text-zinc-500">
            最終更新 {formatDateTime(contact.updated_at)}
          </p>
        </div>
        <ContactActions contact={contact} />
      </div>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-1">
            <dt className="text-sm text-zinc-500">所属企業</dt>
            <dd className="text-sm break-words">
              <Link
                href={`/companies/${encodeURIComponent(contact.company.id)}`}
                className="font-medium text-primary-600 hover:text-primary-700"
              >
                {contact.company.name}
              </Link>
            </dd>
          </div>
          <InfoItem label="部署" value={contact.department} />
          <InfoItem label="役職" value={contact.title} />
          <InfoItem label="メール" value={contact.email} />
          <InfoItem label="電話" value={contact.phone} />
          <div className="sm:col-span-2">
            <InfoItem label="メモ" value={contact.memo} />
          </div>
        </dl>
      </Card>
      <section aria-labelledby="contact-deals">
        <h2 id="contact-deals" className="mb-3 text-base font-semibold">
          商談
        </h2>
        <DealsTable
          deals={contact.deals}
          filtered={false}
          companyId={contact.company.id}
        />
      </section>
      <section aria-labelledby="contact-activities">
        <h2 id="contact-activities" className="mb-3 text-base font-semibold">
          活動メモ
        </h2>
        <div className="rounded-2xl border border-zinc-200 bg-white shadow-sm">
          {contact.activities.length === 0 ? (
            <EmptyState icon={NotebookPen} title="活動メモはまだありません" />
          ) : (
            <ul className="divide-y divide-zinc-200">
              {contact.activities.map((activity) => (
                <ActivityItem key={activity.id} activity={activity} />
              ))}
            </ul>
          )}
        </div>
      </section>
    </div>
  );
}

export default function ContactPage({ params }: ContactPageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <ContactContent params={params} />
    </Suspense>
  );
}
