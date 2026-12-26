import { defineConfig } from "@playwright/test";
import { randomBytes } from "node:crypto";

process.env.BROWSER_ADMIN_PASSWORD ??= randomBytes(24).toString("hex");

const baseURL = "http://127.0.0.1:18763";
export default defineConfig({
  testDir: "tests",
  testMatch: "**/*.spec.ts",
  workers: 1,
  use: {
    baseURL,
    launchOptions: { executablePath: process.env.CHROMIUM_PATH },
  },
  projects: [
    { name: "desktop", use: { viewport: { width: 1280, height: 800 } } },
    {
      name: "phone",
      use: { viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true },
    },
  ],
  webServer: {
    command: "node --experimental-strip-types tests/serve.ts",
    url: baseURL,
    reuseExistingServer: false,
    stderr: "ignore",
    timeout: 90000,
  },
});
