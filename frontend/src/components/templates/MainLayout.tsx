import type { ReactNode } from "react";
import { ToastProvider } from "@/components/elements/Toast";
import { Header } from "@/components/templates/Header";
import { Sidebar } from "@/components/templates/Sidebar";
import { BadgesProvider } from "@/features/notifications/providers/BadgesProvider";
import { MeProvider } from "@/features/auth/providers/MeProvider";
import type { MeResponse } from "@/features/auth/types";
import { fetchServer } from "@/lib/fetchServer";

/**
 * ログイン後の共通レイアウト。`GET /api/me` を呼び（401 なら /login へ）、サイドバーとヘッダーを描画する。
 * Cookie を読むため、呼び出し側は `<Suspense>` の中に置く。
 */
export async function MainLayout({ children }: { children: ReactNode }) {
  const { data: me } = await fetchServer<MeResponse>("/api/me");

  return (
    <MeProvider me={me}>
      <ToastProvider>
        <BadgesProvider>
          <div className="flex min-h-screen bg-zinc-50">
            <Sidebar />
            <div className="min-w-0 flex-1">
              <Header />
              <main className="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
                {children}
              </main>
            </div>
          </div>
        </BadgesProvider>
      </ToastProvider>
    </MeProvider>
  );
}

/** `GET /api/me` の応答を待つ間の表示 */
export function MainLayoutSkeleton() {
  return (
    <div className="flex min-h-screen bg-zinc-50">
      <div className="hidden w-64 shrink-0 border-r border-zinc-200 bg-white md:block" />
      <div className="min-w-0 flex-1">
        <div className="h-16 border-b border-zinc-200 bg-white" />
        <div className="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
          <div className="h-8 w-48 animate-pulse rounded-lg bg-zinc-100" />
        </div>
      </div>
    </div>
  );
}
