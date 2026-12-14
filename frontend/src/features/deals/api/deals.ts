import type {
  BoardResponse,
  DealInput,
  DealResponse,
  LoseDealInput,
} from "@/features/deals/types";
import { http } from "@/lib/fetch";

function dealPath(id: string): string {
  return `/api/deals/${encodeURIComponent(id)}`;
}

export function createDeal(input: DealInput): Promise<DealResponse> {
  return http<DealResponse>("/api/deals", { method: "POST", body: input });
}

export function updateDeal(
  id: string,
  input: DealInput,
): Promise<DealResponse> {
  return http<DealResponse>(dealPath(id), { method: "PUT", body: input });
}

export function changeDealStage(
  id: string,
  stage: number,
  lockVersion: number,
): Promise<DealResponse> {
  return http<DealResponse>(`${dealPath(id)}/stage`, {
    method: "PATCH",
    body: { stage, lock_version: lockVersion },
  });
}

export function loseDeal(
  id: string,
  input: LoseDealInput,
): Promise<DealResponse> {
  return http<DealResponse>(`${dealPath(id)}/lose`, {
    method: "POST",
    body: input,
  });
}

export function reopenDeal(id: string, stage: number): Promise<DealResponse> {
  return http<DealResponse>(`${dealPath(id)}/reopen`, {
    method: "POST",
    body: { stage },
  });
}

export function archiveDeal(id: string): Promise<DealResponse> {
  return http<DealResponse>(`${dealPath(id)}/archive`, { method: "POST" });
}

export function unarchiveDeal(id: string): Promise<DealResponse> {
  return http<DealResponse>(`${dealPath(id)}/unarchive`, { method: "POST" });
}

export function deleteDeal(id: string): Promise<void> {
  return http<void>(dealPath(id), { method: "DELETE" });
}

/** ボードを取り直す（ステージ変更の失敗後など）。`query` は検証済みのクエリ文字列 */
export function fetchDealBoardClient(query: string) {
  return http<BoardResponse>(
    query === "" ? "/api/deals/board" : `/api/deals/board?${query}`,
  );
}
