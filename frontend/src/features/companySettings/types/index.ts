/** `GET /api/company-settings`・更新の `data`（更新で送る値も同じ形。任意項目は空なら null） */
export type CompanySetting = {
  name: string;
  postal_code: string | null;
  address: string | null;
  phone: string | null;
  invoice_registration_number: string | null;
  bank_account: string | null;
  lock_version: number;
};

export type CompanySettingResponse = {
  data: CompanySetting;
};
