import type { Paginated } from "@/components/elements/list/types";
import type {
  BadgesResponse,
  NotificationRow,
} from "@/features/notifications/types";
import { http } from "@/lib/fetch";

export function fetchBadges(): Promise<BadgesResponse> {
  return http<BadgesResponse>("/api/me/badges");
}

/** 新しい順の1ページ目（ドロップダウン用） */
export function fetchLatestNotifications(): Promise<
  Paginated<NotificationRow>
> {
  return http<Paginated<NotificationRow>>("/api/notifications");
}

export function markNotificationRead(id: number): Promise<void> {
  return http<void>(`/api/notifications/${id}/read`, { method: "POST" });
}

export function markAllNotificationsRead(): Promise<void> {
  return http<void>("/api/notifications/read-all", { method: "POST" });
}
