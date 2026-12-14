import type {
  CompanyInput,
  CompanyResponse,
  DuplicateResponse,
} from "@/features/companies/types";
import { http } from "@/lib/fetch";

function companyPath(id: string): string {
  return `/api/companies/${encodeURIComponent(id)}`;
}

export function createCompany(input: CompanyInput): Promise<CompanyResponse> {
  return http<CompanyResponse>("/api/companies", {
    method: "POST",
    body: input,
  });
}

export function updateCompany(
  id: string,
  input: CompanyInput,
): Promise<CompanyResponse> {
  return http<CompanyResponse>(companyPath(id), {
    method: "PUT",
    body: input,
  });
}

export function archiveCompany(id: string): Promise<CompanyResponse> {
  return http<CompanyResponse>(`${companyPath(id)}/archive`, {
    method: "POST",
  });
}

export function unarchiveCompany(id: string): Promise<CompanyResponse> {
  return http<CompanyResponse>(`${companyPath(id)}/unarchive`, {
    method: "POST",
  });
}

export function deleteCompany(id: string): Promise<void> {
  return http<void>(companyPath(id), { method: "DELETE" });
}

/** 同じ会社名の企業があるか。編集中は `excludeId` に自分の ID を渡す */
export async function existsCompanyName(
  name: string,
  excludeId?: string,
): Promise<boolean> {
  const query = new URLSearchParams({ name });
  if (excludeId !== undefined) {
    query.set("exclude_id", excludeId);
  }
  const { data } = await http<DuplicateResponse>(
    `/api/companies/duplicates?${query.toString()}`,
  );
  return data.exists;
}
