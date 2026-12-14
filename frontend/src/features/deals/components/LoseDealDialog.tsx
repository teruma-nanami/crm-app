"use client";

import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { FormField } from "@/components/elements/forms/FormField";
import { Select } from "@/components/elements/forms/Select";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { loseDeal } from "@/features/deals/api/deals";
import {
  LOST_NOTE_MAX_LENGTH,
  LOST_REASON_LABELS,
} from "@/features/deals/constants";
import type { DealDetail } from "@/features/deals/types";
import { ApiError, ValidationError } from "@/lib/errors";

type LoseDealDialogProps = {
  deal: DealDetail;
  onClose: () => void;
};

const REASON_REQUIRED_MESSAGE = "失注の理由を選んでください";

/** 失注にするダイアログ。理由を必ず選び、補足を書ける */
export function LoseDealDialog({ deal, onClose }: LoseDealDialogProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [reason, setReason] = useState("");
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    if (reason === "") {
      setErrors({ lost_reason: [REASON_REQUIRED_MESSAGE] });
      return;
    }
    setErrors({});
    setFormError(null);
    setSubmitting(true);

    try {
      await loseDeal(deal.id, {
        lost_reason: Number(reason),
        lost_note: note.trim() === "" ? null : note.trim(),
      });
      showToast("商談を失注にしました");
      onClose();
      router.refresh();
    } catch (error) {
      if (error instanceof ValidationError) {
        setErrors(error.errors);
        if (
          error.errors.lost_reason === undefined &&
          error.errors.lost_note === undefined
        ) {
          setFormError(error.message);
        }
      } else {
        setFormError(
          error instanceof ApiError
            ? error.message
            : "失注にできませんでした。時間をおいてもう一度お試しください",
        );
      }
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
      title="商談を失注にしますか？"
      description={`「${deal.name}」を失注にします。理由を選んでください。`}
    >
      <form onSubmit={handleSubmit} noValidate className="space-y-4">
        {formError && (
          <p role="alert" className="text-sm text-red-700">
            {formError}
          </p>
        )}
        <FormField
          id="lost_reason"
          label="失注の理由"
          required
          error={errors.lost_reason?.[0]}
        >
          <Select
            id="lost_reason"
            required
            invalid={Boolean(errors.lost_reason)}
            aria-describedby={
              errors.lost_reason ? "lost_reason-error" : undefined
            }
            value={reason}
            onChange={(event) => setReason(event.target.value)}
          >
            <option value="">選択してください</option>
            {Object.entries(LOST_REASON_LABELS).map(([value, label]) => (
              <option key={value} value={value}>
                {label}
              </option>
            ))}
          </Select>
        </FormField>
        <FormField
          id="lost_note"
          label="補足"
          hint={`${note.length} / ${LOST_NOTE_MAX_LENGTH}文字`}
          error={errors.lost_note?.[0]}
        >
          <Textarea
            id="lost_note"
            rows={3}
            invalid={Boolean(errors.lost_note)}
            aria-describedby={errors.lost_note ? "lost_note-error" : undefined}
            value={note}
            onChange={(event) => setNote(event.target.value)}
          />
        </FormField>
        <div className="flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            キャンセル
          </Button>
          <Button type="submit" variant="danger" loading={submitting}>
            失注にする
          </Button>
        </div>
      </form>
    </Dialog>
  );
}
