"use client";

import { Plus, UsersRound } from "lucide-react";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { EmptyState } from "@/components/elements/EmptyState";
import { DataTable, type Column } from "@/components/elements/list/DataTable";
import { Pagination } from "@/components/elements/list/Pagination";
import type { PaginationMeta } from "@/components/elements/list/types";
import { useToast } from "@/components/elements/Toast";
import { DepartmentDeleteDialog } from "@/features/departments/components/DepartmentDeleteDialog";
import { DepartmentFormDialog } from "@/features/departments/components/DepartmentFormDialog";
import type { DepartmentRow } from "@/features/departments/types";

type DepartmentsManagerProps = {
  departments: DepartmentRow[];
  meta: PaginationMeta;
};

type DialogState =
  | { type: "create" }
  | { type: "rename"; department: DepartmentRow }
  | { type: "delete"; department: DepartmentRow };

/** 部署の一覧と、作成・名前の変更・削除のダイアログ */
export function DepartmentsManager({
  departments,
  meta,
}: DepartmentsManagerProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [dialog, setDialog] = useState<DialogState | null>(null);

  function close() {
    setDialog(null);
  }

  function handleSaved(message: string) {
    close();
    showToast(message);
    router.refresh();
  }

  const columns: Column<DepartmentRow>[] = [
    {
      key: "name",
      header: "部署名",
      primary: true,
      cell: (department) => (
        <span className="font-medium">{department.name}</span>
      ),
    },
    {
      key: "users_count",
      header: "所属人数",
      cell: (department) => (
        <span className="tabular-nums">{department.users_count}人</span>
      ),
    },
    {
      key: "actions",
      header: "操作",
      cell: (department) => (
        <div className="flex justify-end gap-3 md:justify-start">
          {department.can.update && (
            <Button
              variant="secondary"
              onClick={() => setDialog({ type: "rename", department })}
            >
              名前を変更
            </Button>
          )}
          {department.can.delete && (
            <Button
              variant="ghost"
              onClick={() => setDialog({ type: "delete", department })}
            >
              削除
            </Button>
          )}
        </div>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex justify-end">
        <Button onClick={() => setDialog({ type: "create" })}>
          <Plus aria-hidden="true" className="size-4" />
          部署を追加
        </Button>
      </div>
      <DataTable
        caption="部署一覧"
        columns={columns}
        rows={departments}
        getRowKey={(department) => department.id}
        emptyState={
          <EmptyState
            icon={UsersRound}
            title="部署がまだ登録されていません"
            description="「部署を追加」から登録できます。"
          />
        }
      />
      <Pagination meta={meta} />
      {dialog?.type === "create" && (
        <DepartmentFormDialog onClose={close} onSaved={handleSaved} />
      )}
      {dialog?.type === "rename" && (
        <DepartmentFormDialog
          department={dialog.department}
          onClose={close}
          onSaved={handleSaved}
        />
      )}
      {dialog?.type === "delete" && (
        <DepartmentDeleteDialog
          department={dialog.department}
          onClose={close}
          onDeleted={() => handleSaved("部署を削除しました")}
        />
      )}
    </div>
  );
}
