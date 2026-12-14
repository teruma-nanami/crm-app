"use client";

import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { FormField } from "@/components/elements/forms/FormField";
import { Select } from "@/components/elements/forms/Select";
import { useToast } from "@/components/elements/Toast";
import { reopenDeal } from "@/features/deals/api/deals";
import {
  DEAL_STAGE,
  DEAL_STAGE_LABELS,
  OPEN_DEAL_STAGES,
} from "@/features/deals/constants";
import type { DealDetail } from "@/features/deals/types";
import { ApiError } from "@/lib/errors";

type ReopenDealDialogProps = {
  deal: DealDetail;
  onClose: () => void;
};

/** 失注の取り消し（管理者だけ）。戻すステージを選ぶ */
export function ReopenDealDialog({ deal, onClose }: ReopenDealDialogProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [stage, setStage] = useState(String(DEAL_STAGE.FIRST_CONTACT));
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit() {
    if (submitting) {
      return;
    }
    setError(null);
    setSubmitting(true);
    try {
      await reopenDeal(deal.id, Number(stage));
      showToast("失注を取り消しました");
      onClose();
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "失注を取り消せませんでした。時間をおいてもう一度お試しください",
      );
      setSubmitting(false);
    }
  }

  return (
    <Dialog
      open
      onOpenChange={(open) => {
        if (!open && !submitting) {
          onClose();
        }
      }}
      title="失注を取り消しますか？"
      description={`「${deal.name}」を進行中のステージへ戻します。失注の理由と補足は消えます。`}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            キャンセル
          </Button>
          <Button onClick={() => void handleSubmit()} loading={submitting}>
            失注を取り消す
          </Button>
        </>
      }
    >
      <div className="space-y-4">
        {error && (
          <p role="alert" className="text-sm text-red-700">
            {error}
          </p>
        )}
        <FormField id="reopen_stage" label="戻すステージ" required>
          <Select
            id="reopen_stage"
            value={stage}
            onChange={(event) => setStage(event.target.value)}
          >
            {OPEN_DEAL_STAGES.map((option) => (
              <option key={option} value={option}>
                {DEAL_STAGE_LABELS[option]}
              </option>
            ))}
          </Select>
        </FormField>
      </div>
    </Dialog>
  );
}
