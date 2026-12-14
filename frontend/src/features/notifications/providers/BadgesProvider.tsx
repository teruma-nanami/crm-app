"use client";

import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import { fetchBadges } from "@/features/notifications/api/notifications";
import type { Badges } from "@/features/notifications/types";

/** 画面上部の件数を取り直す間隔 */
const POLL_INTERVAL_MS = 30_000;

type BadgesContextValue = {
  /** 最初の取得が終わるまで null */
  badges: Badges | null;
  refresh: () => Promise<void>;
};

const BadgesContext = createContext<BadgesContextValue | null>(null);

/** 画面上部の件数を `GET /api/me/badges` から30秒ごとに取得し、画面全体へ配る */
export function BadgesProvider({ children }: { children: ReactNode }) {
  const [badges, setBadges] = useState<Badges | null>(null);

  const refresh = useCallback(async () => {
    try {
      const response = await fetchBadges();
      setBadges(response.data);
    } catch {
      // 一時的な失敗は表示を変えず、次の取得で回復する（401 は http() がログイン画面へ移す）
    }
  }, []);

  useEffect(() => {
    // 最初の取得は非同期で行い、effect の中で同期的に状態を変えない
    const first = setTimeout(refresh, 0);
    const timer = setInterval(refresh, POLL_INTERVAL_MS);

    return () => {
      clearTimeout(first);
      clearInterval(timer);
    };
  }, [refresh]);

  const value = useMemo(() => ({ badges, refresh }), [badges, refresh]);

  return (
    <BadgesContext.Provider value={value}>{children}</BadgesContext.Provider>
  );
}

export function useBadges(): BadgesContextValue {
  const context = useContext(BadgesContext);
  if (context === null) {
    throw new Error("useBadges は BadgesProvider の中で使ってください");
  }
  return context;
}
