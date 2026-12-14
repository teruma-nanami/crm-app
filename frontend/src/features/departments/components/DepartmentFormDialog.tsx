"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import {
  createDepartment,
  renameDepartment,
} from "@/features/departments/api/departments";
import type { DepartmentRow } from "@/features/departments/types";
import { ConflictError, ValidationError } from "@/lib/errors";

const FORM_ID = "department-form";

type DepartmentFormDialogProps = {
  /** 指定すると名前の変更、なければ新規作成 */
  department?: DepartmentRow;
  onClose: () => void;
  /** 保存に成功した（呼び出し側が一覧を読み直して閉じる） */
  onSaved: (message: string) => void;
};

/** 部署の作成・名前の変更。開くたびに作り直されるため、前回の入力やエラーは残らない */
export function DepartmentFormDialog({
  department,
  onClose,
  onSaved,
}: DepartmentFormDialogProps) {
  const isEdit = department !== undefined;
  const [name, setName] = useState(department?.name ?? "");
  const [error, setError] = useState<string | null>(null);
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    setFormError(null);
    setConflict(null);

    try {
      if (isEdit) {
        await renameDepartment(department.id, name, department.lock_version);
      } else {
        await createDepartment(name);
      }
      onSaved(isEdit ? "部署名を変更しました" : "部署を追加しました");
    } catch (caught) {
      if (caught instanceof ConflictError) {
        setConflict(caught.message);
      } else if (caught instanceof ValidationError) {
        const message = caught.errors.name?.[0];
        if (message === undefined) {
          setFormError(caught.message);
        } else {
          setError(message);
        }
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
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
      title={isEdit ? "部署名を変更" : "部署を追加"}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            キャンセル
          </Button>
          <Button type="submit" form={FORM_ID} loading={submitting}>
            {isEdit ? "変更を保存する" : "追加する"}
          </Button>
        </>
      }
    >
      <form
        id={FORM_ID}
        onSubmit={handleSubmit}
        noValidate
        className="space-y-4"
      >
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
          id="department-name"
          label="部署名"
          required
          hint="50文字以内で入力してください"
          error={error ?? undefined}
        >
          <Input
            id="department-name"
            required
            maxLength={50}
            invalid={error !== null}
            aria-describedby={error ? "department-name-error" : undefined}
            value={name}
            onChange={(event) => setName(event.target.value)}
          />
        </FormField>
      </form>
    </Dialog>
  );
}
