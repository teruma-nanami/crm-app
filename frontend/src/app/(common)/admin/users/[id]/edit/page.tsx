import { notFound } from "next/navigation";
import { Suspense } from "react";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { fetchUser } from "@/features/users/api/usersServer";
import { UserForm } from "@/features/users/components/UserForm";
import { ApiError } from "@/lib/errors";

const NOT_FOUND = 404;

type EditUserPageProps = {
  params: Promise<{ id: string }>;
};

async function loadUser(id: string) {
  try {
    return await Promise.all([fetchUser(id), fetchDepartments()]);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

async function EditUserContent({ params }: EditUserPageProps) {
  const { id } = await params;
  const [user, departments] = await loadUser(id);

  return <UserForm user={user} departments={departments.data} />;
}

export default function EditUserPage({ params }: EditUserPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          ユーザーを編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          ユーザーの情報を変更します。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditUserContent params={params} />
      </Suspense>
    </div>
  );
}
