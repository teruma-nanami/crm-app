import Link from "next/link";
import { Logo } from "@/components/elements/Logo";
import { HeaderBadges } from "@/components/templates/HeaderBadges";
import { MobileNav } from "@/components/templates/MobileNav";
import { UserMenu } from "@/components/templates/UserMenu";

export function Header() {
  return (
    <header className="sticky top-0 z-10 h-16 border-b border-zinc-200 bg-white/80 backdrop-blur">
      <div className="flex h-full items-center justify-between px-4 sm:px-6">
        <div className="flex items-center gap-2">
          <MobileNav />
          <Link href="/dashboard" className="md:hidden">
            <Logo />
          </Link>
        </div>
        <div className="flex items-center gap-1 sm:gap-2">
          <HeaderBadges />
          <UserMenu />
        </div>
      </div>
    </header>
  );
}
