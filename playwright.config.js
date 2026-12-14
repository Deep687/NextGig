import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: './tests/browser',
  workers: 1,
  use: {
    baseURL: 'http://127.0.0.1:4197',
    channel: process.platform === 'win32' ? 'msedge' : undefined,
  },
  webServer: {
    command: 'node tests/browser/server.js',
    stderr: 'ignore',
    url: 'http://127.0.0.1:4197/up',
    reuseExistingServer: false,
    timeout: 120000,
  },
});
