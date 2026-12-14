/** `GET /api/companies` の1行 */
export type CompanyRow = {
  id: string;
  name: string;
  /** `COMPANY_STATUS` の値 */
  status: number;
  industry: string | null;
  phone: string | null;
  owner: { id: string; name: string };
  archived_at: string | null;
  updated_at: string;
};

/** `GET /api/companies/{id}`・作成・更新・アーカイブの `data` */
export type CompanyDetail = {
  id: string;
  name: string;
  industry: string | null;
  postal_code: string | null;
  address: string | null;
  phone: string | null;
  website: string | null;
  status: number;
  owner: { id: string; name: string };
  memo: string | null;
  archived_at: string | null;
  lock_version: number;
  updated_at: string;
  /** 各タブの件数（キーは `COMPANY_TABS`） */
  counts: Record<string, number>;
  can: {
    update: boolean;
    delete: boolean;
    archive: boolean;
    unarchive: boolean;
    changeOwner: boolean;
  };
};

export type CompanyResponse = {
  data: CompanyDetail;
  /** 作成のときだけ付く */
  meta?: { duplicate_name: boolean };
};

/** 作成・更新で送る値 */
export type CompanyInput = {
  name: string;
  industry: string | null;
  postal_code: string | null;
  address: string | null;
  phone: string | null;
  website: string | null;
  status: number;
  owner_id: string;
  memo: string | null;
  /** 更新のときだけ送る */
  lock_version?: number;
};

/** `GET /api/companies/duplicates` */
export type DuplicateResponse = {
  data: { exists: boolean };
};
