import { redirect } from "next/navigation";
import { Suspense } from "react";
import {
  FilterBar,
  type FilterField,
} from "@/components/elements/list/FilterBar";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import { SearchBar } from "@/components/elements/list/SearchBar";
import { fetchOrders } from "@/features/orders/api/ordersServer";
import { OrdersTable } from "@/features/orders/components/OrdersTable";
import { ORDER_STATUS_LABELS } from "@/features/orders/constants";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/orders";

const FIELDS: Record<string, FieldSpec> = {
  q: { kind: "text", maxLength: 100 },
  status: { kind: "enum", values: Object.keys(ORDER_STATUS_LABELS) },
  ordered_from: { kind: "date" },
  ordered_to: { kind: "date" },
};

const SORTABLE = ["number", "ordered_on", "total"];

const FILTERS: FilterField[] = [
  {
    type: "select",
    name: "status",
    label: "状態",
    allLabel: "すべての状態",
    options: Object.entries(ORDER_STATUS_LABELS).map(([value, label]) => ({
      value,
      label,
    })),
  },
  { type: "date", name: "ordered_from", label: "受注日（開始）" },
  { type: "date", name: "ordered_to", label: "受注日（終了）" },
];

type OrdersPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function OrdersContent({ searchParams }: OrdersPageProps) {
  const parsed = parseListQuery(await searchParams, FIELDS, SORTABLE);
  let clean = parsed.clean;
  // 開始日が終了日より後なら、終了日を外す
  if (
    parsed.params.ordered_from !== undefined &&
    parsed.params.ordered_to !== undefined &&
    parsed.params.ordered_from > parsed.params.ordered_to
  ) {
    delete parsed.params.ordered_to;
    clean = false;
  }
  if (!clean) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(parsed.params, parsed.page)),
    );
  }

  const orders = await fetchOrders(
    buildQueryString(parsed.params, parsed.page),
  );
  // 最後のページより先なら、最後のページへ移す
  if (parsed.page > orders.meta.last_page) {
    redirect(
      withQuery(
        LIST_PATH,
        buildQueryString(parsed.params, orders.meta.last_page),
      ),
    );
  }

  return (
    <div className="space-y-6">
      <SearchBar label="番号・会社名で検索" />
      <FilterBar fields={FILTERS} />
      <OrdersTable
        orders={orders.data}
        sortable
        filtered={Object.keys(parsed.params).some((key) => key !== "sort")}
      />
      <Pagination meta={orders.meta} />
    </div>
  );
}

export default function OrdersPage({ searchParams }: OrdersPageProps) {
  return (
    <>
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">受注</h1>
        <p className="mt-2 text-sm text-zinc-500">
          受注の状態を確認できます。受注は提出済みの見積の詳細から作成します。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <OrdersContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
