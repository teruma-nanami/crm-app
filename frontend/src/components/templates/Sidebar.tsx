"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Logo } from "@/components/elements/Logo";
import {
  ADMIN_NAV_ITEMS,
  NAV_ITEMS,
  type NavItem,
} from "@/constants/navigation";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";
import { cn } from "@/utils/cn";

type SidebarNavProps = {
  /** リンクを選んだとき（モバイルのメニューを閉じるために使う） */
  onNavigate?: () => void;
};

function NavLink({
  item,
  onNavigate,
}: {
  item: NavItem;
  onNavigate?: () => void;
}) {
  const pathname = usePathname();
  const active = pathname === item.href || pathname.startsWith(`${item.href}/`);
  const Icon = item.icon;

  return (
    <Link
      href={item.href}
      onClick={onNavigate}
      aria-current={active ? "page" : undefined}
      className={cn(
        "flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors",
        active
          ? "bg-primary-50 text-primary-600"
          : "text-zinc-600 hover:bg-zinc-100",
      )}
    >
      <Icon aria-hidden="true" className="size-4" />
      {item.label}
    </Link>
  );
}

/** メニューの一覧。管理メニューは管理者にだけ出す（表示制御のみ。認可は API とサーバー側で行う） */
export function SidebarNav({ onNavigate }: SidebarNavProps) {
  const me = useMe();
  const isAdmin = me.role === USER_ROLE.ADMIN;

  return (
    <nav aria-label="メインメニュー" className="space-y-6">
      <ul className="space-y-1">
        {NAV_ITEMS.map((item) => (
          <li key={item.href}>
            <NavLink item={item} onNavigate={onNavigate} />
          </li>
        ))}
      </ul>
      {isAdmin && (
        <div>
          <p className="px-3 pb-2 text-xs font-medium text-zinc-500">管理</p>
          <ul className="space-y-1">
            {ADMIN_NAV_ITEMS.map((item) => (
              <li key={item.href}>
                <NavLink item={item} onNavigate={onNavigate} />
              </li>
            ))}
          </ul>
        </div>
      )}
    </nav>
  );
}

/** md 以上で左に固定するサイドバー */
export function Sidebar() {
  return (
    <aside className="hidden w-64 shrink-0 border-r border-zinc-200 bg-white md:block">
      <div className="sticky top-0 flex h-screen flex-col gap-6 overflow-y-auto p-4">
        <Link href="/dashboard" className="flex h-8 items-center px-3">
          <Logo />
        </Link>
        <SidebarNav />
      </div>
    </aside>
  );
}
