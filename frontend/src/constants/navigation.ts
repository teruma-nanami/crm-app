import {
  Building2,
  FileText,
  Handshake,
  LayoutDashboard,
  MessageCircle,
  MessageSquare,
  Package,
  Receipt,
  ScrollText,
  Settings,
  ShoppingCart,
  SquareCheck,
  Users,
  UsersRound,
  type LucideIcon,
} from "lucide-react";

export type NavItem = {
  href: string;
  label: string;
  icon: LucideIcon;
};

export const NAV_ITEMS: NavItem[] = [
  { href: "/dashboard", label: "ダッシュボード", icon: LayoutDashboard },
  { href: "/companies", label: "企業", icon: Building2 },
  { href: "/deals", label: "商談", icon: Handshake },
  { href: "/quotes", label: "見積", icon: FileText },
  { href: "/orders", label: "受注", icon: ShoppingCart },
  { href: "/invoices", label: "請求", icon: Receipt },
  { href: "/products", label: "商品・在庫", icon: Package },
  { href: "/tasks", label: "タスク", icon: SquareCheck },
  { href: "/inquiries", label: "問い合わせ", icon: MessageSquare },
  { href: "/chat", label: "チャット", icon: MessageCircle },
];

/** 管理者にだけ出すメニュー */
export const ADMIN_NAV_ITEMS: NavItem[] = [
  { href: "/admin/users", label: "ユーザー", icon: Users },
  { href: "/admin/departments", label: "部署", icon: UsersRound },
  { href: "/admin/company-settings", label: "自社情報", icon: Settings },
  { href: "/admin/audit-logs", label: "操作履歴", icon: ScrollText },
];
