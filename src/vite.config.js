import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = fileURLToPath(new URL('.', import.meta.url));
const pluginRoot = resolve(__dirname, '..');

export default {
	root: __dirname,
	build: {
		outDir: resolve(pluginRoot, 'assets/admin/js'),
		emptyOutDir: false,
		lib: {
			entry: resolve(__dirname, 'main.js'),
			name: 'BookReadyAdminApp',
			formats: ['iife'],
			fileName: () => 'bookready-admin.js',
		},
		rollupOptions: {
			output: {
				inlineDynamicImports: true,
				extend: true,
			},
		},
		sourcemap: true,
		minify: 'esbuild',
		target: 'es2018',
	},
	server: {
		port: 5173,
		strictPort: true,
	},
};
