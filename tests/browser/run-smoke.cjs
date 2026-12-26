const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

const projectRoot = path.resolve(__dirname, '../..');
const applicationDirectory = fs.mkdtempSync(
    path.join(os.tmpdir(), 'hydro2-browser-smoke-'),
);
let result;

try {
    result = spawnSync(
        process.execPath,
        [
            path.join(__dirname, 'node_modules', 'playwright', 'cli.js'),
            'test',
            '--config',
            path.join(__dirname, 'playwright.config.cjs'),
        ],
        {
            cwd: projectRoot,
            env: {
                ...process.env,
                HYDRO2_BROWSER_SMOKE_APP_DIR: applicationDirectory,
            },
            stdio: 'inherit',
        },
    );
    if (result.error) {
        throw result.error;
    }
} finally {
    fs.rmSync(applicationDirectory, { recursive: true, force: true });
}

process.exitCode = result.status ?? 1;
