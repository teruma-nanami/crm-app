import { expect, test, type Page } from "@playwright/test";

// 前提：`make fresh` 済み（test@example.com / password の管理者がいる）。
const EMAIL = "test@example.com";
const PASSWORD = "password";

async function login(page: Page) {
  await page.goto("/login");
  await page.getByLabel("メールアドレス").fill(EMAIL);
  await page.getByLabel("パスワード").fill(PASSWORD);
  await page.getByRole("button", { name: "ログイン" }).click();
  await expect(page).toHaveURL("/dashboard");
}

test.describe("商品・在庫", () => {
  // TC-064・TC-067・TC-069・TC-073・TC-074
  test("商品を登録して入庫と棚卸しを行い、在庫不足の表示を確かめる", async ({
    page,
  }) => {
    const suffix = Date.now();
    const code = `E2E-${suffix}`;
    const name = `E2E商品${suffix}`;

    await login(page);
    await page.goto("/products/new");
    await page.getByLabel(/^商品コード/).fill(code);
    await page.getByLabel(/^商品名/).fill(name);
    await page.getByLabel(/^単価/).fill("1200");
    await page.getByLabel(/^発注点/).fill("10");
    await page.getByRole("button", { name: "商品を登録する" }).click();
    await expect(page).toHaveURL(/\/products\/[0-9A-Za-z]{26}$/);
    await expect(page.getByRole("heading", { name })).toBeVisible();

    // 入庫は数量が空だと保存できず、5入庫すると在庫5・履歴に1行
    await page.getByRole("button", { name: "入庫" }).click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "入庫する" })
      .click();
    await expect(page.getByText("数量を入力してください")).toBeVisible();
    await page.getByLabel(/^入庫数/).fill("5");
    await page.getByLabel("理由").fill("初回の納品");
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "入庫する" })
      .click();
    const history = page.getByRole("table", { name: "在庫の増減履歴" });
    await expect(history.getByRole("row")).toHaveCount(2);
    await expect(history.getByText("初回の納品")).toBeVisible();
    await expect(page.getByText("在庫不足").first()).toBeVisible();

    // 一覧では行に「在庫不足」のバッジが付き、在庫不足だけで絞り込める
    await page.goto(`/products?q=${encodeURIComponent(code)}`);
    const row = page.getByRole("row").filter({ hasText: code });
    await expect(row.getByText("在庫不足")).toBeVisible();
    await page.getByLabel("在庫").selectOption({ label: "在庫不足だけ" });
    await expect(page).toHaveURL(/low_stock=1/);
    await expect(page.getByRole("row").filter({ hasText: code })).toBeVisible();

    // 棚卸しで発注点以上にすると在庫不足が消える
    await page.getByRole("link", { name: code }).click();
    await page.getByRole("button", { name: "棚卸し" }).click();
    await page.getByLabel(/^棚卸し後の在庫数/).fill("12");
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "棚卸しする" })
      .click();
    await expect(history.getByRole("row")).toHaveCount(3);
    await expect(
      page.getByRole("heading", { name }).locator("..").getByText("在庫不足"),
    ).toHaveCount(0);
  });
});
