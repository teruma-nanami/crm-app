import { expect, test, type Page } from "@playwright/test";

// 前提：`make fresh` 済み（test@example.com / password の管理者がいる）。
// この Issue では企業などがまだないため、保護されたページは /dashboard と /settings/password で確かめる。
const EMAIL = "test@example.com";
const PASSWORD = "password";

async function submitLogin(page: Page) {
  await page.getByLabel("メールアドレス").fill(EMAIL);
  await page.getByLabel("パスワード").fill(PASSWORD);
  await page.getByRole("button", { name: "ログイン" }).click();
}

test.describe("認証", () => {
  // TC-007
  test("未ログインで保護されたページを開くとログイン後に元のパスとクエリへ戻る", async ({
    page,
  }) => {
    await page.goto("/settings/password?status=2&page=2");

    await expect(page).toHaveURL(/\/login\?redirect=/);
    await submitLogin(page);

    await expect(page).toHaveURL("/settings/password?status=2&page=2");
    await expect(
      page.getByRole("heading", { name: "パスワード変更" }),
    ).toBeVisible();
  });

  // TC-007a：セッションが無効になった状態（管理者による無効化と同じく API が 401 を返す）で操作する
  test("セッションが無効になったあとの操作でログイン画面へ移り元の画面が redirect に入る", async ({
    page,
    context,
  }) => {
    await page.goto("/login");
    await submitLogin(page);
    await expect(page).toHaveURL("/dashboard");

    await page.goto("/settings/password");
    await context.addCookies([
      {
        name: "laravel_session",
        value: "invalid",
        domain: "localhost",
        path: "/",
      },
    ]);

    await page.getByLabel("現在のパスワード").fill(PASSWORD);
    await page.locator("#password").fill("new-password");
    await page.getByLabel("新しいパスワード（確認）").fill("new-password");
    await page.getByRole("button", { name: "パスワードを変更する" }).click();

    await expect(page).toHaveURL("/login?redirect=%2Fsettings%2Fpassword");
  });

  // TC-222
  test("ログイン後は redirect のアプリ内パスへ戻る", async ({ page }) => {
    await page.goto("/login?redirect=/settings/password");
    await submitLogin(page);

    await expect(page).toHaveURL("/settings/password");
  });

  for (const redirect of [
    "//evil.example",
    "/a/..//evil.example",
    "/./%2F/evil.example",
    "/%5Cevil.example",
    "/%09/evil.example",
    "https://evil.example",
  ]) {
    test(`redirect=${redirect} は /dashboard へ移る`, async ({ page }) => {
      await page.goto(`/login?redirect=${redirect}`);
      await submitLogin(page);

      await expect(page).toHaveURL("/dashboard");
    });
  }

  test("ログイン済みで /login を開くと /dashboard へ移る", async ({ page }) => {
    await page.goto("/login");
    await submitLogin(page);
    await expect(page).toHaveURL("/dashboard");

    await page.goto("/login");

    await expect(page).toHaveURL("/dashboard");
  });

  test("誤ったパスワードではフォームの上にエラーが出る", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel("メールアドレス").fill(EMAIL);
    await page.getByLabel("パスワード").fill("wrong-password");
    await page.getByRole("button", { name: "ログイン" }).click();

    await expect(page.locator("form").getByRole("alert")).toHaveText(
      "メールアドレスまたはパスワードが正しくありません",
    );
  });

  test("ログアウトするとログイン画面へ移る", async ({ page }) => {
    await page.goto("/login");
    await submitLogin(page);
    await expect(page).toHaveURL("/dashboard");

    await page.getByRole("button", { name: /テスト管理者/ }).click();
    await page.getByRole("menuitem", { name: "ログアウト" }).click();

    await expect(page).toHaveURL("/login");
  });
});
