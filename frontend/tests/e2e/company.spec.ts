import { expect, test } from "@playwright/test";

// 前提：`make fresh` 済み（test@example.com / password の管理者がいる）。
const EMAIL = "test@example.com";
const PASSWORD = "password";

test.describe("企業", () => {
  // TC-001a
  test("ログインして企業を保存すると詳細が開く", async ({ page }) => {
    const name = `E2E株式会社${Date.now()}`;

    await page.goto("/login");
    await page.getByLabel("メールアドレス").fill(EMAIL);
    await page.getByLabel("パスワード").fill(PASSWORD);
    await page.getByRole("button", { name: "ログイン" }).click();
    await expect(page).toHaveURL("/dashboard");

    await page.goto("/companies/new");
    await page.getByLabel("会社名").fill(name);
    await page.getByRole("button", { name: "企業を登録する" }).click();

    await expect(page).toHaveURL(/\/companies\/[0-9A-Za-z]{26}$/);
    await expect(page.getByRole("heading", { name })).toBeVisible();
  });
});
