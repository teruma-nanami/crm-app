"use client";

import * as DropdownMenu from "@radix-ui/react-dropdown-menu";
import { Bell, MessageCircle, SquareCheck } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type ComponentType } from "react";
import { fetchLatestNotifications } from "@/features/notifications/api/notifications";
import { useOpenNotification } from "@/features/notifications/hooks/useOpenNotification";
import { useBadges } from "@/features/notifications/providers/BadgesProvider";
import type { NotificationRow } from "@/features/notifications/types";
import { cn } from "@/utils/cn";
import { formatDateTime } from "@/utils/formatDateTime";

/** ドロップダウンに出す通知の件数 */
const DROPDOWN_LIMIT = 10;
/** 件数の表示の上限（これを超えると「99+」） */
const MAX_DISPLAY_COUNT = 99;

const ICON_BUTTON_CLASS =
  "relative inline-flex size-10 items-center justify-center rounded-lg text-zinc-600 transition-colors hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500";

type IconProps = { "aria-hidden": "true"; className: string };

function CountBadge({ count }: { count: number }) {
  if (count <= 0) {
    return null;
  }

  return (
    <span
      aria-hidden="true"
      className="absolute -top-0.5 -right-0.5 flex min-w-5 items-center justify-center rounded-full bg-primary-600 px-1 text-xs leading-5 font-medium text-white tabular-nums"
    >
      {count > MAX_DISPLAY_COUNT ? `${MAX_DISPLAY_COUNT}+` : count}
    </span>
  );
}

function IconLink({
  href,
  label,
  count,
  icon: Icon,
}: {
  href: string;
  label: string;
  count: number;
  icon: ComponentType<IconProps>;
}) {
  return (
    <Link
      href={href}
      aria-label={count > 0 ? `${label}（${count}件）` : label}
      className={ICON_BUTTON_CLASS}
    >
      <Icon aria-hidden="true" className="size-5" />
      <CountBadge count={count} />
    </Link>
  );
}

type LoadState =
  | { status: "loading" }
  | { status: "error" }
  | { status: "loaded"; rows: NotificationRow[] };

function NotificationBell({ count }: { count: number }) {
  const router = useRouter();
  const [state, setState] = useState<LoadState>({ status: "loading" });
  const [open, setOpen] = useState(false);
  const openNotification = useOpenNotification();

  async function load() {
    setState({ status: "loading" });
    try {
      const response = await fetchLatestNotifications();
      setState({
        status: "loaded",
        rows: response.data.slice(0, DROPDOWN_LIMIT),
      });
    } catch {
      setState({ status: "error" });
    }
  }

  function handleOpenChange(next: boolean) {
    setOpen(next);
    if (next) {
      void load();
    }
  }

  return (
    <DropdownMenu.Root open={open} onOpenChange={handleOpenChange}>
      <DropdownMenu.Trigger asChild>
        <button
          type="button"
          aria-label={count > 0 ? `通知（未読${count}件）` : "通知"}
          className={ICON_BUTTON_CLASS}
        >
          <Bell aria-hidden="true" className="size-5" />
          <CountBadge count={count} />
        </button>
      </DropdownMenu.Trigger>
      <DropdownMenu.Portal>
        <DropdownMenu.Content
          align="end"
          sideOffset={8}
          className="z-50 w-[min(24rem,calc(100vw-2rem))] rounded-xl border border-zinc-200 bg-white p-1 shadow-lg"
        >
          <div className="px-3 py-2 text-sm font-semibold">通知</div>
          <DropdownMenu.Separator className="my-1 h-px bg-zinc-200" />
          {state.status === "loading" && (
            <div aria-hidden="true" className="space-y-2 p-3">
              {Array.from({ length: 3 }, (_, index) => (
                <div
                  key={index}
                  className="h-8 animate-pulse rounded-lg bg-zinc-100"
                />
              ))}
            </div>
          )}
          {state.status === "error" && (
            <p className="px-3 py-4 text-sm text-red-700">
              通知を取得できませんでした。
            </p>
          )}
          {state.status === "loaded" && state.rows.length === 0 && (
            <p className="px-3 py-6 text-center text-sm text-zinc-500">
              通知はありません
            </p>
          )}
          {state.status === "loaded" &&
            state.rows.map((row) => (
              <DropdownMenu.Item
                key={row.id}
                onSelect={() => void openNotification(row)}
                className="flex cursor-pointer flex-col gap-0.5 rounded-lg px-3 py-2 text-sm outline-none data-[highlighted]:bg-zinc-100"
              >
                <span
                  className={cn(
                    "line-clamp-2",
                    row.read_at === null
                      ? "font-semibold text-zinc-900"
                      : "text-zinc-600",
                  )}
                >
                  {row.read_at === null && (
                    <span className="sr-only">未読：</span>
                  )}
                  {row.message}
                </span>
                <span className="text-xs text-zinc-500 tabular-nums">
                  {formatDateTime(row.created_at)}
                </span>
              </DropdownMenu.Item>
            ))}
          <DropdownMenu.Separator className="my-1 h-px bg-zinc-200" />
          <DropdownMenu.Item
            onSelect={() => router.push("/notifications")}
            className="cursor-pointer rounded-lg px-3 py-2 text-center text-sm font-medium text-primary-700 outline-none data-[highlighted]:bg-zinc-100"
          >
            すべて見る
          </DropdownMenu.Item>
        </DropdownMenu.Content>
      </DropdownMenu.Portal>
    </DropdownMenu.Root>
  );
}

/** ヘッダーの件数：通知のベル（最新10件のドロップダウン）・チャット・期限のタスク */
export function HeaderBadges() {
  const { badges } = useBadges();

  return (
    <div className="flex items-center gap-1">
      <IconLink
        href="/chat"
        label="チャット"
        count={badges?.unread_chat ?? 0}
        icon={MessageCircle}
      />
      <IconLink
        href="/tasks"
        label="タスク"
        count={badges?.tasks_due ?? 0}
        icon={SquareCheck}
      />
      <NotificationBell count={badges?.unread_notifications ?? 0} />
    </div>
  );
}
