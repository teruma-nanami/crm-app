"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Select } from "@/components/elements/forms/Select";
import { useToast } from "@/components/elements/Toast";
import { USER_ROLE, USER_ROLE_LABELS } from "@/constants/userRole";
import { createUser, updateUser } from "@/features/users/api/users";
import type {
  DepartmentOption,
  UserDetail,
  UserInput,
} from "@/features/users/types";
import { ConflictError, ValidationError } from "@/lib/errors";

type UserFormProps = {
  departments: DepartmentOption[];
  /** 指定すると編集、なければ新規登録 */
  user?: UserDetail;
};

type Values = {
  name: string;
  email: string;
  password: string;
  role: string;
  department_id: string;
  is_active: boolean;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = ["name", "email", "password", "role", "department_id"];

const ROLE_OPTIONS = [USER_ROLE.ADMIN, USER_ROLE.SALES, USER_ROLE.VIEWER];

const LIST_PATH = "/admin/users";

function initialValues(user?: UserDetail): Values {
  return {
    name: user?.name ?? "",
    email: user?.email ?? "",
    password: "",
    role: String(user?.role ?? USER_ROLE.SALES),
    department_id: user?.department?.id ?? "",
    is_active: user?.is_active ?? true,
  };
}

export function UserForm({ departments, user }: UserFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const isEdit = user !== undefined;
  const [values, setValues] = useState<Values>(() => initialValues(user));
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function update<K extends keyof Values>(name: K, value: Values[K]) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  function buildInput(): UserInput {
    const input: UserInput = {
      name: values.name,
      email: values.email,
      role: Number(values.role),
      department_id: values.department_id === "" ? null : values.department_id,
    };
    if (values.password !== "") {
      input.password = values.password;
    }
    if (isEdit) {
      input.is_active = values.is_active;
      input.lock_version = user.lock_version;
    }
    return input;
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setSubmitting(true);
    setErrors({});
    setFormError(null);
    setConflict(null);

    try {
      if (isEdit) {
        await updateUser(user.id, buildInput());
      } else {
        await createUser(buildInput());
      }
      showToast(isEdit ? "ユーザーを更新しました" : "ユーザーを追加しました");
      router.push(LIST_PATH);
      router.refresh();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        // 入力欄に結び付かないエラー（業務エラーなど）は、フォームの上に出す
        if (!FIELD_NAMES.some((name) => error.errors[name] !== undefined)) {
          setFormError(error.message);
        }
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
      }
      setSubmitting(false);
    }
  }

  function describedBy(name: string): string | undefined {
    return errors[name] ? `${name}-error` : undefined;
  }

  return (
    <form onSubmit={handleSubmit} noValidate>
      <Card className="space-y-5">
        {conflict && <ConflictAlert message={conflict} />}
        {formError && (
          <p
            role="alert"
            className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700"
          >
            {formError}
          </p>
        )}
        <FormField id="name" label="氏名" required error={errors.name?.[0]}>
          <Input
            id="name"
            required
            maxLength={50}
            invalid={Boolean(errors.name)}
            aria-describedby={describedBy("name")}
            value={values.name}
            onChange={(event) => update("name", event.target.value)}
          />
        </FormField>
        <FormField
          id="email"
          label="メールアドレス"
          required
          error={errors.email?.[0]}
        >
          <Input
            id="email"
            type="email"
            autoComplete="off"
            required
            maxLength={255}
            invalid={Boolean(errors.email)}
            aria-describedby={describedBy("email")}
            value={values.email}
            onChange={(event) => update("email", event.target.value)}
          />
        </FormField>
        <FormField
          id="password"
          label="パスワード"
          required={!isEdit}
          hint={
            isEdit
              ? "変更する場合だけ入力してください（8文字以上72文字以内）"
              : "8文字以上72文字以内で入力してください"
          }
          error={errors.password?.[0]}
        >
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            required={!isEdit}
            invalid={Boolean(errors.password)}
            aria-describedby={describedBy("password")}
            value={values.password}
            onChange={(event) => update("password", event.target.value)}
          />
        </FormField>
        <FormField id="role" label="ロール" required error={errors.role?.[0]}>
          <Select
            id="role"
            required
            invalid={Boolean(errors.role)}
            aria-describedby={describedBy("role")}
            value={values.role}
            onChange={(event) => update("role", event.target.value)}
          >
            {ROLE_OPTIONS.map((role) => (
              <option key={role} value={role}>
                {USER_ROLE_LABELS[role]}
              </option>
            ))}
          </Select>
        </FormField>
        <FormField
          id="department_id"
          label="部署"
          error={errors.department_id?.[0]}
        >
          <Select
            id="department_id"
            invalid={Boolean(errors.department_id)}
            aria-describedby={describedBy("department_id")}
            value={values.department_id}
            onChange={(event) => update("department_id", event.target.value)}
          >
            <option value="">未所属</option>
            {departments.map((department) => (
              <option key={department.id} value={department.id}>
                {department.name}
              </option>
            ))}
          </Select>
        </FormField>
        {isEdit && (
          <div className="flex items-start gap-3">
            <input
              id="is_active"
              type="checkbox"
              checked={values.is_active}
              onChange={(event) => update("is_active", event.target.checked)}
              className="mt-0.5 size-4 rounded border-zinc-300 accent-primary-600"
            />
            <div>
              <label
                htmlFor="is_active"
                className="text-sm font-medium text-zinc-700"
              >
                有効
              </label>
              <p className="text-xs text-zinc-500">
                無効にすると、このユーザーはログインできなくなります。
              </p>
            </div>
          </div>
        )}
        <div className="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-6 sm:flex-row sm:justify-end">
          <Link href={LIST_PATH} className={buttonClassName("secondary")}>
            キャンセル
          </Link>
          <Button type="submit" loading={submitting}>
            {isEdit ? "変更を保存する" : "ユーザーを追加する"}
          </Button>
        </div>
      </Card>
    </form>
  );
}
