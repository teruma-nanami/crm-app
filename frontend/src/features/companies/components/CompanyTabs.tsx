import { Inbox } from "lucide-react";
import Link from "next/link";
import type { ReactNode } from "react";
import { EmptyState } from "@/components/elements/EmptyState";
import { COMPANY_TABS } from "@/features/companies/constants";
import type { CompanyDetail } from "@/features/companies/types";
import { cn } from "@/utils/cn";

type CompanyTabsProps = {
  company: CompanyDetail;
  /** 選択中のタブ（`COMPANY_TABS` のキー） */
  activeTab: string;
  /** 選択中のタブの中身。まだ作っていないタブでは渡さない（0件の表示になる） */
  children?: ReactNode;
};

/** 企業詳細のタブ。選択は URL の `tab`。中身は各機能の Issue が表示する（未実装のタブは0件の表示） */
export function CompanyTabs({
  company,
  activeTab,
  children,
}: CompanyTabsProps) {
  const active =
    COMPANY_TABS.find((tab) => tab.key === activeTab) ?? COMPANY_TABS[0];
  const basePath = `/companies/${encodeURIComponent(company.id)}`;

  return (
    <section aria-label="関連データ">
      <nav
        aria-label="関連データのタブ"
        className="-mx-1 overflow-x-auto border-b border-zinc-200"
      >
        <ul className="flex gap-1 px-1">
          {COMPANY_TABS.map((tab) => (
            <li key={tab.key}>
              <Link
                href={`${basePath}?tab=${tab.key}`}
                aria-current={tab.key === active.key ? "page" : undefined}
                className={cn(
                  "inline-flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap",
                  tab.key === active.key
                    ? "border-primary-600 text-primary-700"
                    : "border-transparent text-zinc-500 hover:text-zinc-900",
                )}
              >
                {tab.label}
                <span className="text-xs tabular-nums">
                  {company.counts[tab.key] ?? 0}
                </span>
              </Link>
            </li>
          ))}
        </ul>
      </nav>
      <div className="mt-4 rounded-2xl border border-zinc-200 bg-white shadow-sm">
        {children ?? (
          <EmptyState icon={Inbox} title={`${active.label}はまだありません`} />
        )}
      </div>
    </section>
  );
}
