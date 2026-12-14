import { PasswordForm } from "@/features/auth/components/PasswordForm";

export default function PasswordPage() {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          パスワード変更
        </h1>
        <p className="mt-2 text-sm text-zinc-500">
          現在のパスワードと、新しいパスワードを入力してください。
        </p>
      </div>
      <PasswordForm />
    </div>
  );
}
