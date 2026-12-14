import { expect, test } from "@playwright/test";

test("未ログインでトップページを開くとログイン画面へ移る", async ({ page }) => {
  await page.goto("/");
  await expect(page).toHaveURL(/\/login/);
  await expect(page.getByRole("heading", { name: "ログイン" })).toBeVisible();
});
