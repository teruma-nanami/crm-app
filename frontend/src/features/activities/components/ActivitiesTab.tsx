import { NotebookPen } from "lucide-react";
import { redirect } from "next/navigation";
import { EmptyState } from "@/components/elements/EmptyState";
import { Pagination } from "@/components/elements/list/Pagination";
import { fetchCompanyActivities } from "@/features/activities/api/activitiesServer";
import { ActivityFormSection } from "@/features/activities/components/ActivityFormSection";
import { ActivityItem } from "@/features/activities/components/ActivityItem";
import { buildQueryString } from "@/utils/listQuery";

type ActivitiesTabProps = {
  companyId: string;
  /** 企業詳細のパス（`tab` を含まない。ページ範囲外のときの戻り先に使う） */
  basePath: string;
  page: number;
};

/** 企業詳細の「活動メモ」タブ。日時の新しい順に並べ、その場で追加できる */
export async function ActivitiesTab({
  companyId,
  basePath,
  page,
}: ActivitiesTabProps) {
  const activities = await fetchCompanyActivities(companyId, page);

  // 最後のページより先なら、最後のページへ移す
  if (page > activities.meta.last_page) {
    redirect(
      `${basePath}?${buildQueryString({ tab: "activities" }, activities.meta.last_page)}`,
    );
  }

  return (
    <div className="space-y-4 p-4">
      <ActivityFormSection companyId={companyId} />
      {activities.data.length === 0 ? (
        <EmptyState icon={NotebookPen} title="活動メモはまだありません" />
      ) : (
        <ul className="divide-y divide-zinc-200 rounded-xl border border-zinc-200">
          {activities.data.map((activity) => (
            <ActivityItem key={activity.id} activity={activity} />
          ))}
        </ul>
      )}
      <Pagination meta={activities.meta} />
    </div>
  );
}
