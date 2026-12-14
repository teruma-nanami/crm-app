import type {
  ActivityInput,
  ActivityResponse,
} from "@/features/activities/types";
import { http } from "@/lib/fetch";

function activityPath(id: number): string {
  return `/api/activities/${id}`;
}

export function createActivity(
  input: ActivityInput,
): Promise<ActivityResponse> {
  return http<ActivityResponse>("/api/activities", {
    method: "POST",
    body: input,
  });
}

export function updateActivity(
  id: number,
  input: ActivityInput,
): Promise<ActivityResponse> {
  return http<ActivityResponse>(activityPath(id), {
    method: "PUT",
    body: input,
  });
}

export function deleteActivity(id: number): Promise<void> {
  return http<void>(activityPath(id), { method: "DELETE" });
}
