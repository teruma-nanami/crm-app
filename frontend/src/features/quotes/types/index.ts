/** `GET /api/quotes`・企業の見積タブ・商談詳細の見積の1行 */
export type QuoteRow = {
  id: string;
  number: string;
  version: number;
  /** `QUOTE_STATUS` の値 */
  status: number;
  subject: string;
  company: { id: string; name: string };
  deal: { id: string; name: string };
  owner: { id: string; name: string };
  issue_date: string;
  valid_until: string;
  is_expired: boolean;
  total: number;
  updated_at: string;
};

export type QuoteItem = {
  id: number;
  product_id: string | null;
  name: string;
  product_code: string | null;
  quantity: number;
  unit_price: number;
  amount: number;
};

/** `GET /api/quotes/{id}`・作成・更新・提出・改版の `data` */
export type QuoteDetail = {
  id: string;
  number: string;
  base_number: string;
  version: number;
  status: number;
  subject: string;
  issue_date: string;
  valid_until: string;
  is_expired: boolean;
  notes: string | null;
  subtotal: number;
  tax_rate: number;
  tax_amount: number;
  total: number;
  customer: {
    name: string;
    postal_code: string | null;
    address: string | null;
  };
  issuer: {
    name: string;
    postal_code: string | null;
    address: string | null;
    phone: string | null;
    invoice_registration_number: string | null;
    bank_account: string | null;
  };
  deal: { id: string; name: string; stage: number };
  company: { id: string; name: string };
  owner: { id: string; name: string };
  items: QuoteItem[];
  /** この見積から作った受注（なければ null） */
  order: { id: string; number: string } | null;
  /** 同じ番号の版の一覧（版の昇順） */
  versions: { id: string; number: string; version: number; status: number }[];
  lock_version: number;
  updated_at: string;
  can: {
    update: boolean;
    delete: boolean;
    submit: boolean;
    revise: boolean;
    order: boolean;
    pdf: boolean;
  };
};

export type QuoteResponse = {
  data: QuoteDetail;
};

/** 作成・更新で送る明細の1行（自由入力の行は `product_id` が null で `name` が必要） */
export type QuoteItemInput = {
  id?: number;
  product_id: string | null;
  name: string | null;
  quantity: number;
  unit_price: number;
};

/** 作成・更新で送る値（金額はサーバーが計算する） */
export type QuoteInput = {
  subject: string;
  issue_date: string;
  valid_until: string | null;
  notes: string | null;
  items: QuoteItemInput[];
  /** 作成のときだけ送る */
  deal_id?: string;
  /** 更新のときだけ送る */
  lock_version?: number;
};
