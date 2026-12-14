/** `activities.type` の値（backend の ActivityType と同じ） */
export const ACTIVITY_TYPE = {
  PHONE: 1,
  VISIT: 2,
  EMAIL: 3,
  ONLINE_MEETING: 4,
  OTHER: 5,
} as const;

/** 画面に出す種類名（backend の ActivityType::label() と同じ。並びは選択肢の順） */
export const ACTIVITY_TYPE_LABELS: Record<number, string> = {
  [ACTIVITY_TYPE.PHONE]: "電話",
  [ACTIVITY_TYPE.VISIT]: "訪問",
  [ACTIVITY_TYPE.EMAIL]: "メール",
  [ACTIVITY_TYPE.ONLINE_MEETING]: "オンライン会議",
  [ACTIVITY_TYPE.OTHER]: "その他",
};

/** 活動メモの内容の最大文字数 */
export const ACTIVITY_CONTENT_MAX_LENGTH = 2000;
