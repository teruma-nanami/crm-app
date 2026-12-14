"use client";

import { useRouter } from "next/navigation";
import { useState, type FormEvent } from "react";
import { Button } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { updateCompanySetting } from "@/features/companySettings/api/companySettings";
import type { CompanySetting } from "@/features/companySettings/types";
import { ConflictError, ValidationError } from "@/lib/errors";

type CompanySettingFormProps = {
  setting: CompanySetting;
};

type Values = {
  name: string;
  postal_code: string;
  address: string;
  phone: string;
  invoice_registration_number: string;
  bank_account: string;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = [
  "name",
  "postal_code",
  "address",
  "phone",
  "invoice_registration_number",
  "bank_account",
];

function initialValues(setting: CompanySetting): Values {
  return {
    name: setting.name,
    postal_code: setting.postal_code ?? "",
    address: setting.address ?? "",
    phone: setting.phone ?? "",
    invoice_registration_number: setting.invoice_registration_number ?? "",
    bank_account: setting.bank_account ?? "",
  };
}

function emptyToNull(value: string): string | null {
  return value === "" ? null : value;
}

export function CompanySettingForm({ setting }: CompanySettingFormProps) {
  const router = useRouter();
  const { showToast } = useToast();
  const [values, setValues] = useState<Values>(() => initialValues(setting));
  const [lockVersion, setLockVersion] = useState(setting.lock_version);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  function update<K extends keyof Values>(name: K, value: Values[K]) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  function buildInput(): CompanySetting {
    return {
      name: values.name,
      postal_code: emptyToNull(values.postal_code),
      address: emptyToNull(values.address),
      phone: emptyToNull(values.phone),
      invoice_registration_number: emptyToNull(
        values.invoice_registration_number,
      ),
      bank_account: emptyToNull(values.bank_account),
      lock_version: lockVersion,
    };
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
      const { data } = await updateCompanySetting(buildInput());
      // 続けて保存できるよう、新しい版を持つ
      setLockVersion(data.lock_version);
      showToast("自社情報を保存しました");
      router.refresh();
    } catch (error) {
      if (error instanceof ConflictError) {
        setConflict(error.message);
      } else if (error instanceof ValidationError) {
        setErrors(error.errors);
        // 入力欄に結び付かないエラー（版の不正など）は、フォームの上に出す
        if (!FIELD_NAMES.some((name) => error.errors[name] !== undefined)) {
          setFormError(error.message);
        }
      } else {
        setFormError("保存に失敗しました。時間をおいてもう一度お試しください");
      }
    } finally {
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
        <FormField id="name" label="会社名" required error={errors.name?.[0]}>
          <Input
            id="name"
            required
            maxLength={100}
            invalid={Boolean(errors.name)}
            aria-describedby={describedBy("name")}
            value={values.name}
            onChange={(event) => update("name", event.target.value)}
          />
        </FormField>
        <FormField
          id="postal_code"
          label="郵便番号"
          hint="123-4567 の形式で入力してください"
          error={errors.postal_code?.[0]}
        >
          <Input
            id="postal_code"
            autoComplete="off"
            maxLength={8}
            invalid={Boolean(errors.postal_code)}
            aria-describedby={describedBy("postal_code")}
            value={values.postal_code}
            onChange={(event) => update("postal_code", event.target.value)}
          />
        </FormField>
        <FormField id="address" label="住所" error={errors.address?.[0]}>
          <Input
            id="address"
            autoComplete="off"
            maxLength={255}
            invalid={Boolean(errors.address)}
            aria-describedby={describedBy("address")}
            value={values.address}
            onChange={(event) => update("address", event.target.value)}
          />
        </FormField>
        <FormField id="phone" label="電話番号" error={errors.phone?.[0]}>
          <Input
            id="phone"
            type="tel"
            autoComplete="off"
            maxLength={20}
            invalid={Boolean(errors.phone)}
            aria-describedby={describedBy("phone")}
            value={values.phone}
            onChange={(event) => update("phone", event.target.value)}
          />
        </FormField>
        <FormField
          id="invoice_registration_number"
          label="適格請求書発行事業者の登録番号"
          hint="T と13桁の数字で入力してください（例：T1234567890123）"
          error={errors.invoice_registration_number?.[0]}
        >
          <Input
            id="invoice_registration_number"
            autoComplete="off"
            maxLength={14}
            invalid={Boolean(errors.invoice_registration_number)}
            aria-describedby={describedBy("invoice_registration_number")}
            value={values.invoice_registration_number}
            onChange={(event) =>
              update("invoice_registration_number", event.target.value)
            }
          />
        </FormField>
        <FormField
          id="bank_account"
          label="振込先"
          hint="請求書に載せる振込先を自由に入力してください"
          error={errors.bank_account?.[0]}
        >
          <Textarea
            id="bank_account"
            rows={4}
            maxLength={500}
            invalid={Boolean(errors.bank_account)}
            aria-describedby={describedBy("bank_account")}
            value={values.bank_account}
            onChange={(event) => update("bank_account", event.target.value)}
          />
        </FormField>
        <div className="flex justify-end border-t border-zinc-200 pt-6">
          <Button type="submit" loading={submitting}>
            変更を保存する
          </Button>
        </div>
      </Card>
    </form>
  );
}
