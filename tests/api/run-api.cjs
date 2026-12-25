const { randomBytes, randomUUID } = require('node:crypto');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { spawn: nativeSpawn, spawnSync } = require('node:child_process');
const { spawn: crossSpawn } = require('cross-spawn');

const projectRoot = path.resolve(__dirname, '../..');
const applicationDirectory = fs.mkdtempSync(
    path.join(os.tmpdir(), 'hydro2-api-test-'),
);
const reportDirectory = path.join(__dirname, 'test-results');
const reportPath = path.join(reportDirectory, 'api-integration-report.json');
const collectionFiles = [
    'identity.postman_collection.json',
    'admin.postman_collection.json',
    'tidal.postman_collection.json',
].map(name => path.join(__dirname, 'collections', name));
const summaries = [];
let server;
let serverError;
let serverOutput = '';
let collectionFailures = false;

function reservePort() {
    return new Promise((resolve, reject) => {
        const listener = net.createServer();
        listener.once('error', reject);
        listener.listen(0, '127.0.0.1', () => {
            const { port } = listener.address();
            listener.close(error => error ? reject(error) : resolve(port));
        });
    });
}

function delay(milliseconds) {
    return new Promise(resolve => setTimeout(resolve, milliseconds));
}

async function waitForServer(url) {
    for (let attempt = 0; attempt < 40; attempt++) {
        if (serverError) {
            throw new Error(`Unable to start the PHP test server: ${serverError.message}`);
        }
        if (server.exitCode !== null) {
            throw new Error(`PHP test server exited early.\n${serverOutput.slice(-4000)}`);
        }
        try {
            const response = await fetch(`${url}/login`, {
                signal: AbortSignal.timeout(1000),
            });
            if (response.status === 200) {
                return;
            }
        } catch {
            await delay(250);
        }
    }
    throw new Error(`PHP test server did not become ready.\n${serverOutput.slice(-4000)}`);
}

function stopServer() {
    if (!server || server.exitCode !== null) {
        return Promise.resolve();
    }
    return new Promise(resolve => {
        const timeout = setTimeout(() => {
            if (server.exitCode === null) {
                server.kill();
            }
            resolve();
        }, 5000);
        server.once('close', () => {
            clearTimeout(timeout);
            resolve();
        });
        server.kill();
    });
}

function writeEnvironment(filePath, values) {
    const environment = {
        name: 'Hydro2 API integration (temporary)',
        values: Object.entries(values).map(([key, value]) => ({
            key,
            value,
            type: key === 'adminPassword' ? 'secret' : 'default',
            enabled: true,
        })),
        _postman_variable_scope: 'environment',
    };
    fs.writeFileSync(filePath, JSON.stringify(environment, null, 2), {
        encoding: 'utf8',
        mode: 0o600,
    });
}

function resolvePhpExecutable() {
    if (process.env.PHP_BINARY) {
        return Promise.resolve(process.env.PHP_BINARY);
    }

    return new Promise((resolve, reject) => {
        const resolver = crossSpawn('php', ['-r', 'echo PHP_BINARY;'], {
            cwd: projectRoot,
            windowsHide: true,
            stdio: ['ignore', 'pipe', 'pipe'],
        });
        let stdout = '';
        let stderr = '';
        resolver.stdout.on('data', chunk => {
            stdout += chunk.toString();
        });
        resolver.stderr.on('data', chunk => {
            stderr += chunk.toString();
        });
        resolver.once('error', error => {
            reject(new Error(`Unable to start PHP. Set PHP_BINARY to a PHP executable: ${error.message}`));
        });
        resolver.once('close', code => {
            if (code !== 0 || !stdout.trim()) {
                reject(new Error(
                    `Unable to resolve PHP_BINARY from the PHP executable (exit ${code}).${stderr ? `\n${stderr}` : ''}`,
                ));
                return;
            }
            resolve(stdout.trim());
        });
    });
}

function createAdminUser(phpExecutable, email, password) {
    const result = spawnSync(
        phpExecutable,
        [
            path.join(__dirname, 'cli.php'),
            'CreateAdminUser',
            `email=${email}`,
            `password=${password}`,
        ],
        {
            cwd: projectRoot,
            env: {
                ...process.env,
                HYDRO2_API_TEST_APP_DIR: applicationDirectory,
            },
            encoding: 'utf8',
            windowsHide: true,
        },
    );
    if (result.error) {
        throw result.error;
    }
    if (result.status !== 0
        || !result.stdout.includes('Successfully created user "CLI Admin".')
    ) {
        throw new Error(`CreateAdminUser CLI route failed (exit ${result.status}).`);
    }

    const roleMatch = result.stdout.match(
        /Successfully created role "CLI Admin" with Id ([0-9]+)\./,
    );
    if (!roleMatch) {
        throw new Error('CreateAdminUser did not report the test admin role ID.');
    }
    return roleMatch[1];
}

