/** `page.tsx` の `searchParams`。同じキーが重なると配列になる */
export type RawSearchParams = Record<string, string | string[] | undefined>;

/** 一覧の絞り込み項目の検証方法 */
export type FieldSpec =
  | { kind: "text"; maxLength: number }
  | { kind: "id" }
  | { kind: "date" }
  | { kind: "enum"; values: readonly string[] };

export type ParsedListQuery = {
  /** 検証を通った絞り込み・並び替えの値（`page` は含まない） */
  params: Record<string, string>;
  /** 1以上のページ番号 */
  page: number;
  /** URL が検証済みの値と一致しているか（false なら `page.tsx` で redirect して正常化する） */
  clean: boolean;
};

const ID_PATTERN = /^[0-9A-Za-z]{26}$/;
const DATE_PATTERN = /^\d{4}-\d{2}-\d{2}$/;
const PAGE_PATTERN = /^[1-9]\d{0,8}$/;

/** `YYYY-MM-DD` で、実在する日付か（`2026-02-31` は不可） */
function isExistingDate(value: string): boolean {
  if (!DATE_PATTERN.test(value)) {
    return false;
  }
  const date = new Date(`${value}T00:00:00Z`);

  return !Number.isNaN(date.getTime()) && date.toISOString().startsWith(value);
}

function isValid(spec: FieldSpec, value: string): boolean {
  switch (spec.kind) {
    case "text":
      return value.length <= spec.maxLength;
    case "id":
      return ID_PATTERN.test(value);
    case "date":
      return isExistingDate(value);
    case "enum":
      return spec.values.includes(value);
  }
}

/**
 * 一覧の URL クエリを検証する。
 * 不正な値は取り除き、`clean: false` にする（`?page=1&page=2` のような重複は先頭を使う）。
 */
export function parseListQuery(
  raw: RawSearchParams,
  fields: Record<string, FieldSpec>,
  sortable: readonly string[],
): ParsedListQuery {
  let clean = true;
  const params: Record<string, string> = {};

  function read(key: string): string | undefined {
    const value = raw[key];
    if (Array.isArray(value)) {
      clean = false;
      return value[0];
    }
    return value;
  }

  for (const [key, spec] of Object.entries(fields)) {
    const value = read(key);
    if (value === undefined) {
      continue;
    }
    if (value === "" || !isValid(spec, value)) {
      clean = false;
      continue;
    }
    params[key] = value;
  }

  const sort = read("sort");
  if (sort !== undefined) {
    if (sortable.includes(sort.replace(/^-/, ""))) {
      params.sort = sort;
    } else {
      clean = false;
    }
  }

  let page = 1;
  const rawPage = read("page");
  if (rawPage !== undefined) {
    if (PAGE_PATTERN.test(rawPage)) {
      page = Number(rawPage);
    } else {
      clean = false;
    }
  }

  return { params, page, clean };
}

/** 空の値を除いてクエリ文字列（先頭の `?` なし）を作る。ページ1は省く */
export function buildQueryString(
  params: Record<string, string>,
  page: number = 1,
): string {
  const search = new URLSearchParams();
  for (const [key, value] of Object.entries(params)) {
    if (value !== "") {
      search.set(key, value);
    }
  }
  if (page > 1) {
    search.set("page", String(page));
  }
  return search.toString();
}

/** パスにクエリ文字列を付ける（クエリが空ならパスだけ） */
export function withQuery(path: string, query: string): string {
  return query === "" ? path : `${path}?${query}`;
}
