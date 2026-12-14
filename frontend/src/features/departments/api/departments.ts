import { http } from "@/lib/fetch";
import type { DepartmentResponse } from "@/features/departments/types";

export function createDepartment(name: string): Promise<DepartmentResponse> {
  return http<DepartmentResponse>("/api/departments", {
    method: "POST",
    body: { name },
  });
}

export function renameDepartment(
  id: string,
  name: string,
  lockVersion: number,
): Promise<DepartmentResponse> {
  return http<DepartmentResponse>(
    `/api/departments/${encodeURIComponent(id)}`,
    { method: "PUT", body: { name, lock_version: lockVersion } },
  );
}

export function deleteDepartment(id: string): Promise<void> {
  return http<void>(`/api/departments/${encodeURIComponent(id)}`, {
    method: "DELETE",
  });
}
