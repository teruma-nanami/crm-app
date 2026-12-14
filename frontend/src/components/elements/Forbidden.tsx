import { ShieldAlert } from "lucide-react";
import Link from "next/link";

type ForbiddenProps = {
  /** 戻り先のリンク（一覧など） */
  backHref?: string;
  backLabel?: string;
};

/** 403 の画面 */
export function Forbidden({
  backHref = "/dashboard",
  backLabel = "ダッシュボードへ戻る",
}: ForbiddenProps) {
  return (
    <div className="flex flex-col items-center py-16 text-center">
      <div className="flex size-12 items-center justify-center rounded-full bg-amber-50 text-amber-700">
        <ShieldAlert aria-hidden="true" className="size-6" />
      </div>
      <h1 className="mt-4 text-base font-semibold">
        この操作を行う権限がありません
      </h1>
      <Link
        href={backHref}
        className="mt-6 text-sm font-medium text-primary-600 hover:text-primary-700"
      >
        {backLabel}
      </Link>
    </div>
  );
}
