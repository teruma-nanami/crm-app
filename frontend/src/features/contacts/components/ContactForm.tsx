"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { createContact, updateContact } from "@/features/contacts/api/contacts";
import type { ContactDetail, ContactInput } from "@/features/contacts/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";

type ContactFormProps = {
  /** 所属企業。新規登録では登録画面へ引き継がれたもの、編集では変えられない */
  company: { id: string; name: string };
  /** 指定すると編集、なければ新規登録 */
  contact?: ContactDetail;
};

type Values = {
  name: string;
  department: string;
  title: string;
  email: string;
  phone: string;
  memo: string;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = ["name", "department", "title", "email", "phone", "memo"];

function initialValues(contact?: ContactDetail): Values {
  return {
    name: contact?.name ?? "",
    department: contact?.department ?? "",
    title: contact?.title ?? "",
    email: contact?.email ?? "",
    phone: contact?.phone ?? "",
    memo: contact?.memo ?? "",
  };
}

function nullIfEmpty(value: string): string | null {
  return value.trim() === "" ? null : value.trim();
}

export function ContactForm({ company, contact }: ContactFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const isEdit = contact !== undefined;
  const [values, setValues] = useState<Values>(() => initialValues(contact));
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function update<K extends keyof Values>(name: K, value: Values[K]) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  function buildInput(): ContactInput {
    const input: ContactInput = {
      name: values.name.trim(),
      department: nullIfEmpty(values.department),
      title: nullIfEmpty(values.title),
      email: nullIfEmpty(values.email),
      phone: nullIfEmpty(values.phone),
      memo: nullIfEmpty(values.memo),
    };
    if (isEdit) {
      input.lock_version = contact.lock_version;
    } else {
      input.company_id = company.id;
    }
    return input;
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (submitting) {
      return;
    }
    setErrors({});
    setFormError(null);
    setConflict(null);
    setSubmitting(true);

    try {
      const saved = isEdit
        ? await updateContact(contact.id, buildInput())
        : await createContact(buildInput());
      showToast(isEdit ? "担当者を更新しました" : "担当者を登録しました");
      router.push(`/contacts/${encodeURIComponent(saved.data.id)}`);
      router.refresh();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        // 入力欄に結び付かないエラー（企業がアーカイブ済みなど）は、フォームの上に出す
        if (!FIELD_NAMES.some((name) => error.errors[name] !== undefined)) {
          setFormError(error.message);
        }
      } else if (error instanceof ApiError) {
        setFormError(error.message);
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
      }
      setSubmitting(false);
    }
  }

  function describedBy(name: string): string | undefined {
    return errors[name] ? `${name}-error` : undefined;
  }

  const cancelHref = isEdit
    ? `/contacts/${encodeURIComponent(contact.id)}`
    : `/companies/${encodeURIComponent(company.id)}?tab=contacts`;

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
        <div className="space-y-1.5">
          <p className="text-sm font-medium text-zinc-700">所属企業</p>
          <p className="text-sm break-words">{company.name}</p>
          <p className="text-xs text-zinc-500">所属企業は変更できません。</p>
        </div>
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
        <FormField id="department" label="部署" error={errors.department?.[0]}>
          <Input
            id="department"
            maxLength={50}
            invalid={Boolean(errors.department)}
            aria-describedby={describedBy("department")}
            value={values.department}
            onChange={(event) => update("department", event.target.value)}
          />
        </FormField>
        <FormField id="title" label="役職" error={errors.title?.[0]}>
          <Input
            id="title"
            maxLength={50}
            invalid={Boolean(errors.title)}
            aria-describedby={describedBy("title")}
            value={values.title}
            onChange={(event) => update("title", event.target.value)}
          />
        </FormField>
        <FormField id="email" label="メール" error={errors.email?.[0]}>
          <Input
            id="email"
            type="email"
            maxLength={255}
            invalid={Boolean(errors.email)}
            aria-describedby={describedBy("email")}
            value={values.email}
            onChange={(event) => update("email", event.target.value)}
          />
        </FormField>
        <FormField id="phone" label="電話" error={errors.phone?.[0]}>
          <Input
            id="phone"
            type="tel"
            maxLength={20}
            invalid={Boolean(errors.phone)}
            aria-describedby={describedBy("phone")}
            value={values.phone}
            onChange={(event) => update("phone", event.target.value)}
          />
        </FormField>
        <FormField id="memo" label="メモ" error={errors.memo?.[0]}>
          <Textarea
            id="memo"
            rows={4}
            maxLength={2000}
            invalid={Boolean(errors.memo)}
            aria-describedby={describedBy("memo")}
            value={values.memo}
            onChange={(event) => update("memo", event.target.value)}
          />
        </FormField>
        <div className="flex flex-col-reverse gap-3 border-t border-zinc-200 pt-6 sm:flex-row sm:justify-end">
          <Link href={cancelHref} className={buttonClassName("secondary")}>
            キャンセル
          </Link>
          <Button type="submit" loading={submitting}>
            {isEdit ? "変更を保存する" : "担当者を登録する"}
          </Button>
        </div>
      </Card>
    </form>
  );
}
