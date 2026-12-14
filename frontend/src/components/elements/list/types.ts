/** 一覧 API の `meta`（Laravel のページネーション） */
export type PaginationMeta = {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
};

/** 一覧 API の応答（`data`・`meta`） */
export type Paginated<T> = {
  data: T[];
  meta: PaginationMeta;
};
