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
import { fetchQuotes } from "@/features/quotes/api/quotesServer";
import { QuotesTable } from "@/features/quotes/components/QuotesTable";
import { QUOTE_STATUS_LABELS } from "@/features/quotes/constants";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/quotes";

const FIELDS: Record<string, FieldSpec> = {
  q: { kind: "text", maxLength: 100 },
  status: { kind: "enum", values: Object.keys(QUOTE_STATUS_LABELS) },
  include_superseded: { kind: "enum", values: ["1"] },
};

const SORTABLE = ["number", "issue_date", "total"];

const FILTERS: FilterField[] = [
  {
    type: "select",
    name: "status",
    label: "状態",
    allLabel: "すべての状態",
    options: Object.entries(QUOTE_STATUS_LABELS).map(([value, label]) => ({
      value,
      label,
    })),
  },
];

type QuotesPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function QuotesContent({ searchParams }: QuotesPageProps) {
  const parsed = parseListQuery(await searchParams, FIELDS, SORTABLE);
  if (!parsed.clean) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(parsed.params, parsed.page)),
    );
  }

  const quotes = await fetchQuotes(
    buildQueryString(parsed.params, parsed.page),
  );
  // 最後のページより先なら、最後のページへ移す
  if (parsed.page > quotes.meta.last_page) {
    redirect(
      withQuery(
        LIST_PATH,
        buildQueryString(parsed.params, quotes.meta.last_page),
      ),
    );
  }

  return (
    <div className="space-y-6">
      <SearchBar label="番号・件名・会社名で検索" />
      <FilterBar fields={FILTERS} />
      <IncludeArchivedToggle name="include_superseded" label="旧版を含む" />
      <QuotesTable
        quotes={quotes.data}
        sortable
        filtered={Object.keys(parsed.params).some((key) => key !== "sort")}
      />
      <Pagination meta={quotes.meta} />
    </div>
  );
}

export default function QuotesPage({ searchParams }: QuotesPageProps) {
  return (
    <>
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">見積</h1>
        <p className="mt-2 text-sm text-zinc-500">
          見積の状態を確認できます。見積は商談の詳細から作成します。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <QuotesContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
