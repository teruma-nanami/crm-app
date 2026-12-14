import { expect, test, type Locator, type Page } from "@playwright/test";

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

/** 「提案」と「交渉」の列が両方見えるスクロール位置 */
const BOARD_SCROLL_LEFT = 400;

/** HTML5 のドラッグ＆ドロップを、複数回のマウス移動で再現する */
async function dragCard(page: Page, card: Locator, target: Locator) {
  // ボードは内側で横にスクロールする。ドロップ先の列を表示してから位置を測る
  await target.evaluate((element, scrollLeft) => {
    const board = element.closest(".overflow-x-auto");
    if (board !== null) {
      board.scrollLeft = scrollLeft;
    }
  }, BOARD_SCROLL_LEFT);
  const from = await card.boundingBox();
  const to = await target.boundingBox();
  if (from === null || to === null) {
    throw new Error("ドラッグ元またはドロップ先が見つかりません");
  }
  await page.mouse.move(from.x + 20, from.y + from.height - 10);
  await page.mouse.down();
  await page.mouse.move(from.x + 40, from.y + from.height - 10, { steps: 5 });
  await page.mouse.move(to.x + 50, to.y + 100, { steps: 10 });
  await page.mouse.move(to.x + 55, to.y + 105, { steps: 2 });
  await page.waitForTimeout(100);
  await page.mouse.up();
}

test.describe("商談", () => {
  // TC-049・TC-053・TC-057・TC-058
  test("商談を登録してボードで動かし、失注にする", async ({ page }) => {
    const suffix = Date.now();
    const companyName = `E2E商談社${suffix}`;
    const dealName = `E2E商談${suffix}`;

    await login(page);
    await page.goto("/companies/new");
    await page.getByLabel("会社名").fill(companyName);
    await page.getByRole("button", { name: "企業を登録する" }).click();
    await expect(page).toHaveURL(/\/companies\/[0-9A-Za-z]{26}$/);

    // 企業詳細の「商談」タブから、企業を引き継いで登録する
    await page
      .getByRole("navigation", { name: "関連データのタブ" })
      .getByRole("link", { name: /商談/ })
      .click();
    await page.getByRole("link", { name: "商談を登録" }).click();
    await expect(page.getByLabel(/^企業/)).toHaveValue(companyName);
    await page.getByLabel(/^商談名/).fill(dealName);
    await page.getByLabel(/^ステージ/).selectOption({ label: "提案" });
    await page.getByRole("button", { name: "商談を登録する" }).click();
    await expect(page).toHaveURL(/\/deals\/[0-9A-Za-z]{26}$/);
    await expect(page.getByRole("heading", { name: dealName })).toBeVisible();

    // ボードで「提案」から「交渉」へドラッグすると、再読み込みしても交渉
    await page.goto(`/deals?view=board&q=${encodeURIComponent(dealName)}`);
    const card = page.getByRole("listitem").filter({ hasText: dealName });
    const target = page.getByRole("region", { name: "交渉の列" });
    const saved = page.waitForResponse(
      (response) =>
        response.url().includes("/stage") && response.status() === 200,
    );
    await dragCard(page, card, target);
    await saved;
    await expect(
      page.getByRole("region", { name: "交渉の列" }).getByText(dealName),
    ).toBeVisible();
    await page.reload();
    await expect(
      page.getByRole("region", { name: "交渉の列" }).getByText(dealName),
    ).toBeVisible();

    // 失注は理由を選ばないと保存できない
    await page.getByRole("link", { name: dealName }).click();
    await page.getByRole("button", { name: "失注にする" }).click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "失注にする" })
      .click();
    await expect(page.getByText("失注の理由を選んでください")).toBeVisible();
    await page.getByLabel(/^失注の理由/).selectOption({ label: "競合" });
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "失注にする" })
      .click();
    await expect(page.getByText("この商談は失注です")).toBeVisible();

    await page.goto(`/deals?view=board&q=${encodeURIComponent(dealName)}`);
    await expect(
      page.getByRole("region", { name: "失注の列" }).getByText(dealName),
    ).toBeVisible();
  });
});
