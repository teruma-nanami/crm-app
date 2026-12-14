import { redirect } from "next/navigation";
import { Suspense } from "react";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { DepartmentsManager } from "@/features/departments/components/DepartmentsManager";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/admin/departments";

type DepartmentsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function DepartmentsContent({ searchParams }: DepartmentsPageProps) {
  const { page, clean } = parseListQuery(await searchParams, {}, []);
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString({}, page)));
  }

  const departments = await fetchDepartments(buildQueryString({}, page));
  // 最後のページより先なら、最後のページへ移す
  if (page > departments.meta.last_page) {
    redirect(
      withQuery(LIST_PATH, buildQueryString({}, departments.meta.last_page)),
    );
  }

  return (
    <DepartmentsManager
      departments={departments.data}
      meta={departments.meta}
    />
  );
}

export default function DepartmentsPage({
  searchParams,
}: DepartmentsPageProps) {
  return (
    <>
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">部署</h1>
        <p className="mt-2 text-sm text-zinc-500">
          ユーザーが所属する部署を管理します。所属ユーザーがいる部署は削除できません。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <DepartmentsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
