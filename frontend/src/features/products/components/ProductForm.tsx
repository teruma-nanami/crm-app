"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { createProduct, updateProduct } from "@/features/products/api/products";
import {
  STOCK_QUANTITY_MAX,
  UNIT_PRICE_MAX,
} from "@/features/products/constants";
import type { ProductDetail, ProductInput } from "@/features/products/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";

type ProductFormProps = {
  /** 指定すると編集、なければ新規登録 */
  product?: ProductDetail;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = ["code", "name", "unit_price", "reorder_point", "memo"];

const MEMO_MAX_LENGTH = 2000;

export function ProductForm({ product }: ProductFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const isEdit = product !== undefined;
  const [code, setCode] = useState(product?.code ?? "");
  const [name, setName] = useState(product?.name ?? "");
  const [unitPrice, setUnitPrice] = useState(String(product?.unit_price ?? 0));
  const [reorderPoint, setReorderPoint] = useState(
    String(product?.reorder_point ?? 0),
  );
  const [memo, setMemo] = useState(product?.memo ?? "");
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setErrors({});
    setFormError(null);
    setConflict(null);
    setSubmitting(true);

    const input: ProductInput = {
      code: code.trim(),
      name: name.trim(),
      unit_price: unitPrice.trim() === "" ? null : Number(unitPrice),
      reorder_point: reorderPoint.trim() === "" ? null : Number(reorderPoint),
      memo: memo.trim() === "" ? null : memo,
    };
    if (isEdit) {
      input.lock_version = product.lock_version;
    }

    try {
      const saved = isEdit
        ? await updateProduct(product.id, input)
        : await createProduct(input);
      showToast(isEdit ? "商品を更新しました" : "商品を登録しました");
      router.push(`/products/${encodeURIComponent(saved.data.id)}`);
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
    ? `/products/${encodeURIComponent(product.id)}`
    : "/products";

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
          id="code"
          label="商品コード"
          required
          hint="ほかの商品と重複できません"
          error={errors.code?.[0]}
        >
          <Input
            id="code"
            required
            maxLength={50}
            invalid={Boolean(errors.code)}
            aria-describedby={describedBy("code")}
            value={code}
            onChange={(event) => setCode(event.target.value)}
          />
        </FormField>
        <FormField id="name" label="商品名" required error={errors.name?.[0]}>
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
          id="unit_price"
          label="単価（円・税抜）"
          required
          hint={`0〜${UNIT_PRICE_MAX.toLocaleString("ja-JP")}`}
          error={errors.unit_price?.[0]}
        >
          <Input
            id="unit_price"
            type="number"
            inputMode="numeric"
            required
            invalid={Boolean(errors.unit_price)}
            aria-describedby={describedBy("unit_price")}
            value={unitPrice}
            onChange={(event) => setUnitPrice(event.target.value)}
          />
        </FormField>
        <FormField
          id="reorder_point"
          label="発注点"
          required
          hint={`在庫数がこの数を下回ると「在庫不足」になります（0〜${STOCK_QUANTITY_MAX.toLocaleString("ja-JP")}）`}
          error={errors.reorder_point?.[0]}
        >
          <Input
            id="reorder_point"
            type="number"
            inputMode="numeric"
            required
            invalid={Boolean(errors.reorder_point)}
            aria-describedby={describedBy("reorder_point")}
            value={reorderPoint}
            onChange={(event) => setReorderPoint(event.target.value)}
          />
        </FormField>
        <FormField
          id="memo"
          label="メモ"
          hint={`${memo.length} / ${MEMO_MAX_LENGTH}文字`}
          error={errors.memo?.[0]}
        >
          <Textarea
            id="memo"
            rows={4}
            invalid={Boolean(errors.memo)}
            aria-describedby={describedBy("memo")}
            value={memo}
            onChange={(event) => setMemo(event.target.value)}
          />
        </FormField>
        {!isEdit && (
          <p className="text-xs text-zinc-500">
            在庫数は0で登録されます。登録後に「入庫」または「棚卸し」で変更します。
          </p>
        )}
        <div className="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-6 sm:flex-row sm:justify-end">
          <Link href={cancelHref} className={buttonClassName("secondary")}>
            キャンセル
          </Link>
          <Button type="submit" loading={submitting}>
            {isEdit ? "変更を保存する" : "商品を登録する"}
          </Button>
        </div>
      </Card>
    </form>
  );
}
