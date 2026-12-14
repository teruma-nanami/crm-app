import { Suspense, type ReactNode } from "react";
import {
  MainLayout,
  MainLayoutSkeleton,
} from "@/components/templates/MainLayout";

export default function CommonLayout({ children }: { children: ReactNode }) {
  return (
    <Suspense fallback={<MainLayoutSkeleton />}>
      <MainLayout>{children}</MainLayout>
    </Suspense>
  );
}
