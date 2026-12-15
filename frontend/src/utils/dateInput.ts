const TOKYO_TIME_ZONE = "Asia/Tokyo";
const MILLISECONDS_PER_DAY = 86_400_000;

/** 今日の日付を `YYYY-MM-DD` で返す（日本時間。サーバーとブラウザで同じ値になる） */
export function todayInTokyo(): string {
  return new Intl.DateTimeFormat("sv-SE", {
    timeZone: TOKYO_TIME_ZONE,
  }).format(new Date());
}

/** `YYYY-MM-DD` の日付に日数を足す。不正な日付は空文字を返す */
export function addDays(date: string, days: number): string {
  const base = new Date(`${date}T00:00:00Z`);
  if (Number.isNaN(base.getTime())) {
    return "";
  }

  return new Date(base.getTime() + days * MILLISECONDS_PER_DAY)
    .toISOString()
    .slice(0, 10);
}
