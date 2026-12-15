import type {
  ProductInput,
  ProductResponse,
  StockOperationInput,
} from "@/features/products/types";
import { http } from "@/lib/fetch";

function productPath(id: string): string {
  return `/api/products/${encodeURIComponent(id)}`;
}

export function createProduct(input: ProductInput): Promise<ProductResponse> {
  return http<ProductResponse>("/api/products", {
    method: "POST",
    body: input,
  });
}

export function updateProduct(
  id: string,
  input: ProductInput,
): Promise<ProductResponse> {
  return http<ProductResponse>(productPath(id), {
    method: "PUT",
    body: input,
  });
}

export function archiveProduct(id: string): Promise<ProductResponse> {
  return http<ProductResponse>(`${productPath(id)}/archive`, {
    method: "POST",
  });
}

export function unarchiveProduct(id: string): Promise<ProductResponse> {
  return http<ProductResponse>(`${productPath(id)}/unarchive`, {
    method: "POST",
  });
}

export function deleteProduct(id: string): Promise<void> {
  return http<void>(productPath(id), { method: "DELETE" });
}

export function stockInProduct(
  id: string,
  input: StockOperationInput,
): Promise<ProductResponse> {
  return http<ProductResponse>(`${productPath(id)}/stock-in`, {
    method: "POST",
    body: input,
  });
}

export function stocktakeProduct(
  id: string,
  input: StockOperationInput,
): Promise<ProductResponse> {
  return http<ProductResponse>(`${productPath(id)}/stocktake`, {
    method: "POST",
    body: input,
  });
}
