"use client";

import { Archive, ArchiveRestore, Pencil, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import {
  archiveCompany,
  deleteCompany,
  unarchiveCompany,
} from "@/features/companies/api/companies";
import type { CompanyDetail } from "@/features/companies/types";
import { ApiError } from "@/lib/errors";

type CompanyActionsProps = {
  company: CompanyDetail;
};

/** 企業詳細の操作ボタン。`can` が true の操作だけを出す */
export function CompanyActions({ company }: CompanyActionsProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [submitting, setSubmitting] = useState(false);
  const [confirmingDelete, setConfirmingDelete] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function changeArchive(archive: boolean) {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    try {
      await (archive
        ? archiveCompany(company.id)
        : unarchiveCompany(company.id));
      showToast(
        archive ? "企業をアーカイブしました" : "アーカイブを解除しました",
      );
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "操作に失敗しました。時間をおいてもう一度お試しください",
      );
    }
    setSubmitting(false);
  }

  async function handleDelete() {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    try {
      await deleteCompany(company.id);
      showToast("企業を削除しました");
      router.push("/companies");
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "削除に失敗しました。時間をおいてもう一度お試しください",
      );
      setSubmitting(false);
    }
  }

  const { can } = company;
  if (!can.update && !can.archive && !can.unarchive && !can.delete) {
    return null;
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-3">
        {can.update && (
          <Link
            href={`/companies/${encodeURIComponent(company.id)}/edit`}
            className={buttonClassName("secondary")}
          >
            <Pencil aria-hidden="true" className="size-4" />
            編集
          </Link>
        )}
        {can.archive && (
          <Button
            variant="secondary"
            onClick={() => void changeArchive(true)}
            loading={submitting}
          >
            <Archive aria-hidden="true" className="size-4" />
            アーカイブ
          </Button>
        )}
        {can.unarchive && (
          <Button
            variant="secondary"
            onClick={() => void changeArchive(false)}
            loading={submitting}
          >
            <ArchiveRestore aria-hidden="true" className="size-4" />
            アーカイブを解除
          </Button>
        )}
        {can.delete && (
          <Button
            variant="danger"
            onClick={() => {
              setError(null);
              setConfirmingDelete(true);
            }}
            disabled={submitting}
          >
            <Trash2 aria-hidden="true" className="size-4" />
            削除
          </Button>
        )}
      </div>
      {error && !confirmingDelete && (
        <p role="alert" className="text-sm text-red-700">
          {error}
        </p>
      )}
      {confirmingDelete && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && !submitting) {
              setConfirmingDelete(false);
            }
          }}
          title="企業を削除しますか？"
          description={`「${company.name}」を削除します。この操作は元に戻せません。`}
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setConfirmingDelete(false)}
                disabled={submitting}
              >
                キャンセル
              </Button>
              <Button
                variant="danger"
                onClick={() => void handleDelete()}
                loading={submitting}
              >
                削除する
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
