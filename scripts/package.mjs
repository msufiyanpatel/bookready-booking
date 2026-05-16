/**
 * Build bookready-v1.0.0.zip for WordPress plugin upload.
 *
 * Excludes: node_modules/, src/, src-public/, .git/, vendor/, *.sh, composer.lock
 * Includes: compiled assets under assets/
 */
import { cpSync, existsSync, mkdirSync, readdirSync, rmSync, statSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execSync } from 'node:child_process';
import { platform } from 'node:os';

const __dirname = dirname(fileURLToPath(import.meta.url));
const ROOT = join(__dirname, '..');
const VERSION = '1.0.0';
const PLUGIN_SLUG = 'bookready';
const ZIP_NAME = `${PLUGIN_SLUG}-v${VERSION}.zip`;
const STAGE_ROOT = join(ROOT, '.package-staging');
const STAGE_DIR = join(STAGE_ROOT, PLUGIN_SLUG);

const EXCLUDE_DIRS = new Set([
	'node_modules',
	'src',
	'src-public',
	'.git',
	'vendor',
	'.package-staging',
	'.cursor',
]);

const EXCLUDE_FILES = new Set(['composer.lock', ZIP_NAME]);

function shouldExclude(name) {
	if (EXCLUDE_DIRS.has(name)) {
		return true;
	}
	if (EXCLUDE_FILES.has(name)) {
		return true;
	}
	if (name.endsWith('.sh')) {
		return true;
	}
	if (/^bookready-v[\d.]+\.zip$/i.test(name)) {
		return true;
	}
	return false;
}

function copyDir(src, dest) {
	mkdirSync(dest, { recursive: true });

	for (const entry of readdirSync(src, { withFileTypes: true })) {
		if (shouldExclude(entry.name)) {
			continue;
		}

		const srcPath = join(src, entry.name);
		const destPath = join(dest, entry.name);

		if (entry.isDirectory()) {
			copyDir(srcPath, destPath);
		} else if (entry.isFile()) {
			cpSync(srcPath, destPath);
		}
	}
}

function createZip() {
	const zipPath = join(ROOT, ZIP_NAME);

	if (existsSync(zipPath)) {
		rmSync(zipPath, { force: true });
	}

	if (platform() === 'win32') {
		const ps = `Compress-Archive -LiteralPath '${STAGE_DIR}' -DestinationPath '${zipPath}' -Force`;
		execSync(`powershell -NoProfile -Command "${ps}"`, { stdio: 'inherit', cwd: ROOT });
		return;
	}

	execSync(`cd "${STAGE_ROOT}" && zip -r "${zipPath}" "${PLUGIN_SLUG}"`, {
		stdio: 'inherit',
		shell: true,
	});
}

function verifyAssets() {
	const required = [
		join(STAGE_DIR, 'assets/admin/js/bookready-admin.js'),
		join(STAGE_DIR, 'bookready.php'),
		join(STAGE_DIR, 'composer.json'),
	];

	const missing = required.filter((path) => !existsSync(path));

	if (missing.length) {
		console.error('Missing required files in package:');
		missing.forEach((path) => console.error(' -', relative(ROOT, path)));
		console.error('\nRun: npm run build && composer install --no-dev');
		process.exit(1);
	}

	const publicJs = join(STAGE_DIR, 'assets/public/js');
	if (!existsSync(publicJs) || readdirSync(publicJs).filter((f) => f.endsWith('.js')).length === 0) {
		console.error('No compiled public JS in assets/public/js. Run: npm run build:public');
		process.exit(1);
	}
}

console.log(`Packaging ${PLUGIN_SLUG} v${VERSION}...`);

if (existsSync(STAGE_ROOT)) {
	rmSync(STAGE_ROOT, { recursive: true, force: true });
}

copyDir(ROOT, STAGE_DIR);
verifyAssets();
createZip();

rmSync(STAGE_ROOT, { recursive: true, force: true });

const zipPath = join(ROOT, ZIP_NAME);
const sizeKb = Math.round(statSync(zipPath).size / 1024);
console.log(`Created ${ZIP_NAME} (${sizeKb} KB)`);
