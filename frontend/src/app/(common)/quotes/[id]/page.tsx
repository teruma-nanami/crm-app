import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Badge } from "@/components/elements/Badge";
import { Breadcrumbs } from "@/components/elements/Breadcrumbs";
import { Card } from "@/components/elements/Card";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchQuote } from "@/features/quotes/api/quotesServer";
import { QuoteActions } from "@/features/quotes/components/QuoteActions";
import { QuoteTotals } from "@/features/quotes/components/QuoteTotals";
import { QUOTE_STATUS, QUOTE_STATUS_LABELS } from "@/features/quotes/constants";
import { ApiError } from "@/lib/errors";
import { cn } from "@/utils/cn";
import { formatDateTime } from "@/utils/formatDateTime";
import { formatYen } from "@/utils/formatYen";

const NOT_FOUND = 404;

type QuotePageProps = {
  params: Promise<{ id: string }>;
};

async function loadQuote(id: string) {
  try {
    return await fetchQuote(id);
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

async function QuoteContent({ params }: QuotePageProps) {
  const { id } = await params;
  const quote = await loadQuote(id);
  const companyPath = `/companies/${encodeURIComponent(quote.company.id)}`;
  const dealPath = `/deals/${encodeURIComponent(quote.deal.id)}`;

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          { label: quote.company.name, href: companyPath },
          { label: quote.deal.name, href: dealPath },
          { label: "見積" },
        ]}
      />
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {quote.number}
            </h1>
            <Badge
              tone={
                quote.status === QUOTE_STATUS.SUBMITTED ? "primary" : "neutral"
              }
            >
              {QUOTE_STATUS_LABELS[quote.status] ?? "不明"}
            </Badge>
            {quote.is_expired && <Badge tone="danger">期限切れ</Badge>}
          </div>
          <p className="mt-2 text-base break-words">{quote.subject}</p>
          <p className="mt-1 text-sm text-zinc-500">
            最終更新 {formatDateTime(quote.updated_at)}
          </p>
          {quote.order !== null && (
            <p className="mt-1 text-sm">
              受注{" "}
              <Link
                href={`/orders/${encodeURIComponent(quote.order.id)}`}
                className="font-medium text-primary-600 hover:text-primary-700"
              >
                {quote.order.number}
              </Link>
            </p>
          )}
        </div>
        <QuoteActions quote={quote} />
      </div>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="相手先" value={quote.customer.name} />
          <InfoItem label="担当営業" value={quote.owner.name} />
          <InfoItem label="発行日" value={quote.issue_date} />
          <InfoItem label="有効期限" value={quote.valid_until} />
          <InfoItem
            label="相手先の郵便番号"
            value={quote.customer.postal_code}
          />
          <InfoItem label="相手先の住所" value={quote.customer.address} />
          <div className="sm:col-span-2">
            <InfoItem label="備考" value={quote.notes} />
          </div>
        </dl>
      </Card>
      <section aria-labelledby="quote-items">
        <h2 id="quote-items" className="mb-3 text-base font-semibold">
          明細
        </h2>
        <div className="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm">
          <table className="w-full text-left text-sm">
            <caption className="sr-only">見積の明細</caption>
            <thead className="border-b border-zinc-200 text-zinc-500">
              <tr>
                <th scope="col" className="px-4 py-3 font-medium">
                  品名
                </th>
                <th scope="col" className="px-4 py-3 text-right font-medium">
                  数量
                </th>
                <th scope="col" className="px-4 py-3 text-right font-medium">
                  単価（税抜）
                </th>
                <th scope="col" className="px-4 py-3 text-right font-medium">
                  金額（税抜）
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-zinc-200">
              {quote.items.map((item) => (
                <tr key={item.id}>
                  <td className="px-4 py-3 break-words">
                    {item.name}
                    {item.product_code !== null && (
                      <span className="ml-2 text-xs text-zinc-500">
                        {item.product_code}
                      </span>
                    )}
                  </td>
                  <td className="px-4 py-3 text-right tabular-nums">
                    {item.quantity.toLocaleString("ja-JP")}
                  </td>
                  <td className="px-4 py-3 text-right tabular-nums">
                    {formatYen(item.unit_price)}
                  </td>
                  <td className="px-4 py-3 text-right tabular-nums">
                    {formatYen(item.amount)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
        <Card className="mt-4 p-4 sm:p-6">
          <QuoteTotals
            subtotal={quote.subtotal}
            taxAmount={quote.tax_amount}
            total={quote.total}
            taxRate={quote.tax_rate}
          />
        </Card>
      </section>
      <Card>
        <h2 className="mb-4 text-base font-semibold">
          自社情報（作成時の内容）
        </h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="会社名" value={quote.issuer.name} />
          <InfoItem
            label="適格請求書発行事業者の登録番号"
            value={quote.issuer.invoice_registration_number}
          />
          <InfoItem label="郵便番号" value={quote.issuer.postal_code} />
          <InfoItem label="住所" value={quote.issuer.address} />
          <InfoItem label="電話番号" value={quote.issuer.phone} />
          <InfoItem label="振込先" value={quote.issuer.bank_account} />
        </dl>
      </Card>
      <section aria-labelledby="quote-versions">
        <h2 id="quote-versions" className="mb-3 text-base font-semibold">
          版の一覧
        </h2>
        <ul className="divide-y divide-zinc-200 rounded-2xl border border-zinc-200 bg-white shadow-sm">
          {quote.versions.map((version) => (
            <li
              key={version.id}
              className={cn(
                "flex flex-wrap items-center gap-3 px-4 py-3 text-sm",
                version.id === quote.id && "bg-primary-50",
              )}
            >
              {version.id === quote.id ? (
                <span aria-current="page" className="font-medium">
                  {version.number}
                </span>
              ) : (
                <Link
                  href={`/quotes/${encodeURIComponent(version.id)}`}
                  className="font-medium text-primary-600 hover:text-primary-700"
                >
                  {version.number}
                </Link>
              )}
              <Badge>{QUOTE_STATUS_LABELS[version.status] ?? "不明"}</Badge>
            </li>
          ))}
        </ul>
      </section>
    </div>
  );
}

export default function QuotePage({ params }: QuotePageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <QuoteContent params={params} />
    </Suspense>
  );
}
