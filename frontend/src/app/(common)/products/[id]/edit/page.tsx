import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchProduct } from "@/features/products/api/productsServer";
import { ProductForm } from "@/features/products/components/ProductForm";
import { ApiError } from "@/lib/errors";

const NOT_FOUND = 404;

type EditProductPageProps = {
  params: Promise<{ id: string }>;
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

async function EditProductContent({ params }: EditProductPageProps) {
  const { id } = await params;
  const product = await loadProduct(id);

  // 管理者だけが編集できる（API の更新も 403 になる）
  if (!product.can.update) {
    return (
      <Forbidden
        backHref={`/products/${encodeURIComponent(id)}`}
        backLabel="商品の詳細へ戻る"
      />
    );
  }

  return <ProductForm product={product} />;
}

export default function EditProductPage({ params }: EditProductPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          商品を編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          商品の情報を変更します。在庫数は「入庫」「棚卸し」で変更します。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditProductContent params={params} />
      </Suspense>
    </div>
  );
}
