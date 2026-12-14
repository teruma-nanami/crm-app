import type { ActivityRow } from "@/features/activities/types";
import type { DealRow } from "@/features/deals/types";

/** `GET /api/companies/{id}/contacts` の1行 */
export type ContactRow = {
  id: string;
  name: string;
  department: string | null;
  title: string | null;
  email: string | null;
  phone: string | null;
  company: { id: string; name: string };
  archived_at: string | null;
};

/** `GET /api/contacts/{id}`・作成・更新・アーカイブの `data` */
export type ContactDetail = {
  id: string;
  name: string;
  department: string | null;
  title: string | null;
  email: string | null;
  phone: string | null;
  memo: string | null;
  company: { id: string; name: string };
  archived_at: string | null;
  lock_version: number;
  updated_at: string;
  /** 関連する商談（詳細だけに入る） */
  deals: DealRow[];
  /** 直近の活動メモ（詳細だけに入る） */
  activities: ActivityRow[];
  can: {
    update: boolean;
    delete: boolean;
    archive: boolean;
    unarchive: boolean;
  };
};

export type ContactResponse = {
  data: ContactDetail;
};

/** 作成・更新で送る値 */
export type ContactInput = {
  /** 作成のときだけ送る（所属企業は変えられない） */
  company_id?: string;
  name: string;
  department: string | null;
  title: string | null;
  email: string | null;
  phone: string | null;
  memo: string | null;
  /** 更新のときだけ送る */
  lock_version?: number;
};
