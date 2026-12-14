"use client";

import * as DropdownMenu from "@radix-ui/react-dropdown-menu";
import { EllipsisVertical } from "lucide-react";
import Link from "next/link";
import { useRef, useState, type DragEvent } from "react";
import { useToast } from "@/components/elements/Toast";
import {
  changeDealStage,
  fetchDealBoardClient,
} from "@/features/deals/api/deals";
import {
  DEAL_STAGE_LABELS,
  OPEN_DEAL_STAGES,
} from "@/features/deals/constants";
import type { BoardCard, BoardColumn } from "@/features/deals/types";
import { ApiError, ConflictError } from "@/lib/errors";
import { cn } from "@/utils/cn";
import { formatYen } from "@/utils/formatYen";

type DealBoardProps = {
  /** サーバーで取得した列（ステージ1〜7） */
  columns: BoardColumn[];
  /** ボードの取り直しに使う、検証済みの絞り込みのクエリ文字列 */
  query: string;
};

const ITEM_CLASS =
  "flex w-full cursor-pointer items-center rounded-lg px-3 py-2 text-sm text-zinc-700 outline-none data-[highlighted]:bg-zinc-100";

/** 列のカードを動かした結果の列を作る（件数・合計も合わせる） */
function moveCard(
  columns: BoardColumn[],
  card: BoardCard,
  toStage: number,
  lockVersion: number,
): BoardColumn[] {
  return columns.map((column) => {
    if (column.stage === card.stage) {
      return {
        ...column,
        count: column.count - 1,
        total_amount: column.total_amount - card.amount,
        cards: column.cards.filter((c) => c.id !== card.id),
      };
    }
    if (column.stage === toStage) {
      return {
        ...column,
        count: column.count + 1,
        total_amount: column.total_amount + card.amount,
        cards: [
          { ...card, stage: toStage, lock_version: lockVersion },
          ...column.cards,
        ],
      };
    }
    return column;
  });
}

/**
 * 商談のボード。担当の商談のカードは、ドラッグか「ステージを変更」のメニューで動かせる。
 * 失敗したら元に戻し、409 のときはボードを取り直す。
 */
export function DealBoard({ columns: initial, query }: DealBoardProps) {
  const { showToast } = useToast();
  const [columns, setColumns] = useState(initial);
  const [seenInitial, setSeenInitial] = useState(initial);
  const [draggingId, setDraggingId] = useState<string | null>(null);
  const [overStage, setOverStage] = useState<number | null>(null);
  // 通信中のカード（二重に動かさない）
  const pending = useRef(new Set<string>());

  // サーバーから新しい列が渡されたら、表示を入れ替える
  if (initial !== seenInitial) {
    setSeenInitial(initial);
    setColumns(initial);
  }

  async function move(card: BoardCard, toStage: number) {
    if (
      toStage === card.stage ||
      !card.can.changeStage ||
      pending.current.has(card.id)
    ) {
      return;
    }
    pending.current.add(card.id);
    const before = columns;
    setColumns((current) =>
      moveCard(current, card, toStage, card.lock_version),
    );

    try {
      const { data } = await changeDealStage(
        card.id,
        toStage,
        card.lock_version,
      );
      // 新しい版を反映する（続けて動かせるように）
      setColumns((current) =>
        current.map((column) => ({
          ...column,
          cards: column.cards.map((c) =>
            c.id === card.id ? { ...c, lock_version: data.lock_version } : c,
          ),
        })),
      );
    } catch (error) {
      setColumns(before);
      if (error instanceof ConflictError) {
        showToast(error.message, "error");
        try {
          const latest = await fetchDealBoardClient(query);
          setColumns(latest.data);
        } catch {
          showToast(
            "ボードを取得し直せませんでした。再読み込みしてください",
            "error",
          );
        }
      } else {
        showToast(
          error instanceof ApiError
            ? error.message
            : "ステージを変更できませんでした。時間をおいてもう一度お試しください",
          "error",
        );
      }
    } finally {
      pending.current.delete(card.id);
    }
  }

  function findCard(id: string): BoardCard | undefined {
    for (const column of columns) {
      const card = column.cards.find((c) => c.id === id);
      if (card !== undefined) {
        return card;
      }
    }
    return undefined;
  }

  function handleDrop(event: DragEvent<HTMLElement>, stage: number) {
    event.preventDefault();
    const id = event.dataTransfer.getData("text/plain");
    setOverStage(null);
    setDraggingId(null);
    const card = findCard(id);
    if (card !== undefined) {
      void move(card, stage);
    }
  }

  return (
    <div className="overflow-x-auto pb-2">
      <div className="flex gap-4">
        {columns.map((column) => {
          const droppable = OPEN_DEAL_STAGES.includes(column.stage);
          const label = DEAL_STAGE_LABELS[column.stage] ?? "不明";
          return (
            <section
              key={column.stage}
              aria-label={`${label}の列`}
              onDragOver={(event) => {
                if (droppable && draggingId !== null) {
                  event.preventDefault();
                  setOverStage(column.stage);
                }
              }}
              onDragLeave={() => setOverStage(null)}
              onDrop={(event) => droppable && handleDrop(event, column.stage)}
              className={cn(
                "w-64 shrink-0 rounded-2xl border bg-zinc-50 p-3",
                overStage === column.stage
                  ? "border-primary-500 bg-primary-50"
                  : "border-zinc-200",
              )}
            >
              <header className="mb-3">
                <h2 className="text-sm font-semibold">{label}</h2>
                <p className="mt-0.5 text-xs text-zinc-500">
                  {column.count}件・{formatYen(column.total_amount)}
                </p>
              </header>
              <ul className="space-y-2">
                {column.cards.map((card) => (
                  <BoardCardItem
                    key={card.id}
                    card={card}
                    dragging={draggingId === card.id}
                    onDragStart={() => setDraggingId(card.id)}
                    onDragEnd={() => {
                      setDraggingId(null);
                      setOverStage(null);
                    }}
                    onMove={(stage) => void move(card, stage)}
                  />
                ))}
              </ul>
              {column.has_more && (
                <p className="mt-3 text-xs text-zinc-500">
                  ほか{column.count - column.cards.length}
                  件は、表で確認してください。
                </p>
              )}
            </section>
          );
        })}
      </div>
    </div>
  );
}

