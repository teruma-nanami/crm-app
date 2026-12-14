"use client";

import {
  Archive,
  ArchiveRestore,
  ClipboardCheck,
  PackagePlus,
  Pencil,
  Trash2,
} from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import {
  archiveProduct,
  deleteProduct,
  unarchiveProduct,
} from "@/features/products/api/products";
import { StockDialog } from "@/features/products/components/StockDialog";
import type { ProductDetail } from "@/features/products/types";
import { ApiError } from "@/lib/errors";

type ProductActionsProps = {
  product: ProductDetail;
};

type Dialogs = "stock-in" | "stocktake" | "delete" | null;

/** 商品詳細の操作ボタン。`can` が true の操作だけを出す */
export function ProductActions({ product }: ProductActionsProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [submitting, setSubmitting] = useState(false);
  const [dialog, setDialog] = useState<Dialogs>(null);
  const [error, setError] = useState<string | null>(null);

  async function changeArchive(archive: boolean) {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    try {
      await (archive
        ? archiveProduct(product.id)
        : unarchiveProduct(product.id));
      showToast(
        archive ? "商品をアーカイブしました" : "アーカイブを解除しました",
      );
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "操作に失敗しました。時間をおいてもう一度お試しください",
      );
    }
    setSubmitting(false);
  }

  async function handleDelete() {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    try {
      await deleteProduct(product.id);
      showToast("商品を削除しました");
      router.push("/products");
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "削除に失敗しました。時間をおいてもう一度お試しください",
      );
      setSubmitting(false);
    }
  }

  const { can } = product;
  if (!Object.values(can).some(Boolean)) {
    return null;
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-3">
        {can.update && (
          <Link
            href={`/products/${encodeURIComponent(product.id)}/edit`}
            className={buttonClassName("secondary")}
          >
            <Pencil aria-hidden="true" className="size-4" />
            編集
          </Link>
        )}
        {can.stockIn && (
          <Button variant="secondary" onClick={() => setDialog("stock-in")}>
            <PackagePlus aria-hidden="true" className="size-4" />
            入庫
          </Button>
        )}
        {can.stocktake && (
          <Button variant="secondary" onClick={() => setDialog("stocktake")}>
            <ClipboardCheck aria-hidden="true" className="size-4" />
            棚卸し
          </Button>
        )}
        {can.archive && (
          <Button
            variant="secondary"
            onClick={() => void changeArchive(true)}
            loading={submitting}
          >
            <Archive aria-hidden="true" className="size-4" />
            アーカイブ
          </Button>
        )}
        {can.unarchive && (
          <Button
            variant="secondary"
            onClick={() => void changeArchive(false)}
            loading={submitting}
          >
            <ArchiveRestore aria-hidden="true" className="size-4" />
            アーカイブを解除
          </Button>
        )}
        {can.delete && (
          <Button
            variant="danger"
            onClick={() => {
              setError(null);
              setDialog("delete");
            }}
            disabled={submitting}
          >
            <Trash2 aria-hidden="true" className="size-4" />
            削除
          </Button>
        )}
      </div>
      {error && dialog !== "delete" && (
        <p role="alert" className="text-sm text-red-700">
          {error}
        </p>
      )}
      {(dialog === "stock-in" || dialog === "stocktake") && (
        <StockDialog
          product={product}
          mode={dialog}
          onClose={() => setDialog(null)}
        />
      )}
      {dialog === "delete" && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && !submitting) {
              setDialog(null);
            }
          }}
          title="商品を削除しますか？"
          description={`「${product.name}」を削除します。この操作は元に戻せません。`}
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setDialog(null)}
                disabled={submitting}
              >
                キャンセル
              </Button>
              <Button
                variant="danger"
                onClick={() => void handleDelete()}
                loading={submitting}
              >
                削除する
              </Button>
            </>
          }
        >
          {error && (
            <p role="alert" className="text-sm text-red-700">
              {error}
            </p>
          )}
        </Dialog>
      )}
    </div>
  );
}
