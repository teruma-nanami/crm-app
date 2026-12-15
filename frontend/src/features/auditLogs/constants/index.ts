import { USER_ROLE_LABELS } from "@/constants/userRole";
import { ORDER_STATUS_LABELS } from "@/features/orders/constants";
import { QUOTE_STATUS_LABELS } from "@/features/quotes/constants";
import { COMPANY_STATUS_LABELS } from "@/features/companies/constants";
import {
  DEAL_STAGE_LABELS,
  LOST_REASON_LABELS,
} from "@/features/deals/constants";

/** `audit_logs.action`（backend の AuditAction） */
export const AUDIT_ACTION = {
  CREATED: 1,
  UPDATED: 2,
  DELETED: 3,
  STATE_CHANGED: 4,
} as const;

export const AUDIT_ACTION_LABELS: Record<number, string> = {
  [AUDIT_ACTION.CREATED]: "作成",
  [AUDIT_ACTION.UPDATED]: "更新",
  [AUDIT_ACTION.DELETED]: "削除",
  [AUDIT_ACTION.STATE_CHANGED]: "状態変更",
};

/** 対象の種類（`auditable_type`）。対象を増やす Issue が追記する */
export const AUDITABLE_TYPE_LABELS: Record<string, string> = {
  user: "ユーザー",
  department: "部署",
  company_setting: "自社情報",
  company: "企業",
  contact: "担当者",
  activity: "活動メモ",
  deal: "商談",
  product: "商品",
  quote: "見積",
  order: "受注",
};

/** 変更内容に出す項目名 */
export const AUDIT_FIELD_LABELS: Record<string, string> = {
  id: "ID",
  name: "名称",
  postal_code: "郵便番号",
  address: "住所",
  phone: "電話番号",
  invoice_registration_number: "適格請求書発行事業者の登録番号",
  bank_account: "振込先",
  email: "メールアドレス",
  password: "パスワード",
  role: "ロール",
  department_id: "部署ID",
  is_active: "有効",
  industry: "業種",
  website: "Webサイト",
  status: "区分",
  owner_id: "担当営業ID",
  memo: "メモ",
  company_id: "企業ID",
  department: "部署",
  title: "役職",
  contact_id: "担当者ID",
  deal_id: "商談ID",
  user_id: "記録した人ID",
  type: "種類",
  occurred_at: "日時",
  content: "内容",
  amount: "見込み金額",
  expected_close_date: "受注予定日",
  stage: "ステージ",
  lost_reason: "失注の理由",
  lost_note: "失注の補足",
  closed_on: "受注日・失注日",
  archived_at: "アーカイブ日時",
  code: "商品コード",
  unit_price: "単価",
  stock_quantity: "在庫数",
  reorder_point: "発注点",
  created_at: "作成日時",
  number: "番号",
  base_number: "版を除いた番号",
  version: "版",
  subject: "件名",
  issue_date: "発行日",
  valid_until: "有効期限",
  notes: "備考",
  subtotal: "小計",
  tax_rate: "税率",
  tax_amount: "消費税",
  total: "合計",
  customer_name: "相手先の会社名",
  customer_postal_code: "相手先の郵便番号",
  customer_address: "相手先の住所",
  issuer_snapshot: "自社情報",
  quote_id: "見積ID",
  ordered_on: "受注日",
  cancelled_at: "キャンセル日時",
};

/** 変更内容に出す値の表示。値の意味がある項目（ロール・有効）は日本語にする */
export function formatAuditValue(
  key: string,
  value: unknown,
  auditableType?: string,
): string {
  if (value === null || value === undefined) {
    return "なし";
  }
  if (key === "role" && typeof value === "number") {
    return USER_ROLE_LABELS[value] ?? String(value);
  }
  if (key === "status" && typeof value === "number") {
    if (auditableType === "quote") {
      return QUOTE_STATUS_LABELS[value] ?? String(value);
    }
    if (auditableType === "order") {
      return ORDER_STATUS_LABELS[value] ?? String(value);
    }
    return COMPANY_STATUS_LABELS[value] ?? String(value);
  }
  if (key === "stage" && typeof value === "number") {
    return DEAL_STAGE_LABELS[value] ?? String(value);
  }
  if (key === "lost_reason" && typeof value === "number") {
    return LOST_REASON_LABELS[value] ?? String(value);
  }
  if (key === "is_active" && typeof value === "boolean") {
    return value ? "有効" : "無効";
  }
  return typeof value === "string" ? value : JSON.stringify(value);
}
