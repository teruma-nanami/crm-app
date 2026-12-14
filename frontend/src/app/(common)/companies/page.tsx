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
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { fetchCompanies } from "@/features/companies/api/companiesServer";
import { CompaniesTable } from "@/features/companies/components/CompaniesTable";
import { CreateCompanyLink } from "@/features/companies/components/CreateCompanyLink";
import {
  COMPANY_STATUS,
  COMPANY_STATUS_LABELS,
} from "@/features/companies/constants";
import { fetchAllUsers } from "@/features/users/api/usersServer";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/companies";

const FIELDS: Record<string, FieldSpec> = {
  q: { kind: "text", maxLength: 100 },
  status: {
    kind: "enum",
    values: [
      COMPANY_STATUS.PROSPECT,
      COMPANY_STATUS.ACTIVE,
      COMPANY_STATUS.DORMANT,
    ].map(String),
  },
  industry: { kind: "text", maxLength: 50 },
  owner_id: { kind: "id" },
  department_id: { kind: "id" },
  include_archived: { kind: "enum", values: ["1"] },
};

const SORTABLE = ["name", "status", "updated_at"];

type CompaniesPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function CompaniesContent({ searchParams }: CompaniesPageProps) {
  const { params, page, clean } = parseListQuery(
    await searchParams,
    FIELDS,
    SORTABLE,
  );
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString(params, page)));
  }

  const [companies, departments, users] = await Promise.all([
    fetchCompanies(buildQueryString(params, page)),
    fetchDepartments(),
    fetchAllUsers("is_active=1&sort=name"),
  ]);
  // 最後のページより先なら、最後のページへ移す
  if (page > companies.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(params, companies.meta.last_page)),
    );
  }

  const ownerOptions = users
    .filter((user) => user.role !== USER_ROLE.VIEWER)
    .map((user) => ({ value: user.id, label: user.name }));
  // 無効化された元担当などが URL にあるときは、選択中として候補へ足す
  const ownerId = params.owner_id;
  if (ownerId !== undefined && !ownerOptions.some((o) => o.value === ownerId)) {
    ownerOptions.push({ value: ownerId, label: "（選択中のユーザー）" });
  }

  const filters: FilterField[] = [
    {
      type: "select",
      name: "status",
      label: "区分",
      allLabel: "すべての区分",
      options: Object.entries(COMPANY_STATUS_LABELS).map(([value, label]) => ({
        value,
        label,
      })),
    },
    { type: "text", name: "industry", label: "業種", maxLength: 50 },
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

  return (
    <div className="space-y-6">
      <SearchBar label="会社名・電話で検索" />
      <FilterBar fields={filters} />
      <IncludeArchivedToggle />
      <CompaniesTable
        companies={companies.data}
        filtered={Object.keys(params).some((key) => key !== "sort")}
      />
      <Pagination meta={companies.meta} />
    </div>
  );
}

export default function CompaniesPage({ searchParams }: CompaniesPageProps) {
  return (
    <>
      <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
            企業
          </h1>
          <p className="mt-2 text-sm text-zinc-500">
            取引先の企業を、担当営業と区分で管理します。
          </p>
        </div>
        <CreateCompanyLink />
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <CompaniesContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
