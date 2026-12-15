import { notFound, redirect } from "next/navigation";
import { Suspense, type ReactNode } from "react";
import { Badge } from "@/components/elements/Badge";
import { Card } from "@/components/elements/Card";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { ActivitiesTab } from "@/features/activities/components/ActivitiesTab";
import { fetchCompany } from "@/features/companies/api/companiesServer";
import { CompanyActions } from "@/features/companies/components/CompanyActions";
import { CompanyTabs } from "@/features/companies/components/CompanyTabs";
import {
  COMPANY_STATUS_LABELS,
  COMPANY_TABS,
  DEFAULT_COMPANY_TAB,
} from "@/features/companies/constants";
import { DealsTab } from "@/features/deals/components/DealsTab";
import { OrdersTab } from "@/features/orders/components/OrdersTab";
import { QuotesTab } from "@/features/quotes/components/QuotesTab";
import { ContactsTab } from "@/features/contacts/components/ContactsTab";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";
import {
  buildQueryString,
  parseListQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const NOT_FOUND = 404;

/** タブの中身の一覧で使う URL のクエリ（`tab` は別に検証する） */
const TAB_QUERY_FIELDS: Record<string, FieldSpec> = {
  include_archived: { kind: "enum", values: ["1"] },
};

type CompanyPageProps = {
  params: Promise<{ id: string }>;
  searchParams: Promise<RawSearchParams>;
};

async function loadCompany(id: string) {
  try {
    return await fetchCompany(id);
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

async function CompanyContent({ params, searchParams }: CompanyPageProps) {
  const { id } = await params;
  const { tab } = await searchParams;
  const company = await loadCompany(id);

  // 不正な tab は取り除いた URL へ移す
  if (
    tab !== undefined &&
    (typeof tab !== "string" || !COMPANY_TABS.some((t) => t.key === tab))
  ) {
    redirect(`/companies/${encodeURIComponent(id)}`);
  }
  const activeTab = typeof tab === "string" ? tab : DEFAULT_COMPANY_TAB;

  // ページ・絞り込みの不正な値は取り除いた URL へ移す
  const query = parseListQuery(await searchParams, TAB_QUERY_FIELDS, []);
  const basePath = `/companies/${encodeURIComponent(id)}`;
  if (!query.clean) {
    redirect(
      `${basePath}?${buildQueryString({ tab: activeTab, ...query.params }, query.page)}`,
    );
  }

  // 担当者・商談・見積・受注・活動メモ以外のタブは、各機能の Issue が中身を作るまで0件の表示になる
  let tabContent: ReactNode;
  if (activeTab === "contacts") {
    tabContent = (
      <Suspense fallback={<ListSkeleton />}>
        <ContactsTab
          companyId={company.id}
          basePath={basePath}
          includeArchived={query.params.include_archived === "1"}
          page={query.page}
        />
      </Suspense>
    );
  } else if (activeTab === "deals") {
    tabContent = (
      <Suspense fallback={<ListSkeleton />}>
        <DealsTab
          companyId={company.id}
          basePath={basePath}
          page={query.page}
        />
      </Suspense>
    );
  } else if (activeTab === "quotes") {
    tabContent = (
      <Suspense fallback={<ListSkeleton />}>
        <QuotesTab
          companyId={company.id}
          basePath={basePath}
          page={query.page}
        />
      </Suspense>
    );
  } else if (activeTab === "orders") {
    tabContent = (
      <Suspense fallback={<ListSkeleton />}>
        <OrdersTab
          companyId={company.id}
          basePath={basePath}
          page={query.page}
        />
      </Suspense>
    );
  } else if (activeTab === "activities") {
    tabContent = (
      <Suspense fallback={<ListSkeleton />}>
        <ActivitiesTab
          companyId={company.id}
          basePath={basePath}
          page={query.page}
        />
      </Suspense>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {company.name}
            </h1>
            <Badge tone="primary">
              {COMPANY_STATUS_LABELS[company.status] ?? "不明"}
            </Badge>
            {company.archived_at !== null && <Badge>アーカイブ</Badge>}
          </div>
          <p className="mt-2 text-sm text-zinc-500">
            最終更新 {formatDateTime(company.updated_at)}
          </p>
        </div>
        <CompanyActions company={company} />
      </div>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="担当営業" value={company.owner.name} />
          <InfoItem label="業種" value={company.industry} />
          <InfoItem label="郵便番号" value={company.postal_code} />
          <InfoItem label="住所" value={company.address} />
          <InfoItem label="電話" value={company.phone} />
          <InfoItem label="Webサイト" value={company.website} />
          <div className="sm:col-span-2">
            <InfoItem label="メモ" value={company.memo} />
          </div>
        </dl>
      </Card>
      <CompanyTabs company={company} activeTab={activeTab}>
        {tabContent}
      </CompanyTabs>
    </div>
  );
}

export default function CompanyPage(props: CompanyPageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <CompanyContent {...props} />
    </Suspense>
  );
}
