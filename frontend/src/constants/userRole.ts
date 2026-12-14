/** `users.role` の値（backend の UserRole と同じ） */
export const USER_ROLE = {
  ADMIN: 1,
  SALES: 2,
  VIEWER: 3,
} as const;

/** 画面に出すロール名（backend の UserRole::label() と同じ） */
export const USER_ROLE_LABELS: Record<number, string> = {
  [USER_ROLE.ADMIN]: "管理者",
  [USER_ROLE.SALES]: "営業",
  [USER_ROLE.VIEWER]: "閲覧のみ",
};
