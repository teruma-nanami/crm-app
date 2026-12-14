/** `GET /api/audit-logs` の1行 */
export type AuditLogRow = {
  id: number;
  /** `AUDIT_ACTION_LABELS` のキー */
  action: number;
  user: { id: string; name: string } | null;
  auditable_type: string;
  auditable_id: string;
  /** 変更前の値（変わった項目だけ。作成は null） */
  before: Record<string, unknown> | null;
  /** 変更後の値（変わった項目だけ。削除は null） */
  after: Record<string, unknown> | null;
  created_at: string;
};
