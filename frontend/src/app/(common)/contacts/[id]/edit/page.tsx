import { notFound } from "next/navigation";
import { Suspense } from "react";
import { Forbidden } from "@/components/elements/Forbidden";
import { ListSkeleton } from "@/components/elements/list/ListSkeleton";
import { fetchContact } from "@/features/contacts/api/contactsServer";
import { ContactForm } from "@/features/contacts/components/ContactForm";
import { ApiError } from "@/lib/errors";

const NOT_FOUND = 404;

type EditContactPageProps = {
  params: Promise<{ id: string }>;
};

async function loadContact(id: string) {
  try {
    return await fetchContact(id);
  } catch (error) {
    if (error instanceof ApiError && error.status === NOT_FOUND) {
      notFound();
    }
    throw error;
  }
}

async function EditContactContent({ params }: EditContactPageProps) {
  const { id } = await params;
  const contact = await loadContact(id);

  // 所属企業の担当営業と管理者だけが編集できる（API の更新も 403 になる）
  if (!contact.can.update) {
    return (
      <Forbidden
        backHref={`/contacts/${encodeURIComponent(id)}`}
        backLabel="担当者の詳細へ戻る"
      />
    );
  }

  return <ContactForm company={contact.company} contact={contact} />;
}

export default function EditContactPage({ params }: EditContactPageProps) {
  return (
    <div className="mx-auto max-w-2xl">
      <div className="mb-8">
        <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
          担当者を編集
        </h1>
        <p className="mt-2 text-sm text-zinc-500">担当者の情報を変更します。</p>
      </div>
      <Suspense fallback={<ListSkeleton />}>
        <EditContactContent params={params} />
      </Suspense>
    </div>
  );
}
