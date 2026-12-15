"use client";

import { ArrowDown, ArrowUp, Plus, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useRef, useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import {
  EntityPicker,
  type PickerOption,
} from "@/components/elements/forms/EntityPicker";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { createQuote, updateQuote } from "@/features/quotes/api/quotes";
import { QuoteTotals } from "@/features/quotes/components/QuoteTotals";
import {
  QUOTE_DEFAULT_VALID_DAYS,
  QUOTE_ITEM_NAME_MAX_LENGTH,
  QUOTE_ITEMS_MAX,
  QUOTE_NOTES_MAX_LENGTH,
  QUOTE_QUANTITY_MAX,
  QUOTE_SUBJECT_MAX_LENGTH,
  QUOTE_TAX_RATE,
  QUOTE_UNIT_PRICE_MAX,
} from "@/features/quotes/constants";
import type {
  QuoteDetail,
  QuoteInput,
  QuoteItemInput,
} from "@/features/quotes/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";
import { addDays } from "@/utils/dateInput";
import { calculateTotals } from "@/utils/calculateTotals";
import { formatYen } from "@/utils/formatYen";

type QuoteFormProps = {
  /** 新規作成のとき、見積を作る商談 */
  deal?: { id: string; name: string; companyName: string };
  /** 指定すると下書きの編集 */
  quote?: QuoteDetail;
  /** 今日の日付（`YYYY-MM-DD`）。発行日の初期値に使う */
  today: string;
};

/** 明細の1行の入力中の値。数値は入力欄の文字列のまま持つ */
type ItemDraft = {
  key: number;
  /** 既存の行を保つときの明細 ID */
  id?: number;
  kind: "product" | "free";
  product: PickerOption | null;
  name: string;
  quantity: string;
  unitPrice: string;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = ["subject", "issue_date", "valid_until", "notes", "items"];

function parseNumber(text: string): number {
  const value = Number(text);
  return Number.isFinite(value) ? value : 0;
}

function lineAmount(item: ItemDraft): number {
  return parseNumber(item.quantity) * parseNumber(item.unitPrice);
}

function toDraft(key: number, item: QuoteDetail["items"][number]): ItemDraft {
  return {
    key,
    id: item.id,
    kind: item.product_id === null ? "free" : "product",
    product:
      item.product_id === null
        ? null
        : { id: item.product_id, name: item.name },
    name: item.name,
    quantity: String(item.quantity),
    unitPrice: String(item.unit_price),
  };
}

export function QuoteForm({ deal, quote, today }: QuoteFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const isEdit = quote !== undefined;
  // 初期の行の key は 0 から順に振り、追加する行は続きの番号にする
  const nextKey = useRef(Math.max(quote?.items.length ?? 0, 1));

  const [subject, setSubject] = useState(quote?.subject ?? deal?.name ?? "");
  const [issueDate, setIssueDate] = useState(quote?.issue_date ?? today);
  const [validUntil, setValidUntil] = useState(
    quote?.valid_until ?? addDays(today, QUOTE_DEFAULT_VALID_DAYS),
  );
  // 有効期限を自分で変えたら、発行日を変えても自動では書き換えない
  const [validUntilEdited, setValidUntilEdited] = useState(isEdit);
  const [notes, setNotes] = useState(quote?.notes ?? "");
  const [items, setItems] = useState<ItemDraft[]>(() =>
    quote !== undefined && quote.items.length > 0
      ? quote.items.map((item, index) => toDraft(index, item))
      : [
          {
            key: 0,
            kind: "product",
            product: null,
            name: "",
            quantity: "1",
            unitPrice: "0",
          },
        ],
  );
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const totals = calculateTotals(items.map(lineAmount));

  function changeIssueDate(value: string) {
    setIssueDate(value);
    if (!validUntilEdited) {
      setValidUntil(addDays(value, QUOTE_DEFAULT_VALID_DAYS));
    }
  }

  function addItem(kind: ItemDraft["kind"]) {
    const key = nextKey.current++;
    setItems((current) => [
      ...current,
      {
        key,
        kind,
        product: null,
        name: "",
        quantity: "1",
        unitPrice: "0",
      },
    ]);
  }

  function updateItem(key: number, patch: Partial<ItemDraft>) {
    setItems((current) =>
      current.map((item) => (item.key === key ? { ...item, ...patch } : item)),
    );
  }

  function selectProduct(key: number, product: PickerOption | null) {
    // 商品を選ぶと単価の初期値を入れる（あとから変えられる）
    if (product === null) {
      updateItem(key, { product: null });
      return;
    }
    updateItem(key, {
      product,
      name: product.name,
      ...(product.unit_price === undefined
        ? {}
        : { unitPrice: String(product.unit_price) }),
    });
  }

  function moveItem(index: number, step: -1 | 1) {
    setItems((current) => {
      const target = index + step;
      if (target < 0 || target >= current.length) {
        return current;
      }
      const next = [...current];
      [next[index], next[target]] = [next[target], next[index]];
      return next;
    });
  }

  function removeItem(key: number) {
    setItems((current) => current.filter((item) => item.key !== key));
  }

  function buildItems(): QuoteItemInput[] {
    return items.map((item) => ({
      ...(item.id === undefined ? {} : { id: item.id }),
      product_id: item.kind === "product" ? (item.product?.id ?? null) : null,
      name: item.kind === "free" ? item.name.trim() : null,
      quantity: parseNumber(item.quantity),
      unit_price: parseNumber(item.unitPrice),
    }));
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    const missing: Record<string, string[]> = {};
    items.forEach((item, index) => {
      if (item.kind === "product" && item.product === null) {
        missing[`items.${index}.product_id`] = ["商品を選んでください"];
      }
      // 空欄を 0 円として保存しない（明示的に入力した 0 は通す）
      if (item.unitPrice.trim() === "") {
        missing[`items.${index}.unit_price`] = ["単価を入力してください"];
      }
    });
    if (Object.keys(missing).length > 0) {
      setErrors(missing);
      return;
    }

    setErrors({});
    setFormError(null);
    setConflict(null);
    setSubmitting(true);

    const input: QuoteInput = {
      subject: subject.trim(),
      issue_date: issueDate,
      valid_until: validUntil === "" ? null : validUntil,
      notes: notes.trim() === "" ? null : notes,
      items: buildItems(),
    };

    try {
      const saved = isEdit
        ? await updateQuote(quote.id, {
            ...input,
            lock_version: quote.lock_version,
          })
        : await createQuote({ ...input, deal_id: deal?.id });
      showToast(isEdit ? "見積を更新しました" : "見積を作成しました");
      router.push(`/quotes/${encodeURIComponent(saved.data.id)}`);
      router.refresh();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        const hasFieldError = Object.keys(error.errors).some(
          (key) => FIELD_NAMES.includes(key) || key.startsWith("items."),
        );
        if (!hasFieldError) {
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
    ? `/quotes/${encodeURIComponent(quote.id)}`
    : deal !== undefined
      ? `/deals/${encodeURIComponent(deal.id)}`
      : "/quotes";

  return (
    <form onSubmit={handleSubmit} noValidate>
      <div className="space-y-6">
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
          {deal !== undefined && (
            <p className="text-sm text-zinc-600">
              商談：<span className="font-medium">{deal.name}</span>（
              {deal.companyName}）
            </p>
          )}
          <FormField
            id="subject"
            label="件名"
            required
            error={errors.subject?.[0]}
          >
            <Input
              id="subject"
              required
              maxLength={QUOTE_SUBJECT_MAX_LENGTH}
              invalid={Boolean(errors.subject)}
              aria-describedby={describedBy("subject")}
              value={subject}
              onChange={(event) => setSubject(event.target.value)}
            />
          </FormField>
          <div className="grid gap-5 sm:grid-cols-2">
            <FormField
              id="issue_date"
              label="発行日"
              required
              error={errors.issue_date?.[0]}
            >
              <Input
                id="issue_date"
                type="date"
                required
                invalid={Boolean(errors.issue_date)}
                aria-describedby={describedBy("issue_date")}
                value={issueDate}
                onChange={(event) => changeIssueDate(event.target.value)}
              />
            </FormField>
            <FormField
              id="valid_until"
              label="有効期限"
              hint={`初期値は発行日の${QUOTE_DEFAULT_VALID_DAYS}日後`}
              error={errors.valid_until?.[0]}
            >
              <Input
                id="valid_until"
                type="date"
                invalid={Boolean(errors.valid_until)}
                aria-describedby={describedBy("valid_until")}
                value={validUntil}
                onChange={(event) => {
                  setValidUntil(event.target.value);
                  setValidUntilEdited(true);
                }}
              />
            </FormField>
          </div>
          <FormField id="notes" label="備考" error={errors.notes?.[0]}>
            <Textarea
              id="notes"
              rows={3}
              maxLength={QUOTE_NOTES_MAX_LENGTH}
              invalid={Boolean(errors.notes)}
              aria-describedby={describedBy("notes")}
              value={notes}
              onChange={(event) => setNotes(event.target.value)}
            />
          </FormField>
        </Card>

        <section aria-labelledby="quote-items-heading" className="space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 id="quote-items-heading" className="text-base font-semibold">
              明細（{items.length}／{QUOTE_ITEMS_MAX}行）
            </h2>
            <div className="flex flex-wrap gap-2">
              <Button
                variant="secondary"
                onClick={() => addItem("product")}
                disabled={items.length >= QUOTE_ITEMS_MAX}
              >
                <Plus aria-hidden="true" className="size-4" />
                商品の行を追加
              </Button>
              <Button
                variant="secondary"
                onClick={() => addItem("free")}
                disabled={items.length >= QUOTE_ITEMS_MAX}
              >
                <Plus aria-hidden="true" className="size-4" />
                自由入力の行を追加
              </Button>
            </div>
          </div>
          {errors.items && (
            <p id="items-error" role="alert" className="text-sm text-red-600">
              {errors.items[0]}
            </p>
          )}
          <ul className="space-y-3">
            {items.map((item, index) => {
              const prefix = `items.${index}`;
              const fieldId = (name: string) => `item-${item.key}-${name}`;
              const error = (name: string) => errors[`${prefix}.${name}`]?.[0];
              return (
                <li
                  key={item.key}
                  className="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm"
                >
                  <div className="mb-3 flex items-center justify-between gap-2">
                    <p className="text-sm font-medium text-zinc-700">
                      {index + 1}行目（
                      {item.kind === "product" ? "商品" : "自由入力"}）
                    </p>
                    <div className="flex gap-1">
                      <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`${index + 1}行目を上へ移動`}
                        disabled={index === 0}
                        onClick={() => moveItem(index, -1)}
                      >
                        <ArrowUp aria-hidden="true" className="size-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`${index + 1}行目を下へ移動`}
                        disabled={index === items.length - 1}
                        onClick={() => moveItem(index, 1)}
                      >
                        <ArrowDown aria-hidden="true" className="size-4" />
                      </Button>
                      <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`${index + 1}行目を削除`}
                        onClick={() => removeItem(item.key)}
                      >
                        <Trash2 aria-hidden="true" className="size-4" />
                      </Button>
                    </div>
                  </div>
                  <div className="grid gap-4 sm:grid-cols-6">
                    <div className="sm:col-span-3">
                      {item.kind === "product" ? (
                        <FormField
                          id={fieldId("product")}
                          label="商品"
                          required
                          error={error("product_id")}
                        >
                          <EntityPicker
                            id={fieldId("product")}
                            endpoint="/api/products"
                            placeholder="商品コード・商品名で検索"
                            value={item.product}
                            onChange={(product) =>
                              selectProduct(item.key, product)
                            }
                            invalid={Boolean(error("product_id"))}
                            aria-describedby={
                              error("product_id")
                                ? `${fieldId("product")}-error`
                                : undefined
                            }
                          />
                        </FormField>
                      ) : (
                        <FormField
                          id={fieldId("name")}
                          label="品名"
                          required
                          error={error("name")}
                        >
                          <Input
                            id={fieldId("name")}
                            required
                            maxLength={QUOTE_ITEM_NAME_MAX_LENGTH}
                            invalid={Boolean(error("name"))}
                            aria-describedby={
                              error("name")
                                ? `${fieldId("name")}-error`
                                : undefined
                            }
                            value={item.name}
                            onChange={(event) =>
                              updateItem(item.key, { name: event.target.value })
                            }
                          />
                        </FormField>
                      )}
                    </div>
                    <div className="sm:col-span-1">
                      <FormField
                        id={fieldId("quantity")}
                        label="数量"
                        required
                        error={error("quantity")}
                      >
                        <Input
                          id={fieldId("quantity")}
                          type="number"
                          inputMode="numeric"
                          min={1}
                          max={QUOTE_QUANTITY_MAX}
                          invalid={Boolean(error("quantity"))}
                          aria-describedby={
                            error("quantity")
                              ? `${fieldId("quantity")}-error`
                              : undefined
                          }
                          value={item.quantity}
                          onChange={(event) =>
                            updateItem(item.key, {
                              quantity: event.target.value,
                            })
                          }
                        />
                      </FormField>
                    </div>
                    <div className="sm:col-span-2">
                      <FormField
                        id={fieldId("unit-price")}
                        label="単価（税抜・円）"
                        required
                        error={error("unit_price")}
                      >
                        <Input
                          id={fieldId("unit-price")}
                          type="number"
                          inputMode="numeric"
                          min={0}
                          max={QUOTE_UNIT_PRICE_MAX}
                          invalid={Boolean(error("unit_price"))}
                          aria-describedby={
                            error("unit_price")
                              ? `${fieldId("unit-price")}-error`
                              : undefined
                          }
                          value={item.unitPrice}
                          onChange={(event) =>
                            updateItem(item.key, {
                              unitPrice: event.target.value,
                            })
                          }
                        />
                      </FormField>
                    </div>
                  </div>
                  {error("id") && (
                    <p role="alert" className="mt-2 text-xs text-red-600">
                      {error("id")}
                    </p>
                  )}
                  <p className="mt-3 text-right text-sm text-zinc-600">
                    金額（税抜）{" "}
                    <span className="font-medium tabular-nums">
                      {formatYen(lineAmount(item))}
                    </span>
                  </p>
                </li>
              );
            })}
          </ul>
          <Card className="space-y-2 p-4 sm:p-6">
            <QuoteTotals
              subtotal={totals.subtotal}
              taxAmount={totals.taxAmount}
              total={totals.total}
              taxRate={QUOTE_TAX_RATE}
            />
            <p className="text-right text-xs text-zinc-500">
              画面の金額は目安です。保存後はサーバーが計算した金額が表示されます。
            </p>
          </Card>
        </section>

        <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
          <Link href={cancelHref} className={buttonClassName("secondary")}>
            キャンセル
          </Link>
          <Button type="submit" loading={submitting}>
            {isEdit ? "変更を保存する" : "下書きを保存する"}
          </Button>
        </div>
      </div>
    </form>
  );
}
