/** `companies.status` の値（backend の CompanyStatus と同じ） */
export const COMPANY_STATUS = {
  PROSPECT: 1,
  ACTIVE: 2,
  DORMANT: 3,
} as const;

/** 画面に出す区分名（backend の CompanyStatus::label() と同じ） */
export const COMPANY_STATUS_LABELS: Record<number, string> = {
  [COMPANY_STATUS.PROSPECT]: "見込み",
  [COMPANY_STATUS.ACTIVE]: "取引中",
  [COMPANY_STATUS.DORMANT]: "休眠",
};

/** 企業詳細のタブ（`counts` のキーと同じ。並びは画面の順） */
export const COMPANY_TABS = [
  { key: "contacts", label: "担当者" },
  { key: "deals", label: "商談" },
  { key: "quotes", label: "見積" },
  { key: "orders", label: "受注" },
  { key: "invoices", label: "請求" },
  { key: "tasks", label: "タスク" },
  { key: "inquiries", label: "問い合わせ" },
  { key: "activities", label: "活動メモ" },
] as const;

export const DEFAULT_COMPANY_TAB = COMPANY_TABS[0].key;