type BoardCardItemProps = {
  card: BoardCard;
  dragging: boolean;
  onDragStart: () => void;
  onDragEnd: () => void;
  onMove: (stage: number) => void;
};

function BoardCardItem({
  card,
  dragging,
  onDragStart,
  onDragEnd,
  onMove,
}: BoardCardItemProps) {
  const draggable = card.can.changeStage;

  return (
    <li
      draggable={draggable}
      data-testid={`deal-card-${card.id}`}
      data-draggable={draggable ? "true" : "false"}
      onDragStart={(event) => {
        event.dataTransfer.setData("text/plain", card.id);
        event.dataTransfer.effectAllowed = "move";
        onDragStart();
      }}
      onDragEnd={onDragEnd}
      className={cn(
        "rounded-xl border border-zinc-200 bg-white p-3 text-sm shadow-sm",
        draggable && "cursor-grab",
        dragging && "opacity-50",
      )}
    >
      <div className="flex items-start justify-between gap-2">
        <Link
          href={`/deals/${encodeURIComponent(card.id)}`}
          draggable={false}
          className="font-medium break-words text-primary-600 hover:text-primary-700"
        >
          {card.name}
        </Link>
        {draggable && (
          <DropdownMenu.Root>
            <DropdownMenu.Trigger asChild>
              <button
                type="button"
                aria-label={`${card.name}のステージを変更`}
                className="-mt-1 -mr-1 inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-zinc-500 hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-500"
              >
                <EllipsisVertical aria-hidden="true" className="size-4" />
              </button>
            </DropdownMenu.Trigger>
            <DropdownMenu.Portal>
              <DropdownMenu.Content
                align="end"
                sideOffset={4}
                className="z-50 min-w-44 rounded-xl border border-zinc-200 bg-white p-1 shadow-lg"
              >
                <DropdownMenu.Label className="px-3 py-1.5 text-xs text-zinc-500">
                  ステージを変更
                </DropdownMenu.Label>
                {OPEN_DEAL_STAGES.filter((stage) => stage !== card.stage).map(
                  (stage) => (
                    <DropdownMenu.Item
                      key={stage}
                      className={ITEM_CLASS}
                      onSelect={() => onMove(stage)}
                    >
                      {DEAL_STAGE_LABELS[stage]}
                    </DropdownMenu.Item>
                  ),
                )}
              </DropdownMenu.Content>
            </DropdownMenu.Portal>
          </DropdownMenu.Root>
        )}
      </div>
      <p className="mt-1 text-xs break-words text-zinc-500">
        {card.company.name}
      </p>
      <p className="mt-2 font-medium">{formatYen(card.amount)}</p>
      <p className="mt-1 text-xs text-zinc-500">
        {card.owner.name}
        {card.expected_close_date !== null &&
          `・予定 ${card.expected_close_date}`}
      </p>
    </li>
  );
}
