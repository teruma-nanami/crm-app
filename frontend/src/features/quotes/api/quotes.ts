import type { QuoteInput, QuoteResponse } from "@/features/quotes/types";
import { downloadFile } from "@/lib/download";
import { http } from "@/lib/fetch";

function quotePath(id: string): string {
  return `/api/quotes/${encodeURIComponent(id)}`;
}

export function createQuote(input: QuoteInput): Promise<QuoteResponse> {
  return http<QuoteResponse>("/api/quotes", { method: "POST", body: input });
}

export function updateQuote(
  id: string,
  input: QuoteInput,
): Promise<QuoteResponse> {
  return http<QuoteResponse>(quotePath(id), { method: "PUT", body: input });
}

export function submitQuote(
  id: string,
  lockVersion: number,
): Promise<QuoteResponse> {
  return http<QuoteResponse>(`${quotePath(id)}/submit`, {
    method: "POST",
    body: { lock_version: lockVersion },
  });
}

export function reviseQuote(id: string): Promise<QuoteResponse> {
  return http<QuoteResponse>(`${quotePath(id)}/revise`, { method: "POST" });
}

export function deleteQuote(id: string): Promise<void> {
  return http<void>(quotePath(id), { method: "DELETE" });
}

/** 見積書の PDF を保存する（ファイル名は `<番号>.pdf`） */
export function downloadQuotePdf(id: string, number: string): Promise<void> {
  return downloadFile(`${quotePath(id)}/pdf`, `${number}.pdf`);
}
