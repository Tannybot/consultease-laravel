import { execFileSync, spawn } from "node:child_process";
import { randomBytes } from "node:crypto";
import { existsSync, mkdtempSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath } from "node:url";

const cwd = fileURLToPath(new URL("../../", import.meta.url));
const localPhp = join(cwd, "storage", "framework", "testing", "php82", "php.exe");
const php = process.platform === "win32" && existsSync(localPhp) ? localPhp : "php";
const directory = mkdtempSync(join(tmpdir(), "consultease-browser-"));
const database = join(directory, "browser.sqlite");
writeFileSync(database, "", { flag: "wx" });
const env = {
  ...process.env,
  CONSULTEASE_ADMIN_EMAIL: "admin@example.test",
  CONSULTEASE_ADMIN_PASSWORD: process.env.BROWSER_ADMIN_PASSWORD,
  APP_KEY: "base64:" + randomBytes(32).toString("base64"),
  APP_URL: "http://127.0.0.1:18763",
  APP_ENV: "browser",
  COLLEGE_SUPPORT_ENABLED: process.env.BROWSER_SUPPORT_MODE === "managed" ? "managed" : "true",
  COLLEGE_DEAN_EMAIL: "admin@example.test",
  GOOGLE_CLIENT_ID: "",
  GOOGLE_CLIENT_SECRET: "",
  EMAILJS_PRIVATE_KEY: "",
  BCRYPT_ROUNDS: "4",
  EMAILJS_USER_ID: "fixture",
  EMAILJS_SERVICE_ID: "fixture",
  EMAILJS_TEMPLATE_ID: "fixture",
  NOTIFICATIONS_BUNDLE: process.env.NOTIFICATIONS_BUNDLE ?? "true",
  SESSION_COOKIE: "consultease_browser_test",
  VIEW_COMPILED_PATH: directory,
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
execFileSync(php, ["artisan", "migrate", "--seed", "--no-interaction"], { cwd, env });
execFileSync(php, ["artisan", "consultease:check", "--no-interaction"], { cwd, env });
const phpFlags = process.env.BROWSER_OPCACHE
  ? ["-d", "zend_extension=opcache", "-d", "opcache.enable_cli=1"]
  : [];
const server = spawn(php, [...phpFlags, "-S", "127.0.0.1:18763", "-t", "public", "server.php"], {
  cwd,
  env,
  stdio: "inherit",
});
server.on("exit", (code) => process.exit(code ?? 1));
process.on("SIGTERM", () => server.kill());
