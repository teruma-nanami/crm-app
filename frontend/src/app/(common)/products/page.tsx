import { redirect } from "next/navigation";
import { Suspense } from "react";
import {
  FilterBar,
  type FilterField,
} from "@/components/elements/list/FilterBar";
import { IncludeArchivedToggle } from "@/components/elements/list/IncludeArchivedToggle";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import { SearchBar } from "@/components/elements/list/SearchBar";
import { fetchProducts } from "@/features/products/api/productsServer";
import { CreateProductLink } from "@/features/products/components/CreateProductLink";
import { ProductsTable } from "@/features/products/components/ProductsTable";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/products";

const FIELDS: Record<string, FieldSpec> = {
  q: { kind: "text", maxLength: 100 },
  low_stock: { kind: "enum", values: ["1"] },
  include_archived: { kind: "enum", values: ["1"] },
};

const SORTABLE = ["code", "name", "stock_quantity"];

const FILTERS: FilterField[] = [
  {
    type: "select",
    name: "low_stock",
    label: "在庫",
    allLabel: "すべての商品",
    options: [{ value: "1", label: "在庫不足だけ" }],
  },
];

type ProductsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function ProductsContent({ searchParams }: ProductsPageProps) {
  const parsed = parseListQuery(await searchParams, FIELDS, SORTABLE);
  if (!parsed.clean) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(parsed.params, parsed.page)),
    );
  }

  const products = await fetchProducts(
    buildQueryString(parsed.params, parsed.page),
  );
  // 最後のページより先なら、最後のページへ移す
  if (parsed.page > products.meta.last_page) {
    redirect(
      withQuery(
        LIST_PATH,
        buildQueryString(parsed.params, products.meta.last_page),
      ),
    );
  }

  return (
    <div className="space-y-6">
      <SearchBar label="商品コード・商品名で検索" />
      <FilterBar fields={FILTERS} />
      <IncludeArchivedToggle />
      <ProductsTable
        products={products.data}
        filtered={Object.keys(parsed.params).some((key) => key !== "sort")}
      />
      <Pagination meta={products.meta} />
    </div>
  );
}

export default function ProductsPage({ searchParams }: ProductsPageProps) {
  return (
    <>
      <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
            商品・在庫
          </h1>
          <p className="mt-2 text-sm text-zinc-500">
            商品の在庫数を確認し、入庫や棚卸しで増減を記録できます。
          </p>
        </div>
        <CreateProductLink />
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <ProductsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
