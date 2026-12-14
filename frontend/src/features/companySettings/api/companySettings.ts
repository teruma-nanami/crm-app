import { http } from "@/lib/fetch";
import type {
  CompanySetting,
  CompanySettingResponse,
} from "@/features/companySettings/types";

export function updateCompanySetting(
  input: CompanySetting,
): Promise<CompanySettingResponse> {
  return http<CompanySettingResponse>("/api/company-settings", {
    method: "PUT",
    body: input,
  });
}
