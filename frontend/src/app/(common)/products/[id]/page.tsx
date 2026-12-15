import Link from "next/link";
import { notFound, redirect } from "next/navigation";
import { Suspense } from "react";
import { Badge } from "@/components/elements/Badge";
import { Card } from "@/components/elements/Card";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import {
  fetchProduct,
  fetchStockMovements,
} from "@/features/products/api/productsServer";
import { ProductActions } from "@/features/products/components/ProductActions";
import { StockMovementsTable } from "@/features/products/components/StockMovementsTable";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";
import { formatYen } from "@/utils/formatYen";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type RawSearchParams,
} from "@/utils/listQuery";

const NOT_FOUND = 404;

type ProductPageProps = {
  params: Promise<{ id: string }>;
  searchParams: Promise<RawSearchParams>;
};

async function loadProduct(id: string) {
  try {
    return await fetchProduct(id);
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

async function ProductContent({ params, searchParams }: ProductPageProps) {
  const { id } = await params;
  const parsed = parseListQuery(await searchParams, {}, []);
  const detailPath = `/products/${encodeURIComponent(id)}`;
  if (!parsed.clean) {
    redirect(withQuery(detailPath, buildQueryString({}, parsed.page)));
  }

  const product = await loadProduct(id);
  const movements = await fetchStockMovements(id, parsed.page);
  // 最後のページより先なら、最後のページへ移す
  if (parsed.page > movements.meta.last_page) {
    redirect(
      withQuery(detailPath, buildQueryString({}, movements.meta.last_page)),
    );
  }

  return (
    <div className="space-y-6">
      <nav aria-label="パンくず" className="text-sm text-zinc-500">
        <Link
          href="/products"
          className="text-primary-600 hover:text-primary-700"
        >
          商品・在庫
        </Link>
        <span aria-hidden="true"> › </span>
        <span aria-current="page">{product.code}</span>
      </nav>
      <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-3">
            <h1 className="text-2xl font-bold tracking-tight break-words sm:text-3xl">
              {product.name}
            </h1>
            {product.is_low_stock && <Badge tone="danger">在庫不足</Badge>}
            {product.archived_at !== null && <Badge>アーカイブ</Badge>}
          </div>
          <p className="mt-2 text-sm text-zinc-500">
            最終更新 {formatDateTime(product.updated_at)}
          </p>
        </div>
        <ProductActions product={product} />
      </div>
      <Card>
        <h2 className="mb-4 text-base font-semibold">基本情報</h2>
        <dl className="grid gap-4 sm:grid-cols-2">
          <InfoItem label="商品コード" value={product.code} />
          <InfoItem
            label="単価（税抜）"
            value={formatYen(product.unit_price)}
          />
          <InfoItem
            label="在庫数"
            value={product.stock_quantity.toLocaleString("ja-JP")}
          />
          <InfoItem
            label="発注点"
            value={product.reorder_point.toLocaleString("ja-JP")}
          />
          <div className="sm:col-span-2">
            <InfoItem label="メモ" value={product.memo} />
          </div>
        </dl>
      </Card>
      <section aria-labelledby="stock-movements" className="space-y-3">
        <h2 id="stock-movements" className="text-base font-semibold">
          在庫の増減履歴
        </h2>
        <StockMovementsTable movements={movements.data} />
        <Pagination meta={movements.meta} />
      </section>
    </div>
  );
}

export default function ProductPage(props: ProductPageProps) {
  return (
    <Suspense fallback={<ListSkeleton />}>
      <ProductContent {...props} />
    </Suspense>
  );
}
