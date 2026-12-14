"use client";

import * as DropdownMenu from "@radix-ui/react-dropdown-menu";
import { ChevronDown, KeyRound, LogOut, UserRound } from "lucide-react";
import { useRouter } from "next/navigation";
import { useToast } from "@/components/elements/Toast";
import { logout } from "@/features/auth/api/auth";
import { useMe } from "@/features/auth/providers/MeProvider";

const ITEM_CLASS =
  "flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm text-zinc-700 outline-none data-[highlighted]:bg-zinc-100";

export function UserMenu() {
  const me = useMe();
  const router = useRouter();
  const { showToast } = useToast();

  async function handleLogout() {
    try {
      await logout();
      // 前のユーザーの画面の状態を残さないため、ルーターを使わず全体を読み込み直す
      // eslint-disable-next-line @next/next/no-location-assign-relative-destination
      window.location.assign("/login");
    } catch {
      showToast("ログアウトに失敗しました。もう一度お試しください", "error");
    }
  }

  return (
    <DropdownMenu.Root>
      <DropdownMenu.Trigger asChild>
        <button
          type="button"
          className="inline-flex h-10 items-center gap-2 rounded-lg px-2 text-sm font-medium text-zinc-700 transition-colors hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500"
        >
          <span className="flex size-8 items-center justify-center rounded-full bg-primary-50 text-primary-600">
            <UserRound aria-hidden="true" className="size-4" />
          </span>
          <span className="hidden max-w-40 truncate sm:inline">{me.name}</span>
          <ChevronDown aria-hidden="true" className="size-4 text-zinc-500" />
          <span className="sr-only sm:hidden">{me.name}のメニュー</span>
        </button>
      </DropdownMenu.Trigger>
      <DropdownMenu.Portal>
        <DropdownMenu.Content
          align="end"
          sideOffset={8}
          className="z-50 min-w-56 rounded-xl border border-zinc-200 bg-white p-1 shadow-lg"
        >
          <div className="px-3 py-2">
            <p className="truncate text-sm font-medium">{me.name}</p>
            <p className="truncate text-xs text-zinc-500">{me.email}</p>
          </div>
          <DropdownMenu.Separator className="my-1 h-px bg-zinc-200" />
          <DropdownMenu.Item
            className={ITEM_CLASS}
            onSelect={() => router.push("/settings/password")}
          >
            <KeyRound aria-hidden="true" className="size-4" />
            パスワード変更
          </DropdownMenu.Item>
          <DropdownMenu.Item className={ITEM_CLASS} onSelect={handleLogout}>
            <LogOut aria-hidden="true" className="size-4" />
            ログアウト
          </DropdownMenu.Item>
        </DropdownMenu.Content>
      </DropdownMenu.Portal>
    </DropdownMenu.Root>
  );
}
