/** 活動メモの1件（企業の活動メモ一覧・担当者詳細・作成・更新で共通） */
export type ActivityRow = {
  id: number;
  company_id: string;
  /** `ACTIVITY_TYPE` の値 */
  type: number;
  occurred_at: string;
  content: string;
  user: { id: string; name: string };
  contact: { id: string; name: string } | null;
  deal: { id: string; name: string } | null;
  lock_version: number;
  can: {
    update: boolean;
    delete: boolean;
  };
};

export type ActivityResponse = {
  data: ActivityRow;
};

/** 作成・更新で送る値 */
export type ActivityInput = {
  /** 作成のときだけ送る（更新では企業を変えられない） */
  company_id?: string;
  contact_id: string | null;
  deal_id: string | null;
  type: number;
  occurred_at: string;
  content: string;
  /** 更新のときだけ送る */
  lock_version?: number;
};
