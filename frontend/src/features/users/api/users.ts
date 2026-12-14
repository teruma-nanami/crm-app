import { http } from "@/lib/fetch";
import type { UserInput, UserResponse } from "@/features/users/types";

export function createUser(input: UserInput): Promise<UserResponse> {
  return http<UserResponse>("/api/users", { method: "POST", body: input });
}

export function updateUser(
  id: string,
  input: UserInput,
): Promise<UserResponse> {
  return http<UserResponse>(`/api/users/${encodeURIComponent(id)}`, {
    method: "PUT",
    body: input,
  });
}
