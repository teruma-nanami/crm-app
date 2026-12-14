"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useRef, useState, type FormEvent } from "react";
import { Button, buttonClassName } from "@/components/elements/Button";
import { Card } from "@/components/elements/Card";
import { ConflictAlert } from "@/components/elements/forms/ConflictAlert";
import {
  EntityPicker,
  type PickerOption,
} from "@/components/elements/forms/EntityPicker";
import { FormField } from "@/components/elements/forms/FormField";
import { Input } from "@/components/elements/forms/Input";
import { Select } from "@/components/elements/forms/Select";
import { Textarea } from "@/components/elements/forms/Textarea";
import { useToast } from "@/components/elements/Toast";
import { USER_ROLE } from "@/constants/userRole";
import { useMe } from "@/features/auth/providers/MeProvider";
import {
  createCompany,
  existsCompanyName,
  updateCompany,
} from "@/features/companies/api/companies";
import {
  COMPANY_STATUS,
  COMPANY_STATUS_LABELS,
} from "@/features/companies/constants";
import type { CompanyDetail, CompanyInput } from "@/features/companies/types";
import { ApiError, ConflictError, ValidationError } from "@/lib/errors";

type CompanyFormProps = {
  /** 指定すると編集、なければ新規登録 */
  company?: CompanyDetail;
};

type Values = {
  name: string;
  industry: string;
  postal_code: string;
  address: string;
  phone: string;
  website: string;
  status: string;
  memo: string;
};

/** 入力欄の近くに出せる項目（これ以外のキーのエラーは、フォームの上に出す） */
const FIELD_NAMES = [
  "name",
  "industry",
  "postal_code",
  "address",
  "phone",
  "website",
  "status",
  "owner_id",
  "memo",
];

const STATUS_OPTIONS = [
  COMPANY_STATUS.PROSPECT,
  COMPANY_STATUS.ACTIVE,
  COMPANY_STATUS.DORMANT,
];

const OWNER_REQUIRED_MESSAGE = "担当営業を候補から選んでください";

function initialValues(company?: CompanyDetail): Values {
  return {
    name: company?.name ?? "",
    industry: company?.industry ?? "",
    postal_code: company?.postal_code ?? "",
    address: company?.address ?? "",
    phone: company?.phone ?? "",
    website: company?.website ?? "",
    status: String(company?.status ?? COMPANY_STATUS.PROSPECT),
    memo: company?.memo ?? "",
  };
}

function nullIfEmpty(value: string): string | null {
  return value.trim() === "" ? null : value.trim();
}

export function CompanyForm({ company }: CompanyFormProps) {
  const router = useRouter();
  const me = useMe();
  const { showToast } = useToast();
  const isEdit = company !== undefined;
  const [values, setValues] = useState<Values>(() => initialValues(company));
  const [owner, setOwner] = useState<PickerOption | null>(
    company?.owner ?? { id: me.id, name: me.name },
  );
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [conflict, setConflict] = useState<string | null>(null);
  const [duplicate, setDuplicate] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const nameRef = useRef(values.name);
  nameRef.current = values.name;

  function update<K extends keyof Values>(name: K, value: Values[K]) {
    setValues((current) => ({ ...current, [name]: value }));
  }

  /** 会社名の欄を離れたとき、同じ名前の企業があれば警告する（保存は止めない） */
  async function checkDuplicate() {
    const name = values.name.trim();
    if (name === "" || name.length > 100) {
      setDuplicate(false);
      return;
    }
    try {
      const exists = await existsCompanyName(name, company?.id);
      // 確認中に会社名が変わっていたら、古い結果は捨てる
      if (nameRef.current.trim() === name) {
        setDuplicate(exists);
      }
    } catch {
      // 確認に失敗しても入力は続けられる。保存時にサーバーが検証する
      setDuplicate(false);
    }
  }

  function buildInput(ownerId: string): CompanyInput {
    const input: CompanyInput = {
      name: values.name.trim(),
      industry: nullIfEmpty(values.industry),
      postal_code: nullIfEmpty(values.postal_code),
      address: nullIfEmpty(values.address),
      phone: nullIfEmpty(values.phone),
      website: nullIfEmpty(values.website),
      status: Number(values.status),
      owner_id: ownerId,
      memo: nullIfEmpty(values.memo),
    };
    if (isEdit) {
      input.lock_version = company.lock_version;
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

    if (owner === null) {
      setErrors({ owner_id: [OWNER_REQUIRED_MESSAGE] });
      return;
    }
    setSubmitting(true);

    try {
      const saved = isEdit
        ? await updateCompany(company.id, buildInput(owner.id))
        : await createCompany(buildInput(owner.id));
      showToast(isEdit ? "企業を更新しました" : "企業を登録しました");
      router.push(`/companies/${encodeURIComponent(saved.data.id)}`);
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
      } else if (error instanceof ApiError) {
        // 403 など、サーバーが理由を返したもの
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
    ? `/companies/${encodeURIComponent(company.id)}`
    : "/companies";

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
            onChange={(event) => {
              update("name", event.target.value);
              setDuplicate(false);
            }}
            onBlur={() => void checkDuplicate()}
          />
          {duplicate && (
            <p role="status" className="text-xs text-amber-700">
              同じ名前の企業があります
            </p>
          )}
        </FormField>
        <FormField id="status" label="区分" required error={errors.status?.[0]}>
          <Select
            id="status"
            required
            invalid={Boolean(errors.status)}
            aria-describedby={describedBy("status")}
            value={values.status}
            onChange={(event) => update("status", event.target.value)}
          >
            {STATUS_OPTIONS.map((status) => (
              <option key={status} value={status}>
                {COMPANY_STATUS_LABELS[status]}
              </option>
            ))}
          </Select>
        </FormField>
        <FormField
          id="owner_id"
          label="担当営業"
          required
          hint="名前で検索して選びます"
          error={errors.owner_id?.[0]}
        >
          <EntityPicker
            id="owner_id"
            endpoint="/api/users"
            params={{ is_active: "1" }}
            isSelectable={(row) => row.role !== USER_ROLE.VIEWER}
            value={owner}
            onChange={setOwner}
            invalid={Boolean(errors.owner_id)}
            aria-describedby={describedBy("owner_id")}
          />
        </FormField>
        <FormField id="industry" label="業種" error={errors.industry?.[0]}>
          <Input
            id="industry"
            maxLength={50}
            invalid={Boolean(errors.industry)}
            aria-describedby={describedBy("industry")}
            value={values.industry}
            onChange={(event) => update("industry", event.target.value)}
          />
        </FormField>
        <FormField
          id="postal_code"
          label="郵便番号"
          error={errors.postal_code?.[0]}
        >
          <Input
            id="postal_code"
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
            maxLength={255}
            invalid={Boolean(errors.address)}
            aria-describedby={describedBy("address")}
            value={values.address}
            onChange={(event) => update("address", event.target.value)}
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
        <FormField id="website" label="Webサイト" error={errors.website?.[0]}>
          <Input
            id="website"
            type="url"
            maxLength={255}
            placeholder="https://example.com"
            invalid={Boolean(errors.website)}
            aria-describedby={describedBy("website")}
            value={values.website}
            onChange={(event) => update("website", event.target.value)}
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
            {isEdit ? "変更を保存する" : "企業を登録する"}
          </Button>
        </div>
      </Card>
    </form>
  );
}
