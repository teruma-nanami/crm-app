"use client";

import { Copy, Download, Pencil, Send, Trash2 } from "lucide-react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Dialog } from "@/components/elements/Dialog";
import { useToast } from "@/components/elements/Toast";
import {
  deleteQuote,
  downloadQuotePdf,
  reviseQuote,
  submitQuote,
} from "@/features/quotes/api/quotes";
import type { QuoteDetail } from "@/features/quotes/types";
import { ApiError } from "@/lib/errors";

type QuoteActionsProps = {
  quote: QuoteDetail;
};

type Dialogs = "submit" | "revise" | "delete" | null;

const FALLBACK_ERROR = "操作に失敗しました。時間をおいてもう一度お試しください";

/** 見積詳細の操作ボタン。`can` が true の操作だけを出す */
export function QuoteActions({ quote }: QuoteActionsProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [busy, setBusy] = useState<
    "submit" | "revise" | "delete" | "pdf" | null
  >(null);
  const [dialog, setDialog] = useState<Dialogs>(null);
  const [error, setError] = useState<string | null>(null);

  /** 操作を1つずつ実行する（実行中は重ねて押せない）。失敗したら文言を出す */
  async function run(
    kind: NonNullable<typeof busy>,
    action: () => Promise<void>,
  ) {
    if (busy !== null) {
      return;
    }
    setBusy(kind);
    setError(null);
    try {
      await action();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : FALLBACK_ERROR);
    }
    setBusy(null);
  }

  const handleSubmit = () =>
    run("submit", async () => {
      await submitQuote(quote.id, quote.lock_version);
      setDialog(null);
      showToast("見積を提出しました");
      router.refresh();
    });

  const handleRevise = () =>
    run("revise", async () => {
      const revised = await reviseQuote(quote.id);
      setDialog(null);
      showToast("新しい版を作成しました");
      router.push(`/quotes/${encodeURIComponent(revised.data.id)}`);
      router.refresh();
    });

  const handleDelete = () =>
    run("delete", async () => {
      await deleteQuote(quote.id);
      showToast("見積を削除しました");
      router.push(`/deals/${encodeURIComponent(quote.deal.id)}`);
      router.refresh();
    });

  const handleDownload = () =>
    run("pdf", () => downloadQuotePdf(quote.id, quote.number));

  const { can } = quote;

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap gap-3">
        {can.pdf && (
          <Button
            variant="secondary"
            onClick={() => void handleDownload()}
            loading={busy === "pdf"}
          >
            <Download aria-hidden="true" className="size-4" />
            PDF をダウンロード
          </Button>
        )}
        {can.update && (
          <Link
            href={`/quotes/${encodeURIComponent(quote.id)}/edit`}
            className={buttonClassName("secondary")}
          >
            <Pencil aria-hidden="true" className="size-4" />
            編集
          </Link>
        )}
        {can.submit && (
          <Button
            onClick={() => {
              setError(null);
              setDialog("submit");
            }}
            disabled={busy !== null}
          >
            <Send aria-hidden="true" className="size-4" />
            提出する
          </Button>
        )}
        {can.revise && (
          <Button
            variant="secondary"
            onClick={() => {
              setError(null);
              setDialog("revise");
            }}
            disabled={busy !== null}
          >
            <Copy aria-hidden="true" className="size-4" />
            新しい版を作る
          </Button>
        )}
        {can.delete && (
          <Button
            variant="danger"
            onClick={() => {
              setError(null);
              setDialog("delete");
            }}
            disabled={busy !== null}
          >
            <Trash2 aria-hidden="true" className="size-4" />
            削除
          </Button>
        )}
      </div>
      {error && dialog === null && (
        <p role="alert" className="text-sm text-red-700">
          {error}
        </p>
      )}
      {dialog === "submit" && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && busy === null) {
              setDialog(null);
            }
          }}
          title="見積を提出しますか？"
          description="提出すると修正できなくなります。修正するときは「新しい版を作る」を使います。"
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setDialog(null)}
                disabled={busy !== null}
              >
                キャンセル
              </Button>
              <Button
                onClick={() => void handleSubmit()}
                loading={busy === "submit"}
              >
                提出する
              </Button>
            </>
          }
        >
          {error && (
            <p role="alert" className="text-sm text-red-700">
              {error}
            </p>
          )}
        </Dialog>
      )}
      {dialog === "revise" && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && busy === null) {
              setDialog(null);
            }
          }}
          title="新しい版を作りますか？"
          description={`新しい版（${quote.base_number}-${quote.version + 1}）の下書きを作ります。元の版は旧版になり、元に戻せません。よろしいですか？`}
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setDialog(null)}
                disabled={busy !== null}
              >
                キャンセル
              </Button>
              <Button
                onClick={() => void handleRevise()}
                loading={busy === "revise"}
              >
                新しい版を作る
              </Button>
            </>
          }
        >
          {error && (
            <p role="alert" className="text-sm text-red-700">
              {error}
            </p>
          )}
        </Dialog>
      )}
      {dialog === "delete" && (
        <Dialog
          open
          onOpenChange={(open) => {
            if (!open && busy === null) {
              setDialog(null);
            }
          }}
          title="下書きを削除しますか？"
          description={`「${quote.number}」を削除します。この操作は元に戻せません。${quote.version >= 2 ? "削除しても元の版は旧版のままです。" : ""}`}
          footer={
            <>
              <Button
                variant="secondary"
                onClick={() => setDialog(null)}
                disabled={busy !== null}
              >
                キャンセル
              </Button>
              <Button
                variant="danger"
                onClick={() => void handleDelete()}
                loading={busy === "delete"}
              >
                削除する
              </Button>
            </>
          }
        >
          {error && (
            <p role="alert" className="text-sm text-red-700">
              {error}
            </p>
          )}
        </Dialog>
      )}
    </div>
  );
}
