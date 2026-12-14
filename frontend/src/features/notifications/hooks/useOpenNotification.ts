"use client";

import { useRouter } from "next/navigation";
import { useCallback } from "react";
import { useToast } from "@/components/elements/Toast";
import { markNotificationRead } from "@/features/notifications/api/notifications";
import { useBadges } from "@/features/notifications/providers/BadgesProvider";
import type { NotificationRow } from "@/features/notifications/types";
import { subjectPath } from "@/utils/subjectPath";

/** 通知を開く：未読なら既読にして件数を更新し、対象の詳細へ移る */
export function useOpenNotification(onRead?: (id: number) => void) {
  const router = useRouter();
  const { showToast } = useToast();
  const { refresh } = useBadges();

  return useCallback(
    async (notification: NotificationRow) => {
      if (notification.read_at === null) {
        try {
          await markNotificationRead(notification.id);
        } catch {
          showToast("既読にできませんでした。もう一度お試しください", "error");
          return;
        }
        onRead?.(notification.id);
        await refresh();
      }
      const path = subjectPath(
        notification.subject.type,
        notification.subject.id,
      );
      if (path !== null) {
        router.push(path);
      } else {
        router.refresh();
      }
    },
    [onRead, refresh, router, showToast],
  );
}
