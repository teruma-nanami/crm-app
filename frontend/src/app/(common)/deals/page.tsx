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
import { USER_ROLE } from "@/constants/userRole";
import { fetchDealBoard, fetchDeals } from "@/features/deals/api/dealsServer";
import { CreateDealLink } from "@/features/deals/components/CreateDealLink";
import { DealBoard } from "@/features/deals/components/DealBoard";
import { DealViewSwitch } from "@/features/deals/components/DealViewSwitch";
import { DealsTable } from "@/features/deals/components/DealsTable";
import {
  DEAL_STAGE_LABELS,
  OPEN_DEAL_STAGES,
} from "@/features/deals/constants";
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { fetchAllUsers } from "@/features/users/api/usersServer";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/deals";

const FIELDS: Record<string, FieldSpec> = {
  view: { kind: "enum", values: ["table", "board"] },
  q: { kind: "text", maxLength: 100 },
  stage: { kind: "enum", values: OPEN_DEAL_STAGES.concat(6, 7).map(String) },
  owner_id: { kind: "id" },
  department_id: { kind: "id" },
  include_archived: { kind: "enum", values: ["1"] },
};

const SORTABLE = ["name", "amount", "expected_close_date", "updated_at"];

/** ボードでは使わない URL のクエリ */
const TABLE_ONLY_KEYS = ["stage", "include_archived", "sort"];

type DealsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function DealsContent({ searchParams }: DealsPageProps) {
  const parsed = parseListQuery(await searchParams, FIELDS, SORTABLE);
  const view = parsed.params.view === "board" ? "board" : "table";
  const params = { ...parsed.params };
  delete params.view;
  let { clean } = parsed;

  // ボードで使わない条件は取り除いた URL へ移す
  if (view === "board") {
    for (const key of TABLE_ONLY_KEYS) {
      if (key in params) {
        delete params[key];
        clean = false;
      }
    }
  }
  const withView = (page: number) =>
    buildQueryString(view === "board" ? { view, ...params } : params, page);
  if (!clean) {
    redirect(withQuery(LIST_PATH, withView(parsed.page)));
  }

  const [departments, users] = await Promise.all([
    fetchDepartments(),
    fetchAllUsers("is_active=1&sort=name"),
  ]);

  const ownerOptions = users
    .filter((user) => user.role !== USER_ROLE.VIEWER)
    .map((user) => ({ value: user.id, label: user.name }));
  // 無効化された元担当などが URL にあるときは、選択中として候補へ足す
  const ownerId = params.owner_id;
  if (ownerId !== undefined && !ownerOptions.some((o) => o.value === ownerId)) {
    ownerOptions.push({ value: ownerId, label: "（選択中のユーザー）" });
  }

  const filters: FilterField[] = [
    ...(view === "table"
      ? [
          {
            type: "select",
            name: "stage",
            label: "ステージ",
            allLabel: "すべてのステージ",
            options: Object.entries(DEAL_STAGE_LABELS).map(
              ([value, label]) => ({ value, label }),
            ),
          } satisfies FilterField,
        ]
      : []),
    {
      type: "select",
      name: "owner_id",
      label: "担当営業",
      allLabel: "すべての担当営業",
      options: ownerOptions,
    },
    {
      type: "select",
      name: "department_id",
      label: "部署",
      allLabel: "すべての部署",
      options: departments.data.map((department) => ({
        value: department.id,
        label: department.name,
      })),
    },
  ];

  const header = (
    <div className="space-y-6">
      <DealViewSwitch current={view} />
      <SearchBar label="商談名で検索" />
      <FilterBar fields={filters} />
      {view === "table" && <IncludeArchivedToggle />}
    </div>
  );

  if (view === "board") {
    const boardQuery = buildQueryString(params);
    const board = await fetchDealBoard(boardQuery);
    return (
      <div className="space-y-6">
        {header}
        <DealBoard columns={board.data} query={boardQuery} />
      </div>
    );
  }

  const deals = await fetchDeals(buildQueryString(params, parsed.page));
  // 最後のページより先なら、最後のページへ移す
  if (parsed.page > deals.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(params, deals.meta.last_page)),
    );
  }

  return (
    <div className="space-y-6">
      {header}
      <DealsTable
        deals={deals.data}
        sortable
        filtered={Object.keys(params).some((key) => key !== "sort")}
      />
      <Pagination meta={deals.meta} />
    </div>
  );
}

export default function DealsPage({ searchParams }: DealsPageProps) {
  return (
    <>
      <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
            商談
          </h1>
          <p className="mt-2 text-sm text-zinc-500">
            商談をステージで管理し、表とボードで進み具合を見られます。
          </p>
        </div>
        <CreateDealLink />
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <DealsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
