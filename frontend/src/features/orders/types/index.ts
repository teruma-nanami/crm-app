/** `GET /api/orders`・企業の受注タブの1行 */
export type OrderRow = {
  id: string;
  number: string;
  /** `ORDER_STATUS` の値 */
  status: number;
  company: { id: string; name: string };
  deal: { id: string; name: string };
  owner: { id: string; name: string };
  ordered_on: string;
  total: number;
};

export type OrderItem = {
  id: number;
  product_id: string | null;
  name: string;
  product_code: string | null;
  quantity: number;
  unit_price: number;
  amount: number;
};

/** `GET /api/orders/{id}`・受注にする・キャンセルの `data` */
export type OrderDetail = {
  id: string;
  number: string;
  status: number;
  ordered_on: string;
  cancelled_at: string | null;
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
  quote: { id: string; number: string };
  deal: { id: string; name: string };
  company: { id: string; name: string };
  owner: { id: string; name: string };
  items: OrderItem[];
  created_at: string;
  can: {
    cancel: boolean;
    createInvoice: boolean;
  };
};

export type OrderResponse = {
  data: OrderDetail;
};
