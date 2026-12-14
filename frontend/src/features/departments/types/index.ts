/** `GET /api/departments` の1行 */
export type DepartmentRow = {
  id: string;
  name: string;
  users_count: number;
  lock_version: number;
  can: { update: boolean; delete: boolean };
};

/** 作成・更新の `data` */
export type DepartmentSaved = {
  id: string;
  name: string;
  lock_version: number;
};

export type DepartmentResponse = {
  data: DepartmentSaved;
};
