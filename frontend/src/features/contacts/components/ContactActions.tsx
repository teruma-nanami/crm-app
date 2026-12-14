"use client";

import { Archive, ArchiveRestore, Pencil, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import {
  archiveContact,
  deleteContact,
  unarchiveContact,
} from "@/features/contacts/api/contacts";
import type { ContactDetail } from "@/features/contacts/types";
import { ApiError } from "@/lib/errors";

type ContactActionsProps = {
  contact: ContactDetail;
};

/** 担当者詳細の操作ボタン。`can` が true の操作だけを出す */
export function ContactActions({ contact }: ContactActionsProps) {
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
        ? archiveContact(contact.id)
        : unarchiveContact(contact.id));
      showToast(
        archive ? "担当者をアーカイブしました" : "アーカイブを解除しました",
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
      await deleteContact(contact.id);
      showToast("担当者を削除しました");
      router.push(
        `/companies/${encodeURIComponent(contact.company.id)}?tab=contacts`,
      );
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

  const { can } = contact;
  if (!can.update && !can.archive && !can.unarchive && !can.delete) {
    return null;
  }

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-3">
        {can.update && (
          <Link
            href={`/contacts/${encodeURIComponent(contact.id)}/edit`}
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
          title="担当者を削除しますか？"
          description={`「${contact.name}」を削除します。この操作は元に戻せません。`}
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
