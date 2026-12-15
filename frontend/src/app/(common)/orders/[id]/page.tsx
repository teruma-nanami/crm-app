import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Badge } from "@/components/elements/Badge";
import { Breadcrumbs } from "@/components/elements/Breadcrumbs";
import { Card } from "@/components/elements/Card";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchOrder } from "@/features/orders/api/ordersServer";
import { OrderActions } from "@/features/orders/components/OrderActions";
import { ORDER_STATUS, ORDER_STATUS_LABELS } from "@/features/orders/constants";
import { QuoteTotals } from "@/features/quotes/components/QuoteTotals";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";
import { formatYen } from "@/utils/formatYen";

const NOT_FOUND = 404;

type OrderPageProps = {
  params: Promise<{ id: string }>;
};

async function loadOrder(id: string) {
  try {
    return await fetchOrder(id);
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

async function OrderContent({ params }: OrderPageProps) {
  const { id } = await params;
  const order = await loadOrder(id);
  const quotePath = `/quotes/${encodeURIComponent(order.quote.id)}`;

  return (
    <div className="space-y-6">
      <Breadcrumbs
        items={[
          {
            label: order.company.name,
            href: `/companies/${encodeURIComponent(order.company.id)}`,
          },
          {
            label: order.deal.name,
            href: `/deals/${encodeURIComponent(order.deal.id)}`,
          },
          { label: "見積", href: quotePath },
          { label: "受注" },
        ]}
      />
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {order.number}
            </h1>
            <Badge
              tone={
                order.status === ORDER_STATUS.ORDERED
                  ? "primary"
                  : order.status === ORDER_STATUS.INVOICED
                    ? "success"
                    : "neutral"
              }
            >
              {ORDER_STATUS_LABELS[order.status] ?? "不明"}
            </Badge>
          </div>
          <p className="mt-2 text-sm text-zinc-500">
            見積{" "}
            <Link
              href={quotePath}
              className="text-primary-600 hover:text-primary-700"
            >
              {order.quote.number}
            </Link>{" "}
            から作成
          </p>
        </div>
        <OrderActions order={order} />
      </div>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="相手先" value={order.customer.name} />
          <InfoItem label="担当営業" value={order.owner.name} />
          <InfoItem label="受注日" value={order.ordered_on} />
          <InfoItem
            label="キャンセル日時"
            value={
              order.cancelled_at === null
                ? null
                : formatDateTime(order.cancelled_at)
            }
          />
          <InfoItem
            label="相手先の郵便番号"
            value={order.customer.postal_code}
          />
          <InfoItem label="相手先の住所" value={order.customer.address} />
        </dl>
      </Card>
      <section aria-labelledby="order-items">
        <h2 id="order-items" className="mb-3 text-base font-semibold">
          明細
        </h2>
        <div className="overflow-x-auto rounded-2xl border border-zinc-200 bg-white shadow-sm">
          <table className="w-full text-left text-sm">
            <caption className="sr-only">受注の明細</caption>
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
              {order.items.map((item) => (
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
            subtotal={order.subtotal}
            taxAmount={order.tax_amount}
            total={order.total}
            taxRate={order.tax_rate}
          />
        </Card>
      </section>
      <Card>
        <h2 className="mb-4 text-base font-semibold">
          自社情報（受注時の内容）
        </h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="会社名" value={order.issuer.name} />
          <InfoItem
            label="適格請求書発行事業者の登録番号"
            value={order.issuer.invoice_registration_number}
          />
          <InfoItem label="郵便番号" value={order.issuer.postal_code} />
          <InfoItem label="住所" value={order.issuer.address} />
          <InfoItem label="電話番号" value={order.issuer.phone} />
          <InfoItem label="振込先" value={order.issuer.bank_account} />
        </dl>
      </Card>
    </div>
  );
}

export default function OrderPage({ params }: OrderPageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <OrderContent params={params} />
    </Suspense>
  );
}
