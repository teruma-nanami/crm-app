"use client";

import { Bell, CheckCheck } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { EmptyState } from "@/components/elements/EmptyState";
import { useToast } from "@/components/elements/Toast";
import { markAllNotificationsRead } from "@/features/notifications/api/notifications";
import { useOpenNotification } from "@/features/notifications/hooks/useOpenNotification";
import { useBadges } from "@/features/notifications/providers/BadgesProvider";
import type { NotificationRow } from "@/features/notifications/types";
import { cn } from "@/utils/cn";
import { formatDateTime } from "@/utils/formatDateTime";

type NotificationListProps = {
  notifications: NotificationRow[];
};

/** 通知の一覧。クリックで既読にして対象へ移り、「すべて既読」で未読を0にする */
export function NotificationList({ notifications }: NotificationListProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const { refresh } = useBadges();
  const [submitting, setSubmitting] = useState(false);
  const openNotification = useOpenNotification();

  async function handleReadAll() {
    setSubmitting(true);
    try {
      await markAllNotificationsRead();
      await refresh();
      router.refresh();
      showToast("すべて既読にしました");
    } catch {
      showToast("既読にできませんでした。もう一度お試しください", "error");
    } finally {
      setSubmitting(false);
    }
  }

  if (notifications.length === 0) {
    return (
      <Card>
        <EmptyState
          icon={Bell}
          title="通知はありません"
          description="タスクの期限や在庫不足などをお知らせします。"
        />
      </Card>
    );
  }

  return (
    <div className="space-y-4">
      <div className="flex justify-end">
        <Button
          variant="secondary"
          loading={submitting}
          onClick={handleReadAll}
        >
          <CheckCheck aria-hidden="true" className="size-4" />
          すべて既読
        </Button>
      </div>
      <ul className="divide-y divide-zinc-200 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
        {notifications.map((notification) => {
          const unread = notification.read_at === null;

          return (
            <li key={notification.id}>
              <button
                type="button"
                onClick={() => void openNotification(notification)}
                className="flex w-full items-start gap-3 px-4 py-4 text-left transition-colors hover:bg-zinc-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-500 sm:px-6"
              >
                <span
                  aria-hidden="true"
                  className={cn(
                    "mt-1.5 size-2 shrink-0 rounded-full",
                    unread ? "bg-primary-600" : "bg-transparent",
                  )}
                />
                <span className="min-w-0 flex-1">
                  <span
                    className={cn(
                      "block text-sm break-words",
                      unread ? "font-semibold" : "text-zinc-600",
                    )}
                  >
                    {unread && <span className="sr-only">未読：</span>}
                    {notification.message}
                  </span>
                  <span className="mt-1 block text-xs text-zinc-500 tabular-nums">
                    {formatDateTime(notification.created_at)}
                  </span>
                </span>
              </button>
            </li>
          );
        })}
      </ul>
    </div>
  );
}
