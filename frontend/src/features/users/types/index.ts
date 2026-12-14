/** `GET /api/users` の1行 */
export type UserRow = {
  id: string;
  name: string;
  email: string;
  /** `USER_ROLE` の値 */
  role: number;
  department: { id: string; name: string } | null;
  is_active: boolean;
};

/** `GET /api/users/{id}`・作成・更新の `data` */
export type UserDetail = UserRow & {
  lock_version: number;
  can: { update: boolean };
};

export type UserResponse = {
  data: UserDetail;
};

/** 作成・更新で送る値 */
export type UserInput = {
  name: string;
  email: string;
  role: number;
  department_id: string | null;
  /** 更新のときだけ送る */
  is_active?: boolean;
  /** 作成では必須。更新では変更する場合だけ送る */
  password?: string;
  /** 更新のときだけ送る */
  lock_version?: number;
};

/** 部署の選択肢 */
export type DepartmentOption = {
  id: string;
  name: string;
};
