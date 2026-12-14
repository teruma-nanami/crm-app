import { Suspense } from "react";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchCompanySetting } from "@/features/companySettings/api/companySettingsServer";
import { CompanySettingForm } from "@/features/companySettings/components/CompanySettingForm";

async function CompanySettingContent() {
  const setting = await fetchCompanySetting();

  return <CompanySettingForm setting={setting} />;
}

export default function CompanySettingsPage() {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          自社情報
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          見積書・請求書などの帳票に載せる自社の情報を設定します。
        </p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <CompanySettingContent />
      </Suspense>
    </div>
  );
}
