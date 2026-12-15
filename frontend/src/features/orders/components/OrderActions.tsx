"use client";

import { Ban } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import { cancelOrder } from "@/features/orders/api/orders";
import type { OrderDetail } from "@/features/orders/types";
import { ApiError } from "@/lib/errors";

type OrderActionsProps = {
  order: OrderDetail;
};

const FALLBACK_ERROR = "操作に失敗しました。時間をおいてもう一度お試しください";

/** 受注詳細の操作ボタン。`can` が true の操作だけを出す */
export function OrderActions({ order }: OrderActionsProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [open, setOpen] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function handleCancel() {
    if (busy) {
      return;
    }
    setBusy(true);
    setError(null);
    try {
      await cancelOrder(order.id);
      setOpen(false);
      showToast("受注をキャンセルしました");
      router.refresh();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : FALLBACK_ERROR);
    }
    setBusy(false);
  }

  if (!order.can.cancel) {
    return null;
  }

  return (
    <div>
      <Button
        variant="danger"
        onClick={() => {
          setError(null);
          setOpen(true);
        }}
      >
        <Ban aria-hidden="true" className="size-4" />
        キャンセル
      </Button>
      {open && (
        <Dialog
          open
          onOpenChange={(next) => {
            if (!next && !busy) {
              setOpen(false);
            }
          }}
          title="受注をキャンセルしますか？"
          description={`「${order.number}」をキャンセルし、明細の商品の在庫を戻します。キャンセルした受注は元に戻せません。`}
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setOpen(false)}
                disabled={busy}
              >
                閉じる
              </Button>
              <Button
                variant="danger"
                onClick={() => void handleCancel()}
                loading={busy}
              >
                受注をキャンセルする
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
