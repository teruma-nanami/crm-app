"use client";

import {
  Archive,
  ArchiveRestore,
  CircleX,
  Pencil,
  Trash2,
  Undo2,
} from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import {
  archiveDeal,
  deleteDeal,
  unarchiveDeal,
} from "@/features/deals/api/deals";
import { LoseDealDialog } from "@/features/deals/components/LoseDealDialog";
import { ReopenDealDialog } from "@/features/deals/components/ReopenDealDialog";
import type { DealDetail } from "@/features/deals/types";
import { ApiError } from "@/lib/errors";

type DealActionsProps = {
  deal: DealDetail;
};

type Dialogs = "lose" | "reopen" | "delete" | null;

/** 商談詳細の操作ボタン。`can` が true の操作だけを出す */
export function DealActions({ deal }: DealActionsProps) {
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
      await (archive ? archiveDeal(deal.id) : unarchiveDeal(deal.id));
      showToast(
        archive ? "商談をアーカイブしました" : "アーカイブを解除しました",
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
      await deleteDeal(deal.id);
      showToast("商談を削除しました");
      router.push("/deals");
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

  const { can } = deal;
  if (!Object.values(can).some(Boolean)) {
    return null;
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-3">
        {can.update && (
          <Link
            href={`/deals/${encodeURIComponent(deal.id)}/edit`}
            className={buttonClassName("secondary")}
          >
            <Pencil aria-hidden="true" className="size-4" />
            編集
          </Link>
        )}
        {can.lose && (
          <Button variant="secondary" onClick={() => setDialog("lose")}>
            <CircleX aria-hidden="true" className="size-4" />
            失注にする
          </Button>
        )}
        {can.reopen && (
          <Button variant="secondary" onClick={() => setDialog("reopen")}>
            <Undo2 aria-hidden="true" className="size-4" />
            失注を取り消す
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
      {dialog === "lose" && (
        <LoseDealDialog deal={deal} onClose={() => setDialog(null)} />
      )}
      {dialog === "reopen" && (
        <ReopenDealDialog deal={deal} onClose={() => setDialog(null)} />
      )}
      {dialog === "delete" && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && !submitting) {
              setDialog(null);
            }
          }}
          title="商談を削除しますか？"
          description={`「${deal.name}」を削除します。この操作は元に戻せません。`}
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
