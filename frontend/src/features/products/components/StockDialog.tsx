"use client";

import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { useToast } from "@/components/elements/Toast";
import {
  stockInProduct,
  stocktakeProduct,
} from "@/features/products/api/products";
import {
  STOCK_NOTE_MAX_LENGTH,
  STOCK_QUANTITY_MAX,
} from "@/features/products/constants";
import type { ProductDetail } from "@/features/products/types";
import { ApiError, ValidationError } from "@/lib/errors";

type StockDialogProps = {
  product: ProductDetail;
  /** 入庫（増やす数）か、棚卸し（新しい在庫数）か */
  mode: "stock-in" | "stocktake";
  onClose: () => void;
};

const MODES = {
  "stock-in": {
    title: "入庫する",
    quantityLabel: "入庫数",
    min: 1,
    submitLabel: "入庫する",
    done: "入庫しました",
    request: stockInProduct,
  },
  stocktake: {
    title: "棚卸しする",
    quantityLabel: "棚卸し後の在庫数",
    min: 0,
    submitLabel: "棚卸しする",
    done: "棚卸しをしました",
    request: stocktakeProduct,
  },
} as const;

/** 入庫・棚卸しのダイアログ。数量と理由（任意）を入力する */
export function StockDialog({ product, mode, onClose }: StockDialogProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const config = MODES[mode];
  const [quantity, setQuantity] = useState(
    mode === "stocktake" ? String(product.stock_quantity) : "",
  );
  const [note, setNote] = useState("");
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setErrors({});
    setFormError(null);
    setSubmitting(true);

    try {
      await config.request(product.id, {
        quantity: quantity.trim() === "" ? null : Number(quantity),
        note: note.trim() === "" ? null : note.trim(),
      });
      showToast(config.done);
      onClose();
      router.refresh();
    } catch (error) {
      if (error instanceof ValidationError) {
        setErrors(error.errors);
        if (
          error.errors.quantity === undefined &&
          error.errors.note === undefined
        ) {
          setFormError(error.message);
        }
      } else {
        setFormError(
          error instanceof ApiError
            ? error.message
            : "操作に失敗しました。時間をおいてもう一度お試しください",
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
      title={config.title}
      description={`「${product.name}」の現在の在庫は ${product.stock_quantity.toLocaleString("ja-JP")} です。`}
    >
      <form onSubmit={handleSubmit} noValidate className="space-y-4">
        {formError && (
          <p role="alert" className="text-sm text-red-700">
            {formError}
          </p>
        )}
        <FormField
          id="stock_quantity"
          label={config.quantityLabel}
          required
          hint={`${config.min}〜${STOCK_QUANTITY_MAX.toLocaleString("ja-JP")}`}
          error={errors.quantity?.[0]}
        >
          <Input
            id="stock_quantity"
            type="number"
            inputMode="numeric"
            required
            invalid={Boolean(errors.quantity)}
            aria-describedby={
              errors.quantity ? "stock_quantity-error" : undefined
            }
            value={quantity}
            onChange={(event) => setQuantity(event.target.value)}
          />
        </FormField>
        <FormField
          id="stock_note"
          label="理由"
          hint={`${note.length} / ${STOCK_NOTE_MAX_LENGTH}文字`}
          error={errors.note?.[0]}
        >
          <Input
            id="stock_note"
            maxLength={STOCK_NOTE_MAX_LENGTH}
            invalid={Boolean(errors.note)}
            aria-describedby={errors.note ? "stock_note-error" : undefined}
            value={note}
            onChange={(event) => setNote(event.target.value)}
          />
        </FormField>
        <div className="flex justify-end gap-3">
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            キャンセル
          </Button>
          <Button type="submit" loading={submitting}>
            {config.submitLabel}
          </Button>
        </div>
      </form>
    </Dialog>
  );
}
