"use client";

import { createContext, useContext, type ReactNode } from "react";
import type { Me } from "@/features/auth/types";

const MeContext = createContext<Me | null>(null);

/** layout がサーバー側で取得したログイン中のユーザーを、画面全体へ配る */
export function MeProvider({ me, children }: { me: Me; children: ReactNode }) {
  return <MeContext.Provider value={me}>{children}</MeContext.Provider>;
}

export function useMe(): Me {
  const me = useContext(MeContext);
  if (me === null) {
    throw new Error("useMe は MeProvider の中で使ってください");
  }
  return me;
}
