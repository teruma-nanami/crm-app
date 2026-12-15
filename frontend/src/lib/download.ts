import { http } from "@/lib/fetch";

/**
 * API のファイルを取得して、ブラウザの保存ダイアログへ渡す（PDF・CSV 共通）。
 * `http()` で取得するため、Cookie による認証と 401・403・404 などのエラー応答を同じように扱う。
 * 別タブのリンクは Referer が送られず認証されないため使わない。
 */
export async function downloadFile(
  path: string,
  fileName: string,
): Promise<void> {
  const blob = await http<Blob>(path, { responseType: "blob" });
  const url = URL.createObjectURL(blob);

  const link = document.createElement("a");
  link.href = url;
  link.download = fileName;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}
