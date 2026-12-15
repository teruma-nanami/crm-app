/** 通知の対象の種類（`subject.type`）ごとの、詳細画面のパスの先頭 */
const SUBJECT_BASE_PATHS: Record<string, string> = {
  deal: "/deals",
  task: "/tasks",
  inquiry: "/inquiries",
  product: "/products",
  invoice: "/invoices",
  quote: "/quotes",
};

/** 通知の対象の詳細画面のパス。未知の種類は null（移動しない） */
export function subjectPath(type: string, id: string): string | null {
  const base = SUBJECT_BASE_PATHS[type];

  return base === undefined ? null : `${base}/${encodeURIComponent(id)}`;
}
