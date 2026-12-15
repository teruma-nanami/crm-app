import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { USER_ROLE } from "@/constants/userRole";
import type { MeResponse } from "@/features/auth/types";
import { ProductForm } from "@/features/products/components/ProductForm";
import { fetchServer } from "@/lib/fetchServer";

/** 商品を登録できるのは管理者だけ。API でも拒否するため、ここは画面の入口の防御 */
async function NewProductContent() {
  const { data: me } = await fetchServer<MeResponse>("/api/me");
  if (me.role !== USER_ROLE.ADMIN) {
    return <Forbidden backHref="/products" backLabel="商品一覧へ戻る" />;
  }

  return <ProductForm />;
}

export default function NewProductPage() {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          商品を登録
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          新しい商品の情報を入力してください。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NewProductContent />
      </Suspense>
    </div>
  );
}
