import { Suspense } from "react";
import { redirect } from "next/navigation";
import { Card } from "@/components/elements/Card";
import { Logo } from "@/components/elements/Logo";
import { LoginForm } from "@/features/auth/components/LoginForm";
import type { MeResponse } from "@/features/auth/types";
import { fetchServer } from "@/lib/fetchServer";
import { safeRedirect } from "@/utils/safeRedirect";

type LoginPageProps = {
  searchParams: Promise<{ redirect?: string | string[] }>;
};

async function LoginContent({ searchParams }: LoginPageProps) {
  const params = await searchParams;
  const redirectParam =
    typeof params.redirect === "string" ? params.redirect : undefined;

  // ログイン済みならフォームを出さず、遷移先へ移す
  const me = await fetchServer<MeResponse>("/api/me", {
    redirectOnUnauthorized: false,
  });
  if (me !== null) {
    redirect(safeRedirect(redirectParam));
  }

  return (
    <>
      <div className="text-center">
        <div className="flex justify-center">
          <Logo />
        </div>
        <h1 className="mt-6 text-2xl font-bold tracking-tight">ログイン</h1>
        <p className="mt-2 text-sm text-zinc-500">
          メールアドレスとパスワードを入力してください。
        </p>
      </div>
      <Card className="mt-8">
        <LoginForm redirect={redirectParam} />
      </Card>
    </>
  );
}

export default function LoginPage({ searchParams }: LoginPageProps) {
  return (
    <div className="flex min-h-screen items-center justify-center bg-zinc-50 px-4 py-12">
      <div className="w-full max-w-md">
        <Suspense>
          <LoginContent searchParams={searchParams} />
        </Suspense>
      </div>
    </div>
  );
}
