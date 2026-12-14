"use client";

import { Pencil, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Badge } from "@/components/elements/Badge";
import { Button } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import { deleteActivity } from "@/features/activities/api/activities";
import { ActivityForm } from "@/features/activities/components/ActivityForm";
import { ACTIVITY_TYPE_LABELS } from "@/features/activities/constants";
import type { ActivityRow } from "@/features/activities/types";
import { ApiError } from "@/lib/errors";
import { formatDateTime } from "@/utils/formatDateTime";

type ActivityItemProps = {
  activity: ActivityRow;
};

/** 活動メモの1件。「編集」「削除」は `can` が true のときだけ出す */
export function ActivityItem({ activity }: ActivityItemProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [editing, setEditing] = useState(false);
  const [confirmingDelete, setConfirmingDelete] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  async function handleDelete() {
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setError(null);
    try {
      await deleteActivity(activity.id);
      showToast("活動メモを削除しました");
      setConfirmingDelete(false);
      router.refresh();
    } catch (caught) {
      setError(
        caught instanceof ApiError
          ? caught.message
          : "削除に失敗しました。時間をおいてもう一度お試しください",
      );
    }
    setSubmitting(false);
  }

  if (editing) {
    return (
      <li className="p-4">
        <ActivityForm
          companyId={activity.company_id}
          activity={activity}
          onFinish={() => setEditing(false)}
        />
      </li>
    );
  }

  const { can } = activity;

  return (
    <li className="space-y-2 p-4">
      <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
        <Badge tone="primary">
          {ACTIVITY_TYPE_LABELS[activity.type] ?? "不明"}
        </Badge>
        <time dateTime={activity.occurred_at} className="text-sm font-medium">
          {formatDateTime(activity.occurred_at).slice(0, 16)}
        </time>
        <span className="text-sm text-zinc-500">
          記録：{activity.user.name}
        </span>
        {activity.contact !== null && (
          <Link
            href={`/contacts/${encodeURIComponent(activity.contact.id)}`}
            className="text-sm font-medium text-primary-600 hover:text-primary-700"
          >
            {activity.contact.name}
          </Link>
        )}
        {activity.deal !== null && (
          <Link
            href={`/deals/${encodeURIComponent(activity.deal.id)}`}
            className="text-sm font-medium text-primary-600 hover:text-primary-700"
          >
            商談：{activity.deal.name}
          </Link>
        )}
      </div>
      <p className="text-sm break-words whitespace-pre-wrap">
        {activity.content}
      </p>
      {(can.update || can.delete) && (
        <div className="flex gap-2">
          {can.update && (
            <Button
              variant="secondary"
              onClick={() => setEditing(true)}
              aria-label={`${formatDateTime(activity.occurred_at).slice(0, 16)}の活動メモを編集`}
            >
              <Pencil aria-hidden="true" className="size-4" />
              編集
            </Button>
          )}
          {can.delete && (
            <Button
              variant="secondary"
              onClick={() => {
                setError(null);
                setConfirmingDelete(true);
              }}
              aria-label={`${formatDateTime(activity.occurred_at).slice(0, 16)}の活動メモを削除`}
            >
              <Trash2 aria-hidden="true" className="size-4" />
              削除
            </Button>
          )}
        </div>
      )}
      {confirmingDelete && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && !submitting) {
              setConfirmingDelete(false);
            }
          }}
          title="活動メモを削除しますか？"
          description="この操作は元に戻せません。"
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
    </li>
  );
}
