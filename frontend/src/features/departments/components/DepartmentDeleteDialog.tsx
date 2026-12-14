"use client";

import { Trash2 } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { deleteDepartment } from "@/features/departments/api/departments";
import type { DepartmentRow } from "@/features/departments/types";
import { ApiError } from "@/lib/errors";

type DepartmentDeleteDialogProps = {
  department: DepartmentRow;
  onClose: () => void;
  /** 削除できた（呼び出し側が一覧を読み直して閉じる） */
  onDeleted: () => void;
};

/** 部署の削除の確認 */
export function DepartmentDeleteDialog({
  department,
  onClose,
  onDeleted,
}: DepartmentDeleteDialogProps) {
  const [error, setError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleDelete() {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);

    try {
      await deleteDepartment(department.id);
      onDeleted();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "削除に失敗しました。時間をおいてもう一度お試しください",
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
      title="部署を削除しますか？"
      description={`「${department.name}」を削除します。この操作は元に戻せません。`}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={submitting}>
            キャンセル
          </Button>
          <Button variant="danger" onClick={handleDelete} loading={submitting}>
            削除する
          </Button>
        </>
      }
    >
      <div className="flex items-center gap-3">
        <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
          <Trash2 aria-hidden="true" className="size-4" />
        </div>
        {error && (
          <p role="alert" className="text-sm text-red-700">
            {error}
          </p>
        )}
      </div>
    </Dialog>
  );
}
