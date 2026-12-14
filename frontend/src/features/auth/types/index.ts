/** `GET /api/me`・`POST /api/login` の `data` */
export type Me = {
  id: string;
  name: string;
  email: string;
  /** `USER_ROLE` の値 */
  role: number;
  /** 所属部署。部署がなければ null */
  department: { id: string; name: string } | null;
};

export type MeResponse = {
  data: Me;
};

export type LoginInput = {
  email: string;
  password: string;
};

export type ChangePasswordInput = {
  current_password: string;
  password: string;
  password_confirmation: string;
};
