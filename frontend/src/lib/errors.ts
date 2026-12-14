/** API が返したエラー。`status` は HTTP ステータス、`errors` は 422 の項目別メッセージ */
export class ApiError extends Error {
  readonly status: number;
  readonly errors: Record<string, string[]>;

  constructor(
    status: number,
    message: string,
    errors: Record<string, string[]> = {},
  ) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errors = errors;
  }
}

/** 403：権限がない */
export class ForbiddenError extends ApiError {
  constructor(message: string) {
    super(403, message);
    this.name = "ForbiddenError";
  }
}

/** 409：ほかのユーザーが先に更新した */
export class ConflictError extends ApiError {
  constructor(message: string) {
    super(409, message);
    this.name = "ConflictError";
  }
}

/** 422：入力値または業務上のエラー */
export class ValidationError extends ApiError {
  constructor(message: string, errors: Record<string, string[]>) {
    super(422, message, errors);
    this.name = "ValidationError";
  }
}

type ErrorBody = {
  message?: unknown;
  errors?: unknown;
};

function isStringArrayRecord(
  value: unknown,
): value is Record<string, string[]> {
  return (
    typeof value === "object" &&
    value !== null &&
    Object.values(value).every(
      (v) => Array.isArray(v) && v.every((m) => typeof m === "string"),
    )
  );
}

/** 失敗した応答の本文から、ステータスに応じたエラーを作る */
export async function toApiError(response: Response): Promise<ApiError> {
  let body: ErrorBody = {};
  try {
    body = (await response.json()) as ErrorBody;
  } catch {
    // 本文が JSON でない場合は既定の文言を使う
  }

  const message =
    typeof body.message === "string" && body.message !== ""
      ? body.message
      : "通信に失敗しました。時間をおいてもう一度お試しください";
  const errors = isStringArrayRecord(body.errors) ? body.errors : {};

  switch (response.status) {
    case 403:
      return new ForbiddenError(message);
    case 409:
      return new ConflictError(message);
    case 422:
      return new ValidationError(message, errors);
    default:
      return new ApiError(response.status, message, errors);
  }
}
