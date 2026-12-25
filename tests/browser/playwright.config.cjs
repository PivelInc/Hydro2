const path = require('node:path');
const { defineConfig } = require('@playwright/test');

const applicationDirectory = process.env.HYDRO2_BROWSER_SMOKE_APP_DIR;
if (!applicationDirectory) {
    throw new Error('The browser smoke app directory was not configured.');
}

module.exports = defineConfig({
    testDir: __dirname,
    testMatch: '**/*.spec.cjs',
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    outputDir: path.join(__dirname, 'test-results'),
    use: {
        baseURL: 'http://127.0.0.1:4173',
        browserName: 'chromium',
        headless: true,
        trace: 'retain-on-failure',
    },
    webServer: {
        command: 'php -S 127.0.0.1:4173 -t web tests/browser/router.php',
        cwd: path.resolve(__dirname, '../..'),
        url: 'http://127.0.0.1:4173/',
        reuseExistingServer: false,
        timeout: 30_000,
        env: {
            ...process.env,
            HYDRO2_BROWSER_SMOKE_APP_DIR: applicationDirectory,
        },
    },
});
