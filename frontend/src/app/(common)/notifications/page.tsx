import { redirect } from "next/navigation";
import { Suspense } from "react";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { Pagination } from "@/components/elements/list/Pagination";
import { NotificationList } from "@/features/notifications/components/NotificationList";
import { fetchNotifications } from "@/features/notifications/api/notificationsServer";
import {
  buildQueryString,
  parseListQuery,
  withQuery,
  type RawSearchParams,
} from "@/utils/listQuery";

const LIST_PATH = "/notifications";

type NotificationsPageProps = {
  searchParams: Promise<RawSearchParams>;
};

async function NotificationsContent({ searchParams }: NotificationsPageProps) {
  const { params, page, clean } = parseListQuery(await searchParams, {}, []);
  // 不正な値は取り除いた URL へ移す
  if (!clean) {
    redirect(withQuery(LIST_PATH, buildQueryString(params, page)));
  }

  const notifications = await fetchNotifications(
    buildQueryString(params, page),
  );
  // 最後のページより先なら、最後のページへ移す
  if (page > notifications.meta.last_page) {
    redirect(
      withQuery(
        LIST_PATH,
        buildQueryString(params, notifications.meta.last_page),
      ),
    );
  }

  return (
    <div className="space-y-6">
      <NotificationList notifications={notifications.data} />
      <Pagination meta={notifications.meta} />
    </div>
  );
}

export default function NotificationsPage({
  searchParams,
}: NotificationsPageProps) {
  return (
    <>
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">通知</h1>
        <p className="mt-2 text-sm text-zinc-500">
          新しい順に表示します。クリックすると既読になり、対象の画面へ移ります。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <NotificationsContent searchParams={searchParams} />
      </Suspense>
    </>
  );
}
