const FORMATTER = new Intl.DateTimeFormat("ja-JP", {
  timeZone: "Asia/Tokyo",
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
  hour: "2-digit",
  minute: "2-digit",
  second: "2-digit",
  hourCycle: "h23",
});

/** ISO 8601 の日時を、日本時間の `YYYY/MM/DD HH:mm:ss` にする */
export function formatDateTime(iso: string): string {
  return FORMATTER.format(new Date(iso));
}
