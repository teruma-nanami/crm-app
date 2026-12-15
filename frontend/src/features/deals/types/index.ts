import type { ActivityRow } from "@/features/activities/types";
import type { QuoteRow } from "@/features/quotes/types";

/** `GET /api/deals`・企業の商談タブの1行 */
export type DealRow = {
  id: string;
  name: string;
  company: { id: string; name: string };
  owner: { id: string; name: string };
  amount: number;
  expected_close_date: string | null;
  /** `DEAL_STAGE` の値 */
  stage: number;
  closed_on: string | null;
  archived_at: string | null;
  updated_at: string;
};

/** `GET /api/deals/{id}`・作成・更新・状態変更の `data` */
export type DealDetail = {
  id: string;
  name: string;
  company: { id: string; name: string };
  contact: { id: string; name: string } | null;
  owner: { id: string; name: string };
  amount: number;
  expected_close_date: string | null;
  stage: number;
  /** `LOST_REASON_LABELS` のキー */
  lost_reason: number | null;
  lost_note: string | null;
  closed_on: string | null;
  archived_at: string | null;
  lock_version: number;
  updated_at: string;
  /** 見積（旧版を含む。詳細だけに入る） */
  quotes: QuoteRow[];
  /** 直近の活動メモ（詳細だけに入る） */
  activities: ActivityRow[];
  can: {
    update: boolean;
    changeStage: boolean;
    lose: boolean;
    reopen: boolean;
    createQuote: boolean;
    archive: boolean;
    unarchive: boolean;
    delete: boolean;
  };
};

export type DealResponse = {
  data: DealDetail;
};

/** ボードのカード */
export type BoardCard = {
  id: string;
  name: string;
  company: { id: string; name: string };
  owner: { id: string; name: string };
  amount: number;
  expected_close_date: string | null;
  stage: number;
  lock_version: number;
  can: { changeStage: boolean };
};

/** ボードの1列 */
export type BoardColumn = {
  stage: number;
  count: number;
  total_amount: number;
  cards: BoardCard[];
  has_more: boolean;
};

export type BoardResponse = {
  data: BoardColumn[];
};

/** 作成・更新で送る値 */
export type DealInput = {
  company_id: string;
  contact_id: string | null;
  owner_id: string;
  name: string;
  amount: number | null;
  expected_close_date: string | null;
  stage: number;
  /** 更新のときだけ送る */
  lock_version?: number;
};

export type LoseDealInput = {
  lost_reason: number;
  lost_note: string | null;
};
