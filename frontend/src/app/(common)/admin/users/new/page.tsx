import { Suspense } from "react";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchDepartments } from "@/features/departments/api/departmentsServer";
import { UserForm } from "@/features/users/components/UserForm";

async function NewUserContent() {
  const departments = await fetchDepartments();

  return <UserForm departments={departments.data} />;
}

export default function NewUserPage() {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          ユーザーを追加
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          新しいユーザーの情報を入力してください。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewUserContent />
      </Suspense>
    </div>
  );
}
