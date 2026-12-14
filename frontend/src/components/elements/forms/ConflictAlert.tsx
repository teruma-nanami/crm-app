import { TriangleAlert } from "lucide-react";

type ConflictAlertProps = {
  /** API が返した 409 の文言 */
  message: string;
};

/** 409（ほかのユーザーが先に更新した）。フォームの上に出し、入力内容は残す */
export function ConflictAlert({ message }: ConflictAlertProps) {
  return (
    <div
      role="alert"
      className="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700"
    >
      <TriangleAlert aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
      <p>{message}</p>
    </div>
  );
}
