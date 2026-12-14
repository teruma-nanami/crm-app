"use client";

import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import {
  EntityPicker,
  type PickerOption,
} from "@/components/elements/forms/EntityPicker";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Select } from "@/components/elements/forms/Select";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import {
  createActivity,
  updateActivity,
} from "@/features/activities/api/activities";
import {
  ACTIVITY_CONTENT_MAX_LENGTH,
  ACTIVITY_TYPE,
  ACTIVITY_TYPE_LABELS,
} from "@/features/activities/constants";
import type { ActivityInput, ActivityRow } from "@/features/activities/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";
import { toDateTimeLocalValue } from "@/utils/formatDateTime";

type ActivityFormProps = {
  companyId: string;
  /** 指定すると編集、なければ新規追加 */
  activity?: ActivityRow;
  /** 編集の保存後、またはキャンセルしたとき */
  onFinish?: () => void;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = ["type", "occurred_at", "contact_id", "deal_id", "content"];

const TYPE_OPTIONS = [
  ACTIVITY_TYPE.PHONE,
  ACTIVITY_TYPE.VISIT,
  ACTIVITY_TYPE.EMAIL,
  ACTIVITY_TYPE.ONLINE_MEETING,
  ACTIVITY_TYPE.OTHER,
];

/** 活動メモを追加・編集するフォーム。企業詳細の「活動メモ」タブで、その場で使う */
export function ActivityForm({
  companyId,
  activity,
  onFinish,
}: ActivityFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const isEdit = activity !== undefined;
  const prefix = `activity-${activity?.id ?? "new"}`;
  const [type, setType] = useState(
    String(activity?.type ?? ACTIVITY_TYPE.PHONE),
  );
  const [occurredAt, setOccurredAt] = useState(() =>
    toDateTimeLocalValue(activity?.occurred_at ?? new Date().toISOString()),
  );
  const [content, setContent] = useState(activity?.content ?? "");
  const [contact, setContact] = useState<PickerOption | null>(
    activity?.contact ?? null,
  );
  const [deal, setDeal] = useState<PickerOption | null>(activity?.deal ?? null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function buildInput(): ActivityInput {
    const input: ActivityInput = {
      contact_id: contact?.id ?? null,
      deal_id: deal?.id ?? null,
      type: Number(type),
      occurred_at: occurredAt,
      content,
    };
    if (isEdit) {
      input.lock_version = activity.lock_version;
    } else {
      input.company_id = companyId;
    }
    return input;
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setErrors({});
    setFormError(null);
    setConflict(null);
    setSubmitting(true);

    try {
      if (isEdit) {
        await updateActivity(activity.id, buildInput());
      } else {
        await createActivity(buildInput());
        // 続けて追加できるよう、内容と日時を入れ直す
        setContent("");
        setOccurredAt(toDateTimeLocalValue(new Date().toISOString()));
        setContact(null);
        setDeal(null);
      }
      showToast(isEdit ? "活動メモを更新しました" : "活動メモを追加しました");
      router.refresh();
      onFinish?.();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        if (!FIELD_NAMES.some((name) => error.errors[name] !== undefined)) {
          setFormError(error.message);
        }
      } else if (error instanceof ApiError) {
        setFormError(error.message);
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
      }
    }
    setSubmitting(false);
  }

  function describedBy(name: string): string | undefined {
    return errors[name] ? `${prefix}-${name}-error` : undefined;
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-4">
      {conflict && <ConflictAlert message={conflict} />}
      {formError && (
        <p
          role="alert"
          className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          {formError}
        </p>
      )}
      <div className="grid gap-4 sm:grid-cols-3">
        <FormField
          id={`${prefix}-type`}
          label="種類"
          required
          error={errors.type?.[0]}
        >
          <Select
            id={`${prefix}-type`}
            required
            invalid={Boolean(errors.type)}
            aria-describedby={describedBy("type")}
            value={type}
            onChange={(event) => setType(event.target.value)}
          >
            {TYPE_OPTIONS.map((option) => (
              <option key={option} value={option}>
                {ACTIVITY_TYPE_LABELS[option]}
              </option>
            ))}
          </Select>
        </FormField>
        <FormField
          id={`${prefix}-occurred_at`}
          label="日時"
          required
          error={errors.occurred_at?.[0]}
        >
          <Input
            id={`${prefix}-occurred_at`}
            type="datetime-local"
            required
            invalid={Boolean(errors.occurred_at)}
            aria-describedby={describedBy("occurred_at")}
            value={occurredAt}
            onChange={(event) => setOccurredAt(event.target.value)}
          />
        </FormField>
        <FormField
          id={`${prefix}-contact_id`}
          label="担当者"
          error={errors.contact_id?.[0]}
        >
          <EntityPicker
            id={`${prefix}-contact_id`}
            endpoint="/api/contacts"
            params={{ company_id: companyId }}
            placeholder="この企業の担当者から選ぶ"
            value={contact}
            onChange={setContact}
            invalid={Boolean(errors.contact_id)}
            aria-describedby={describedBy("contact_id")}
          />
        </FormField>
      </div>
      <FormField
        id={`${prefix}-deal_id`}
        label="商談"
        error={errors.deal_id?.[0]}
      >
        <EntityPicker
          id={`${prefix}-deal_id`}
          endpoint="/api/deals"
          params={{ company_id: companyId }}
          placeholder="この企業の商談から選ぶ"
          value={deal}
          onChange={setDeal}
          invalid={Boolean(errors.deal_id)}
          aria-describedby={describedBy("deal_id")}
        />
      </FormField>
      <FormField
        id={`${prefix}-content`}
        label="内容"
        required
        hint={`${content.length} / ${ACTIVITY_CONTENT_MAX_LENGTH}文字`}
        error={errors.content?.[0]}
      >
        <Textarea
          id={`${prefix}-content`}
          rows={4}
          required
          invalid={Boolean(errors.content)}
          aria-describedby={describedBy("content")}
          value={content}
          onChange={(event) => setContent(event.target.value)}
        />
      </FormField>
      <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
        {isEdit && (
          <Button variant="secondary" onClick={onFinish} disabled={submitting}>
            キャンセル
          </Button>
        )}
        <Button type="submit" loading={submitting}>
          {isEdit ? "変更を保存する" : "活動メモを追加する"}
        </Button>
      </div>
    </form>
  );
}
