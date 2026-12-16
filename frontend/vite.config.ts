import { defineConfig } from "vitest/config";

export default defineConfig({
  build: {
    outDir: "../public/build",
    emptyOutDir: false,
    rollupOptions: {
      input: "src/features/notifications/main.tsx",
      output: { entryFileNames: "notifications.js" },
    },
  },
  test: { include: ["tests/**/*.test.ts"] },
});