function runCollection(collectionPath, environmentPath, port) {
    const newmanPath = path.join(__dirname, 'node_modules', 'newman', 'bin', 'newman.js');
    const rawReportPath = path.join(
        applicationDirectory,
        `${path.basename(collectionPath, '.postman_collection.json')}.json`,
    );
    if (!fs.existsSync(newmanPath)) {
        throw new Error('Newman is missing. Run npm ci --prefix tests/api first.');
    }

    const result = spawnSync(
        process.execPath,
        [
            '--require',
            path.join(__dirname, 'newman-faker-compat.cjs'),
            newmanPath,
            'run',
            collectionPath,
            '--environment',
            environmentPath,
            '--reporters',
            'cli,json',
            '--reporter-json-export',
            rawReportPath,
        ],
        {
            cwd: projectRoot,
            env: {
                ...process.env,
                HYDRO2_API_TEST_PORT: String(port),
            },
            stdio: 'inherit',
            windowsHide: true,
        },
    );
    if (result.error) {
        throw result.error;
    }

    if (!fs.existsSync(rawReportPath)) {
        throw new Error(`Newman did not produce a report for ${path.basename(collectionPath)}.`);
    }
    const rawReport = JSON.parse(fs.readFileSync(rawReportPath, 'utf8'));
    fs.rmSync(rawReportPath, { force: true });
    const failureCount = rawReport.run.failures.length;
    const status = result.status === 0 && failureCount === 0 ? 'passed' : 'failed';
    summaries.push({
        collection: path.basename(collectionPath),
        status,
        stats: rawReport.run.stats,
        failureCount,
    });
    collectionFailures = collectionFailures || status !== 'passed';
}

async function main() {
    fs.mkdirSync(reportDirectory, { recursive: true });
    const phpExecutable = await resolvePhpExecutable();
    const port = await reservePort();
    const baseUrl = `http://127.0.0.1:${port}`;
    const adminEmail = `hydro2-api-${randomUUID()}@example.invalid`;
    const adminPassword = randomBytes(32).toString('base64url');
    const adminRoleId = createAdminUser(phpExecutable, adminEmail, adminPassword);
    const environmentPath = path.join(applicationDirectory, 'environment.json');
    writeEnvironment(environmentPath, {
        baseUrl,
        adminEmail,
        adminPassword,
        cliAdminRoleId: adminRoleId,
    });

    server = nativeSpawn(
        phpExecutable,
        ['-S', `127.0.0.1:${port}`, '-t', 'web', path.join('tests', 'api', 'router.php')],
        {
            cwd: projectRoot,
            env: {
                ...process.env,
                HYDRO2_API_TEST_APP_DIR: applicationDirectory,
            },
            stdio: ['ignore', 'pipe', 'pipe'],
            windowsHide: true,
        },
    );
    server.once('error', error => {
        serverError = error;
    });
    server.stdout.on('data', chunk => {
        serverOutput = (serverOutput + chunk.toString()).slice(-8000);
    });
    server.stderr.on('data', chunk => {
        serverOutput = (serverOutput + chunk.toString()).slice(-8000);
    });

    await waitForServer(baseUrl);
    for (const collectionPath of collectionFiles) {
        runCollection(collectionPath, environmentPath, port);
    }
}

async function run() {
    let failure;
    try {
        await main();
    } catch (error) {
        failure = error;
    } finally {
        await stopServer();
        fs.rmSync(applicationDirectory, { recursive: true, force: true });
        fs.writeFileSync(
            reportPath,
            JSON.stringify({
                status: failure || collectionFailures ? 'failed' : 'passed',
                collections: summaries,
            }, null, 2),
            'utf8',
        );
    }

    if (failure) {
        console.error(failure.message);
        process.exitCode = 1;
    } else if (collectionFailures) {
        console.error(serverOutput);
        console.error(`One or more API collections failed. Summary: ${reportPath}`);
        process.exitCode = 1;
    } else {
        console.log(`API integration report: ${reportPath}`);
    }
}

run().catch(error => {
    console.error(error.message);
    process.exitCode = 1;
});
