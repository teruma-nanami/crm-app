import { expect, test } from "@playwright/test";

// 前提：`make fresh` 済み（test@example.com / password の管理者がいる）。
const EMAIL = "test@example.com";
const PASSWORD = "password";

test.describe("担当者・活動メモ", () => {
  test("企業の担当者タブから担当者を登録し、活動メモを追加する", async ({
    page,
  }) => {
    const suffix = Date.now();
    const companyName = `E2E株式会社${suffix}`;
    const contactName = `担当${suffix}`;

    await page.goto("/login");
    await page.getByLabel("メールアドレス").fill(EMAIL);
    await page.getByLabel("パスワード").fill(PASSWORD);
    await page.getByRole("button", { name: "ログイン" }).click();
    await expect(page).toHaveURL("/dashboard");

    await page.goto("/companies/new");
    await page.getByLabel("会社名").fill(companyName);
    await page.getByRole("button", { name: "企業を登録する" }).click();
    await expect(page).toHaveURL(/\/companies\/[0-9A-Za-z]{26}$/);

    // 担当者が0人の企業の「担当者」タブから追加し、担当者詳細へ移る
    await page.getByRole("link", { name: "担当者を追加" }).click();
    await page.getByLabel("氏名").fill(contactName);
    await page.getByRole("button", { name: "担当者を登録する" }).click();
    await expect(page).toHaveURL(/\/contacts\/[0-9A-Za-z]{26}$/);
    await expect(
      page.getByRole("heading", { name: contactName }),
    ).toBeVisible();

    // 活動メモを追加すると、タブの一番上に出る
    await page.getByRole("link", { name: companyName }).click();
    await page.getByRole("link", { name: /活動メモ/ }).click();
    const content = `訪問メモ${suffix}`;
    await page.getByLabel("種類").selectOption({ label: "訪問" });
    await page.getByLabel("内容").fill(content);
    await page.getByRole("button", { name: "活動メモを追加する" }).click();
    await expect(page.getByText(content)).toBeVisible();
  });
});
