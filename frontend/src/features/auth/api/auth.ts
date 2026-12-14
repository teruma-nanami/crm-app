import { http } from "@/lib/fetch";
import type {
  ChangePasswordInput,
  LoginInput,
  MeResponse,
} from "@/features/auth/types";

export function login(input: LoginInput): Promise<MeResponse> {
  return http<MeResponse>("/api/login", { method: "POST", body: input });
}

export function logout(): Promise<void> {
  return http<void>("/api/logout", { method: "POST" });
}

export function changePassword(
  input: ChangePasswordInput,
): Promise<MeResponse> {
  return http<MeResponse>("/api/me/password", { method: "PUT", body: input });
}
