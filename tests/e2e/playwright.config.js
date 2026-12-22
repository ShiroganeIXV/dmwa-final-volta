const { defineConfig, devices } = require('@playwright/test');

module.exports = defineConfig({
  testDir: './specs',
  timeout: 40000,
  workers: 4,
  retries: 0,
  reporter: [['list'], ['json', { outputFile: 'test-results/ket-qua.json' }]],
  use: {
    baseURL: process.env.BASE_URL || 'http://localhost:8090',
    locale: 'vi-VN',
    viewport: { width: 1366, height: 860 },
    acceptDownloads: true,
  },
  projects: [
    { name: 'dang-nhap', testMatch: /chuan-bi\.setup\.js/ },
    { name: 'chrome', testMatch: /.*\.spec\.js/, dependencies: ['dang-nhap'], use: { ...devices['Desktop Chrome'], viewport: { width: 1366, height: 860 } } },
  ],
});
