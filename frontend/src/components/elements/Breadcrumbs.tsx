import Link from "next/link";

export type BreadcrumbItem = {
  label: string;
  /** 省略すると現在のページ（リンクにしない） */
  href?: string;
};

type BreadcrumbsProps = {
  items: BreadcrumbItem[];
};

/** パンくず（例：企業 › 商談 › 見積 › 受注）。最後の項目が現在のページ */
export function Breadcrumbs({ items }: BreadcrumbsProps) {
  return (
    <nav aria-label="パンくず" className="text-sm text-zinc-500">
      {items.map((item, index) => (
        <span key={`${item.label}-${index}`}>
          {index > 0 && <span aria-hidden="true"> › </span>}
          {item.href === undefined ? (
            <span aria-current="page">{item.label}</span>
          ) : (
            <Link
              href={item.href}
              className="text-primary-600 hover:text-primary-700"
            >
              {item.label}
            </Link>
          )}
        </span>
      ))}
    </nav>
  );
}
