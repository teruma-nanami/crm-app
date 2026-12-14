import type { ContactInput, ContactResponse } from "@/features/contacts/types";
import { http } from "@/lib/fetch";

function contactPath(id: string): string {
  return `/api/contacts/${encodeURIComponent(id)}`;
}

export function createContact(input: ContactInput): Promise<ContactResponse> {
  return http<ContactResponse>("/api/contacts", {
    method: "POST",
    body: input,
  });
}

export function updateContact(
  id: string,
  input: ContactInput,
): Promise<ContactResponse> {
  return http<ContactResponse>(contactPath(id), {
    method: "PUT",
    body: input,
  });
}

export function archiveContact(id: string): Promise<ContactResponse> {
  return http<ContactResponse>(`${contactPath(id)}/archive`, {
    method: "POST",
  });
}

export function unarchiveContact(id: string): Promise<ContactResponse> {
  return http<ContactResponse>(`${contactPath(id)}/unarchive`, {
    method: "POST",
  });
}

export function deleteContact(id: string): Promise<void> {
  return http<void>(contactPath(id), { method: "DELETE" });
}
