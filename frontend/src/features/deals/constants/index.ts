/** `deals.stage` の値（backend の DealStage と同じ） */
export const DEAL_STAGE = {
  FIRST_CONTACT: 1,
  HEARING: 2,
  PROPOSAL: 3,
  QUOTE_SUBMITTED: 4,
  NEGOTIATION: 5,
  WON: 6,
  LOST: 7,
} as const;

/** 画面に出すステージ名（backend の DealStage::label() と同じ） */
export const DEAL_STAGE_LABELS: Record<number, string> = {
  [DEAL_STAGE.FIRST_CONTACT]: "初回接触",
  [DEAL_STAGE.HEARING]: "ヒアリング",
  [DEAL_STAGE.PROPOSAL]: "提案",
  [DEAL_STAGE.QUOTE_SUBMITTED]: "見積提出",
  [DEAL_STAGE.NEGOTIATION]: "交渉",
  [DEAL_STAGE.WON]: "受注",
  [DEAL_STAGE.LOST]: "失注",
};

/** 登録・ステージ変更で選べるステージ（初回接触〜交渉。並びは進行の順） */
export const OPEN_DEAL_STAGES: number[] = [
  DEAL_STAGE.FIRST_CONTACT,
  DEAL_STAGE.HEARING,
  DEAL_STAGE.PROPOSAL,
  DEAL_STAGE.QUOTE_SUBMITTED,
  DEAL_STAGE.NEGOTIATION,
];

/** ボードの列（ステージ1〜7の順） */
export const BOARD_STAGES: number[] = [...OPEN_DEAL_STAGES, 6, 7];

/** `deals.lost_reason` の値（backend の LostReason と同じ。並びは選択肢の順） */
export const LOST_REASON_LABELS: Record<number, string> = {
  1: "価格",
  2: "競合",
  3: "時期",
  4: "その他",
};

/** 失注の補足の最大文字数 */
export const LOST_NOTE_MAX_LENGTH = 500;

/** 見込み金額の上限 */
export const DEAL_AMOUNT_MAX = 999_999_999;
