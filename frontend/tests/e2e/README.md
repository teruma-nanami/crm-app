# E2E テスト（Playwright）

- 配置: `frontend/tests/e2e/`（機能ごとに `*.spec.ts` を追加する）
- 実行: ホストの Node で `make e2e`（事前に `cd frontend && npm install && npx playwright install chromium`）
- 前提: `make up` で frontend（http://localhost:3000）と backend が起動していること
- レポート: `make report`
