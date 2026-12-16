import { execFileSync, spawn } from "node:child_process";
import { randomBytes } from "node:crypto";
import { mkdtempSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath } from "node:url";

const cwd = fileURLToPath(new URL("../../", import.meta.url));
const directory = mkdtempSync(join(tmpdir(), "consultease-browser-"));
const database = join(directory, "browser.sqlite");
writeFileSync(database, "", { flag: "wx" });
const env = {
  ...process.env,
  APP_KEY: "base64:" + randomBytes(32).toString("base64"),
  APP_URL: "http://127.0.0.1:18763",
  APP_ENV: "browser",
  APP_DEBUG: "false",
  APP_CONFIG_CACHE: join(directory, "config.php"),
  APP_ROUTES_CACHE: join(directory, "routes.php"),
  DATABASE_URL: "",
  DB_CONNECTION: "sqlite",
  DB_DATABASE: database,
  SESSION_DRIVER: "file",
  SESSION_SECURE_COOKIE: "false",
  SESSION_DOMAIN: "null",
  CACHE_DRIVER: "array",
  MAIL_MAILER: "array",
  LOG_CHANNEL: "stderr",
};
execFileSync("php", ["artisan", "migrate", "--no-interaction"], { cwd, env });
const server = spawn("php", ["-S", "127.0.0.1:18763", "-t", "public", "server.php"], {
  cwd,
  env,
  stdio: "inherit",
});
server.on("exit", (code) => process.exit(code ?? 1));
process.on("SIGTERM", () => server.kill());
