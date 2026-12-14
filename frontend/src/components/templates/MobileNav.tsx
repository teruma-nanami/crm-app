"use client";

import * as RadixDialog from "@radix-ui/react-dialog";
import { Menu, X } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/elements/Button";
import { Logo } from "@/components/elements/Logo";
import { SidebarNav } from "@/components/templates/Sidebar";

/** md 未満で、ハンバーガーボタンから開くメニュー */
export function MobileNav() {
  const [open, setOpen] = useState(false);

  return (
    <RadixDialog.Root open={open} onOpenChange={setOpen}>
      <RadixDialog.Trigger asChild>
        <Button
          variant="ghost"
          size="icon"
          aria-label="メニューを開く"
          className="md:hidden"
        >
          <Menu aria-hidden="true" className="size-5" />
        </Button>
      </RadixDialog.Trigger>
      <RadixDialog.Portal>
        <RadixDialog.Overlay className="fixed inset-0 z-40 bg-zinc-900/40 backdrop-blur-sm" />
        <RadixDialog.Content className="fixed inset-y-0 left-0 z-50 w-72 max-w-[calc(100%-3rem)] overflow-y-auto bg-white p-4 shadow-xl">
          <RadixDialog.Title className="sr-only">メニュー</RadixDialog.Title>
          <RadixDialog.Description className="sr-only">
            画面を移動するメニュー
          </RadixDialog.Description>
          <div className="mb-6 flex h-8 items-center justify-between px-3">
            <Logo />
            <RadixDialog.Close asChild>
              <Button variant="ghost" size="icon" aria-label="メニューを閉じる">
                <X aria-hidden="true" className="size-5" />
              </Button>
            </RadixDialog.Close>
          </div>
          <SidebarNav onNavigate={() => setOpen(false)} />
        </RadixDialog.Content>
      </RadixDialog.Portal>
    </RadixDialog.Root>
  );
}
