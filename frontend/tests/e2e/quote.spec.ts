import { readFileSync } from "node:fs";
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

test.describe("見積", () => {
  // TC-077・TC-088・TC-091・TC-093・TC-097
  test("商談から見積を作り、提出・改版して PDF をダウンロードする", async ({
    page,
  }) => {
    const suffix = Date.now();
    const companyName = `E2E見積社${suffix}`;
    const dealName = `E2E見積商談${suffix}`;
    const productName = `E2E見積商品${suffix}`;

    await login(page);
    await page.goto("/products/new");
    await page.getByLabel(/^商品コード/).fill(`Q-${suffix}`);
    await page.getByLabel(/^商品名/).fill(productName);
    await page.getByLabel(/^単価/).fill("1200");
    await page.getByRole("button", { name: "商品を登録する" }).click();
    await expect(page).toHaveURL(/\/products\/[0-9A-Za-z]{26}$/);

    await page.goto("/companies/new");
    await page.getByLabel("会社名").fill(companyName);
    await page.getByRole("button", { name: "企業を登録する" }).click();
    await expect(page).toHaveURL(/\/companies\/[0-9A-Za-z]{26}$/);
    await page
      .getByRole("navigation", { name: "関連データのタブ" })
      .getByRole("link", { name: /商談/ })
      .click();
    await page.getByRole("link", { name: "商談を登録" }).click();
    await page.getByLabel(/^商談名/).fill(dealName);
    await page.getByLabel(/^ステージ/).selectOption({ label: "提案" });
    await page.getByRole("button", { name: "商談を登録する" }).click();
    await expect(page).toHaveURL(/\/deals\/[0-9A-Za-z]{26}$/);

    // 商品の行（数量3）と自由入力の行で下書きを作る
    await page.getByRole("link", { name: "見積を作成" }).click();
    await page.getByRole("button", { name: "商品の行を追加" }).click();
    await page.getByRole("button", { name: "自由入力の行を追加" }).click();
    // 最初から入っている商品の行を使い、追加した商品の行は削除する
    await page.getByRole("button", { name: "2行目を削除" }).click();
    await page.getByLabel("商品", { exact: false }).first().fill(productName);
    await page.getByRole("option", { name: productName }).click();
    await page.getByLabel(/^数量/).first().fill("3");
    await page.getByLabel(/^品名/).fill("作業費");
    await page.getByLabel(/^単価/).nth(1).fill("5000");
    await expect(page.getByText(/[¥￥]9,460/).first()).toBeVisible();
    await page.getByRole("button", { name: "下書きを保存する" }).click();
    await expect(page).toHaveURL(/\/quotes\/[0-9A-Za-z]{26}$/);
    await expect(page.getByText("下書き").first()).toBeVisible();
    await expect(page.getByText(/[¥￥]8,600/).first()).toBeVisible();
    await expect(page.getByText(/[¥￥]860/).first()).toBeVisible();
    await expect(page.getByText(/[¥￥]9,460/).first()).toBeVisible();

    // PDF は認証つきで取得され、ファイルとして保存される
    const download = page.waitForEvent("download");
    await page.getByRole("button", { name: "PDF をダウンロード" }).click();
    const file = await download;
    expect(file.suggestedFilename()).toMatch(/^Q-\d{4}-\d{4}\.pdf$/);
    const path = await file.path();
    expect(readFileSync(path).subarray(0, 4).toString()).toBe("%PDF");

    // 提出すると商談が「見積提出」になり、新しい版は -2 の下書き
    await page.getByRole("button", { name: "提出する" }).click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "提出する" })
      .click();
    await expect(page.getByText("提出済み").first()).toBeVisible();
    await page.getByRole("button", { name: "新しい版を作る" }).click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "新しい版を作る" })
      .click();
    await expect(page).toHaveURL(/\/quotes\/[0-9A-Za-z]{26}$/);
    await expect(
      page.getByRole("heading", { name: /^Q-\d{4}-\d{4}-2$/ }),
    ).toBeVisible();
    await page.getByRole("link", { name: dealName }).click();
    await expect(page.getByText("見積提出").first()).toBeVisible();
  });
});
