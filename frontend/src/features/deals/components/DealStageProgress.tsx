import { Check } from "lucide-react";
import {
  DEAL_STAGE,
  DEAL_STAGE_LABELS,
  OPEN_DEAL_STAGES,
} from "@/features/deals/constants";
import { cn } from "@/utils/cn";

type DealStageProgressProps = {
  /** `DEAL_STAGE` の値 */
  stage: number;
};

/** ステージの進み具合。進行中は初回接触〜交渉の位置、受注・失注は結果を出す */
export function DealStageProgress({ stage }: DealStageProgressProps) {
  const closed = stage === DEAL_STAGE.WON || stage === DEAL_STAGE.LOST;

  return (
    <div>
      <ol
        aria-label="ステージの進み具合"
        className="grid grid-cols-5 gap-2 text-center text-xs sm:text-sm"
      >
        {OPEN_DEAL_STAGES.map((step) => {
          const done = !closed && step < stage;
          const current = !closed && step === stage;
          return (
            <li
              key={step}
              aria-current={current ? "step" : undefined}
              className={cn(
                "rounded-lg border px-1 py-2 break-words",
                current && "border-primary-600 bg-primary-600 text-white",
                done && "border-primary-200 bg-primary-50 text-primary-700",
                !current && !done && "border-zinc-200 text-zinc-500",
              )}
            >
              {done && <Check aria-hidden="true" className="mx-auto size-4" />}
              {DEAL_STAGE_LABELS[step]}
              {done && <span className="sr-only">（完了）</span>}
              {current && <span className="sr-only">（現在）</span>}
            </li>
          );
        })}
      </ol>
      {closed && (
        <p
          className={cn(
            "mt-3 text-sm font-medium",
            stage === DEAL_STAGE.WON ? "text-emerald-700" : "text-red-700",
          )}
        >
          この商談は{DEAL_STAGE_LABELS[stage]}です
        </p>
      )}
    </div>
  );
}
