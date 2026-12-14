import type { CompanySettingResponse } from "@/features/companySettings/types";
import { fetchServer } from "@/lib/fetchServer";

export async function fetchCompanySetting() {
  const { data } = await fetchServer<CompanySettingResponse>(
    "/api/company-settings",
  );
  return data;
}
