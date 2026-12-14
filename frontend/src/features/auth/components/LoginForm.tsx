"use client";

import { CircleAlert } from "lucide-react";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { login } from "@/features/auth/api/auth";
import { ApiError, ValidationError } from "@/lib/errors";
import { safeRedirect } from "@/utils/safeRedirect";

const TOO_MANY_REQUESTS = 429;

type LoginFormProps = {
  /** `redirect` クエリの値（未検証） */
  redirect?: string;
};

export function LoginForm({ redirect }: LoginFormProps) {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setFormError(null);

    try {
      await login({ email, password });
      // 画面の状態（入力値・送信中）を残さないため、ルーターを使わず全体を読み込み直す
      window.location.assign(safeRedirect(redirect));
    } catch (error) {
      if (error instanceof ValidationError) {
        setFormError(error.errors.email?.[0] ?? error.message);
      } else if (
        error instanceof ApiError &&
        error.status === TOO_MANY_REQUESTS
      ) {
        setFormError(error.message);
      } else {
        setFormError(
          "ログインに失敗しました。時間をおいてもう一度お試しください",
        );
      }
      setSubmitting(false);
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate className="space-y-5">
      {formError && (
        <div
          role="alert"
          className="flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
        >
          <CircleAlert aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
          {formError}
        </div>
      )}
      <FormField id="email" label="メールアドレス" required>
        <Input
          id="email"
          type="email"
          autoComplete="username"
          required
          value={email}
          onChange={(event) => setEmail(event.target.value)}
        />
      </FormField>
      <FormField id="password" label="パスワード" required>
        <Input
          id="password"
          type="password"
          autoComplete="current-password"
          required
          value={password}
          onChange={(event) => setPassword(event.target.value)}
        />
      </FormField>
      <Button type="submit" size="lg" loading={submitting} className="w-full">
        ログイン
      </Button>
    </form>
  );
}
