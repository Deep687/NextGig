import { spawnSync, spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import { mkdtempSync, writeFileSync, existsSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

if (existsSync('bootstrap/cache/config.php') || existsSync('public/hot')) {
  throw new Error('Browser tests require uncached configuration and a production build without a Vite dev server.');
}
const db = join(mkdtempSync(join(tmpdir(), 'nextgig-test-')), 'browser.sqlite');
writeFileSync(db, '', { flag: 'wx' });
const options = {
  stdio: 'inherit', shell: process.platform === 'win32',
  env: {
    ...process.env, APP_ENV: 'testing', APP_URL: 'http://127.0.0.1:4197',
    APP_KEY: 'base64:' + randomBytes(32).toString('base64'), APP_DEBUG: 'false',
    DB_CONNECTION: 'sqlite', DB_DATABASE: db, DB_URL: '', DATABASE_URL: '',
    MAIL_MAILER: 'array', BROADCAST_CONNECTION: 'null', SESSION_DRIVER: 'database',
    SESSION_DOMAIN: '127.0.0.1', SESSION_SECURE_COOKIE: 'false', QUEUE_CONNECTION: 'sync',
    CACHE_STORE: 'array', LOG_CHANNEL: 'stderr', BCRYPT_ROUNDS: '4',
  },
};
for (const args of [['migrate', '--force'], ['db:seed', '--class=DemoSeeder', '--force'], ['db:seed','--class=SampleJobSeeder','--force']]) {
  if (spawnSync('php', ['artisan', ...args], options).status !== 0) process.exit(1);
}
spawn('php', ['-S', '127.0.0.1:4197', '-t', 'public'], options).on('exit', code => process.exit(code || 0));
