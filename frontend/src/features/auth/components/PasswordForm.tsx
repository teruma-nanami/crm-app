"use client";

import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { useToast } from "@/components/elements/Toast";
import { changePassword } from "@/features/auth/api/auth";
import { ValidationError } from "@/lib/errors";

type Values = {
  current_password: string;
  password: string;
  password_confirmation: string;
};

const EMPTY_VALUES: Values = {
  current_password: "",
  password: "",
  password_confirmation: "",
};

export function PasswordForm() {
  const { showToast } = useToast();
  const [values, setValues] = useState<Values>(EMPTY_VALUES);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function update(name: keyof Values, value: string) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setErrors({});
    setFormError(null);

    try {
      await changePassword(values);
      setValues(EMPTY_VALUES);
      showToast("パスワードを変更しました");
    } catch (error) {
      if (error instanceof ValidationError) {
        setErrors(error.errors);
        if (Object.keys(error.errors).length === 0) {
          setFormError(error.message);
        }
      } else {
        setFormError(
          "パスワードの変更に失敗しました。時間をおいてもう一度お試しください",
        );
      }
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <Card className="space-y-5">
        {formError && (
          <p
            role="alert"
            className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {formError}
          </p>
        )}
        <FormField
          id="current_password"
          label="現在のパスワード"
          required
          error={errors.current_password?.[0]}
        >
          <Input
            id="current_password"
            type="password"
            autoComplete="current-password"
            required
            invalid={Boolean(errors.current_password)}
            aria-describedby={
              errors.current_password ? "current_password-error" : undefined
            }
            value={values.current_password}
            onChange={(event) => update("current_password", event.target.value)}
          />
        </FormField>
        <FormField
          id="password"
          label="新しいパスワード"
          required
          hint="8文字以上72文字以内で入力してください"
          error={errors.password?.[0]}
        >
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            required
            invalid={Boolean(errors.password)}
            aria-describedby={errors.password ? "password-error" : undefined}
            value={values.password}
            onChange={(event) => update("password", event.target.value)}
          />
        </FormField>
        <FormField
          id="password_confirmation"
          label="新しいパスワード（確認）"
          required
        >
          <Input
            id="password_confirmation"
            type="password"
            autoComplete="new-password"
            required
            value={values.password_confirmation}
            onChange={(event) =>
              update("password_confirmation", event.target.value)
            }
          />
        </FormField>
        <div className="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-6 sm:flex-row sm:justify-end">
          <Button type="submit" loading={submitting}>
            パスワードを変更する
          </Button>
        </div>
      </Card>
    </form>
  );
}
