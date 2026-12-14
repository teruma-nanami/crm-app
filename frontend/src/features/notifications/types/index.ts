/** `GET /api/notifications` の1行 */
export type NotificationRow = {
  id: number;
  /** 通知の種類（1 タスクの期限／2 タスクの期限切れ／3 問い合わせの担当割り当て／4 在庫不足／5 入金期限の超過） */
  type: number;
  message: string;
  subject: { type: string; id: string };
  /** 既読にした日時。未読は null */
  read_at: string | null;
  created_at: string;
};

/** `GET /api/me/badges` の `data` */
export type Badges = {
  unread_chat: number;
  unread_notifications: number;
  tasks_due: number;
};

export type BadgesResponse = {
  data: Badges;
};
