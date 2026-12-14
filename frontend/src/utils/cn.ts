/** Tailwind のクラス名を、偽値を除いて連結する */
export function cn(
  ...classes: Array<string | false | null | undefined>
): string {
  return classes.filter(Boolean).join(" ");
}
