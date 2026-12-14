import { Plus } from "lucide-react";
import Link from "next/link";
import { redirect } from "next/navigation";
import { Suspense } from "react";
import { buttonClassName } from "@/components/elements/Button";
import {
  FilterBar,
  type FilterField,
} from "@/components/elements/list/FilterBar";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import { SearchBar } from "@/components/elements/list/SearchBar";
import { USER_ROLE, USER_ROLE_LABELS } from "@/constants/userRole";
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { fetchUsers } from "@/features/users/api/usersServer";
import { UsersTable } from "@/features/users/components/UsersTable";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type FieldSpec,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/admin/users";

const FIELDS: Record<string, FieldSpec> = {
  q: { kind: "text", maxLength: 100 },
  department_id: { kind: "id" },
  role: {
    kind: "enum",
    values: [USER_ROLE.ADMIN, USER_ROLE.SALES, USER_ROLE.VIEWER].map(String),
  },
  is_active: { kind: "enum", values: ["1", "0"] },
};

const SORTABLE = ["name", "email", "role", "is_active"];

type UsersPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function UsersContent({ searchParams }: UsersPageProps) {
  const { params, page, clean } = parseListQuery(
    await searchParams,
    FIELDS,
    SORTABLE,
  );
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString(params, page)));
  }

  const [users, departments] = await Promise.all([
    fetchUsers(buildQueryString(params, page)),
    fetchDepartments(),
  ]);
  // 最後のページより先なら、最後のページへ移す
  if (page > users.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString(params, users.meta.last_page)),
    );
  }

  const filters: FilterField[] = [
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
    {
      type: "select",
      name: "role",
      label: "ロール",
      allLabel: "すべてのロール",
      options: Object.entries(USER_ROLE_LABELS).map(([value, label]) => ({
        value,
        label,
      })),
    },
    {
      type: "select",
      name: "is_active",
      label: "状態",
      allLabel: "すべての状態",
      options: [
        { value: "1", label: "有効" },
        { value: "0", label: "無効" },
      ],
    },
  ];

  return (
    <div className="space-y-6">
      <SearchBar label="氏名・メールアドレスで検索" />
      <FilterBar fields={filters} />
      <UsersTable
        users={users.data}
        filtered={Object.keys(params).some((key) => key !== "sort")}
      />
      <Pagination meta={users.meta} />
    </div>
  );
}

export default function UsersPage({ searchParams }: UsersPageProps) {
  return (
    <>
      <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
            ユーザー
          </h1>
          <p className="mt-2 text-sm text-zinc-500">
            ログインできるユーザーの登録と変更を行います。
          </p>
        </div>
        <Link href="/admin/users/new" className={buttonClassName("primary")}>
          <Plus aria-hidden="true" className="size-4" />
          ユーザーを追加
        </Link>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <UsersContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
