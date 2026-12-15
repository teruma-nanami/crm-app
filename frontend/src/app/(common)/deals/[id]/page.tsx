import { FileText, NotebookPen, Plus } from "lucide-react";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Badge } from "@/components/elements/Badge";
import { buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { EmptyState } from "@/components/elements/EmptyState";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { ActivityItem } from "@/features/activities/components/ActivityItem";
import { fetchDeal } from "@/features/deals/api/dealsServer";
import { DealActions } from "@/features/deals/components/DealActions";
import { DealStageProgress } from "@/features/deals/components/DealStageProgress";
import { QuotesTable } from "@/features/quotes/components/QuotesTable";
import {
  DEAL_STAGE_LABELS,
  LOST_REASON_LABELS,
} from "@/features/deals/constants";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";
import { formatYen } from "@/utils/formatYen";

const NOT_FOUND = 404;

type DealPageProps = {
  params: Promise<{ id: string }>;
};

async function loadDeal(id: string) {
  try {
    return await fetchDeal(id);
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

async function DealContent({ params }: DealPageProps) {
  const { id } = await params;
  const deal = await loadDeal(id);

  return (
    <div className="space-y-6">
      <nav aria-label="パンくず" className="text-sm text-zinc-500">
        <Link
          href={`/companies/${encodeURIComponent(deal.company.id)}`}
          className="text-primary-600 hover:text-primary-700"
        >
          {deal.company.name}
        </Link>
        <span aria-hidden="true"> › </span>
        <span aria-current="page">商談</span>
      </nav>
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {deal.name}
            </h1>
            <Badge tone="primary">
              {DEAL_STAGE_LABELS[deal.stage] ?? "不明"}
            </Badge>
            {deal.archived_at !== null && <Badge>アーカイブ</Badge>}
          </div>
          <p className="mt-2 text-sm text-zinc-500">
            最終更新 {formatDateTime(deal.updated_at)}
          </p>
        </div>
        <DealActions deal={deal} />
      </div>
      <Card>
        <DealStageProgress stage={deal.stage} />
      </Card>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <div className="space-y-1">
            <dt className="text-sm text-zinc-500">企業</dt>
            <dd className="text-sm break-words">
              <Link
                href={`/companies/${encodeURIComponent(deal.company.id)}`}
                className="font-medium text-primary-600 hover:text-primary-700"
              >
                {deal.company.name}
              </Link>
            </dd>
          </div>
          <div className="space-y-1">
            <dt className="text-sm text-zinc-500">担当者</dt>
            <dd className="text-sm break-words">
              {deal.contact === null ? (
                "-"
              ) : (
                <Link
                  href={`/contacts/${encodeURIComponent(deal.contact.id)}`}
                  className="font-medium text-primary-600 hover:text-primary-700"
                >
                  {deal.contact.name}
                </Link>
              )}
            </dd>
          </div>
          <InfoItem label="担当営業" value={deal.owner.name} />
          <InfoItem label="見込み金額" value={formatYen(deal.amount)} />
          <InfoItem label="受注予定日" value={deal.expected_close_date} />
          <InfoItem label="受注日・失注日" value={deal.closed_on} />
          {deal.lost_reason !== null && (
            <>
              <InfoItem
                label="失注の理由"
                value={LOST_REASON_LABELS[deal.lost_reason] ?? "不明"}
              />
              <InfoItem label="失注の補足" value={deal.lost_note} />
            </>
          )}
        </dl>
      </Card>
      <section aria-labelledby="deal-quotes">
        <div className="mb-3 flex flex-wrap items-center justify-between gap-3">
          <h2 id="deal-quotes" className="text-base font-semibold">
            見積
          </h2>
          {deal.can.createQuote && (
            <Link
              href={`/quotes/new?deal_id=${encodeURIComponent(deal.id)}`}
              className={buttonClassName("primary")}
            >
              <Plus aria-hidden="true" className="size-4" />
              見積を作成
            </Link>
          )}
        </div>
        {deal.quotes.length === 0 ? (
          <div className="rounded-2xl border border-zinc-200 bg-white shadow-sm">
            <EmptyState icon={FileText} title="見積はまだありません" />
          </div>
        ) : (
          <QuotesTable quotes={deal.quotes} filtered={false} />
        )}
      </section>
      <section aria-labelledby="deal-activities">
        <h2 id="deal-activities" className="mb-3 text-base font-semibold">
          活動メモ
        </h2>
        <div className="rounded-2xl border border-zinc-200 bg-white shadow-sm">
          {deal.activities.length === 0 ? (
            <EmptyState icon={NotebookPen} title="活動メモはまだありません" />
          ) : (
            <ul className="divide-y divide-zinc-200">
              {deal.activities.map((activity) => (
                <ActivityItem key={activity.id} activity={activity} />
              ))}
            </ul>
          )}
        </div>
      </section>
    </div>
  );
}

export default function DealPage({ params }: DealPageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <DealContent params={params} />
    </Suspense>
  );
}
