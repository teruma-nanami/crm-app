/** 一覧の読み込み中の表示（表の形に合わせた灰色の枠） */
export function ListSkeleton() {
  return (
    <div aria-hidden="true" className="space-y-4">
      <div className="h-10 w-full animate-pulse rounded-lg bg-zinc-100 sm:max-w-md" />
      <div className="rounded-2xl border border-zinc-200 bg-white p-4 shadow-sm">
        <div className="space-y-3">
          {Array.from({ length: 5 }, (_, index) => (
            <div
              key={index}
              className="h-10 animate-pulse rounded-lg bg-zinc-100"
            />
          ))}
        </div>
      </div>
    </div>
  );
}
