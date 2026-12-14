"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import {
  EntityPicker,
  type PickerOption,
} from "@/components/elements/forms/EntityPicker";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Select } from "@/components/elements/forms/Select";
import { useToast } from "@/components/elements/Toast";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";
import { createDeal, updateDeal } from "@/features/deals/api/deals";
import {
  DEAL_AMOUNT_MAX,
  DEAL_STAGE,
  DEAL_STAGE_LABELS,
  OPEN_DEAL_STAGES,
} from "@/features/deals/constants";
import type { DealDetail, DealInput } from "@/features/deals/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";

type DealFormProps = {
  /** 指定すると編集、なければ新規登録 */
  deal?: DealDetail;
  /** 新規登録で最初から入れておく企業（企業詳細の「商談を作成」から開いたとき） */
  initialCompany?: PickerOption;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = [
  "company_id",
  "contact_id",
  "owner_id",
  "name",
  "amount",
  "expected_close_date",
  "stage",
];

const REQUIRED_MESSAGES = {
  company_id: "企業を選んでください",
  owner_id: "担当営業を選んでください",
} as const;

export function DealForm({ deal, initialCompany }: DealFormProps) {
  const router = useRouter();
  const me = useMe();
  const { showToast } = useToast();
  const isEdit = deal !== undefined;
  const [company, setCompany] = useState<PickerOption | null>(
    deal?.company ?? initialCompany ?? null,
  );
  const [contact, setContact] = useState<PickerOption | null>(
    deal?.contact ?? null,
  );
  const [owner, setOwner] = useState<PickerOption | null>(
    deal?.owner ?? { id: me.id, name: me.name },
  );
  const [name, setName] = useState(deal?.name ?? "");
  const [amount, setAmount] = useState(String(deal?.amount ?? 0));
  const [expectedCloseDate, setExpectedCloseDate] = useState(
    deal?.expected_close_date ?? "",
  );
  const [stage, setStage] = useState(
    String(deal?.stage ?? DEAL_STAGE.FIRST_CONTACT),
  );
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function changeCompany(next: PickerOption | null) {
    setCompany(next);
    // 担当者は企業ごとに違うため、企業を変えたら選び直す
    setContact(null);
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    const missing: Record<string, string[]> = {};
    if (company === null) {
      missing.company_id = [REQUIRED_MESSAGES.company_id];
    }
    if (owner === null) {
      missing.owner_id = [REQUIRED_MESSAGES.owner_id];
    }
    if (company === null || owner === null) {
      setErrors(missing);
      return;
    }

    setErrors({});
    setFormError(null);
    setConflict(null);
    setSubmitting(true);

    const input: DealInput = {
      company_id: company.id,
      contact_id: contact?.id ?? null,
      owner_id: owner.id,
      name: name.trim(),
      amount: amount.trim() === "" ? null : Number(amount),
      expected_close_date: expectedCloseDate === "" ? null : expectedCloseDate,
      stage: Number(stage),
    };
    if (isEdit) {
      input.lock_version = deal.lock_version;
    }

    try {
      const saved = isEdit
        ? await updateDeal(deal.id, input)
        : await createDeal(input);
      showToast(isEdit ? "商談を更新しました" : "商談を登録しました");
      router.push(`/deals/${encodeURIComponent(saved.data.id)}`);
      router.refresh();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        if (!FIELD_NAMES.some((key) => error.errors[key] !== undefined)) {
          setFormError(error.message);
        }
      } else if (error instanceof ApiError) {
        setFormError(error.message);
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
      }
      setSubmitting(false);
    }
  }

  function describedBy(key: string): string | undefined {
    return errors[key] ? `${key}-error` : undefined;
  }

  const cancelHref = isEdit
    ? `/deals/${encodeURIComponent(deal.id)}`
    : initialCompany
      ? `/companies/${encodeURIComponent(initialCompany.id)}?tab=deals`
      : "/deals";

  return (
    <form onSubmit={handleSubmit} noValidate>
      <Card className="space-y-5">
        {conflict && <ConflictAlert message={conflict} />}
        {formError && (
          <p
            role="alert"
            className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {formError}
          </p>
        )}
        <FormField
          id="company_id"
          label="企業"
          required
          hint="名前で検索して選びます"
          error={errors.company_id?.[0]}
        >
          <EntityPicker
            id="company_id"
            endpoint="/api/companies"
            value={company}
            onChange={changeCompany}
            invalid={Boolean(errors.company_id)}
            aria-describedby={describedBy("company_id")}
          />
        </FormField>
        <FormField
          id="contact_id"
          label="担当者"
          hint={
            company === null
              ? "企業を選ぶと、その企業の担当者から選べます"
              : "この企業の担当者から選びます"
          }
          error={errors.contact_id?.[0]}
        >
          {company === null ? (
            <Input
              id="contact_id"
              disabled
              placeholder="先に企業を選んでください"
            />
          ) : (
            <EntityPicker
              key={company.id}
              id="contact_id"
              endpoint="/api/contacts"
              params={{ company_id: company.id }}
              placeholder="担当者を検索"
              value={contact}
              onChange={setContact}
              invalid={Boolean(errors.contact_id)}
              aria-describedby={describedBy("contact_id")}
            />
          )}
        </FormField>
        <FormField id="name" label="商談名" required error={errors.name?.[0]}>
          <Input
            id="name"
            required
            maxLength={100}
            invalid={Boolean(errors.name)}
            aria-describedby={describedBy("name")}
            value={name}
            onChange={(event) => setName(event.target.value)}
          />
        </FormField>
        <FormField
          id="amount"
          label="見込み金額（円）"
          hint={`0〜${DEAL_AMOUNT_MAX.toLocaleString("ja-JP")}`}
          error={errors.amount?.[0]}
        >
          <Input
            id="amount"
            type="number"
            inputMode="numeric"
            invalid={Boolean(errors.amount)}
            aria-describedby={describedBy("amount")}
            value={amount}
            onChange={(event) => setAmount(event.target.value)}
          />
        </FormField>
        <FormField
          id="expected_close_date"
          label="受注予定日"
          error={errors.expected_close_date?.[0]}
        >
          <Input
            id="expected_close_date"
            type="date"
            invalid={Boolean(errors.expected_close_date)}
            aria-describedby={describedBy("expected_close_date")}
            value={expectedCloseDate}
            onChange={(event) => setExpectedCloseDate(event.target.value)}
          />
        </FormField>
        <FormField
          id="stage"
          label="ステージ"
          required
          hint="受注は見積から、失注は「失注にする」から行います"
          error={errors.stage?.[0]}
        >
          <Select
            id="stage"
            required
            invalid={Boolean(errors.stage)}
            aria-describedby={describedBy("stage")}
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
        <FormField
          id="owner_id"
          label="担当営業"
          required
          hint="名前で検索して選びます"
          error={errors.owner_id?.[0]}
        >
          <EntityPicker
            id="owner_id"
            endpoint="/api/users"
            params={{ is_active: "1" }}
            isSelectable={(row) => row.role !== USER_ROLE.VIEWER}
            value={owner}
            onChange={setOwner}
            invalid={Boolean(errors.owner_id)}
            aria-describedby={describedBy("owner_id")}
          />
        </FormField>
        <div className="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-6 sm:flex-row sm:justify-end">
          <Link href={cancelHref} className={buttonClassName("secondary")}>
            キャンセル
          </Link>
          <Button type="submit" loading={submitting}>
            {isEdit ? "変更を保存する" : "商談を登録する"}
          </Button>
        </div>
      </Card>
    </form>
  );
}
