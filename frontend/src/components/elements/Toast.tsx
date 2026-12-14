"use client";

import { CircleAlert, CircleCheck } from "lucide-react";
import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useRef,
  useState,
  type ReactNode,
} from "react";

const TOAST_DURATION_MS = 4000;

type ToastTone = "success" | "error";

type ToastMessage = {
  text: string;
  tone: ToastTone;
};

type ToastContextValue = {
  showToast: (text: string, tone?: ToastTone) => void;
};

const ToastContext = createContext<ToastContextValue | null>(null);

export function useToast(): ToastContextValue {
  const context = useContext(ToastContext);
  if (context === null) {
    throw new Error("useToast は ToastProvider の中で使ってください");
  }
  return context;
}

/** PC は右下、スマホは下の中央に短く出し、数秒で消す */
export function ToastProvider({ children }: { children: ReactNode }) {
  const [toast, setToast] = useState<ToastMessage | null>(null);
  const timerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const showToast = useCallback((text: string, tone: ToastTone = "success") => {
    if (timerRef.current !== null) {
      clearTimeout(timerRef.current);
    }
    setToast({ text, tone });
    timerRef.current = setTimeout(() => setToast(null), TOAST_DURATION_MS);
  }, []);

  useEffect(
    () => () => {
      if (timerRef.current !== null) {
        clearTimeout(timerRef.current);
      }
    },
    [],
  );

  const value = useMemo(() => ({ showToast }), [showToast]);

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div
        role="status"
        aria-live="polite"
        className="pointer-events-none fixed inset-x-4 bottom-4 z-50 flex justify-center sm:inset-x-auto sm:right-6 sm:bottom-6 sm:justify-end"
      >
        {toast && (
          <div className="flex items-center gap-3 rounded-xl bg-zinc-900 px-4 py-3 text-sm text-white shadow-lg">
            {toast.tone === "success" ? (
              <CircleCheck
                aria-hidden="true"
                className="size-4 text-emerald-400"
              />
            ) : (
              <CircleAlert aria-hidden="true" className="size-4 text-red-400" />
            )}
            {toast.text}
          </div>
        )}
      </div>
    </ToastContext.Provider>
  );
}
