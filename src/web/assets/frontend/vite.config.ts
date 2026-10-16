import { defineConfig } from 'vite'
import type { ResolvedConfig, EnvironmentOptions, LibraryOptions } from 'vite'
import { resolve } from 'path'
import { existsSync, readdirSync, rmSync } from 'fs';

const iifeLib = (entry: string, name: string) => ({
	entry: resolve(import.meta.dirname, entry),
	name,
	formats: ['iife'],
	fileName: (format, entryName) => `${entryName}.js`,
} as LibraryOptions )

let validatorJs = [];
let validatorJsFiles = readdirSync(resolve(import.meta.dirname, 'src/js/validators'));
for (const file of validatorJsFiles) {
	if (file.endsWith('.ts')) {
		validatorJs.push(file.replace('.ts', ''));
	}
}

let environments: Record<string, EnvironmentOptions> = {};
for (const validator of validatorJs) {
	environments[validator] = {
		consumer: 'client',
		build: {
			lib: iifeLib(`src/js/validators/${validator}.ts`, `FormieValidatorsFrontEnd_${validator}`),
			outDir: 'dist/validators',
			emptyOutDir: false
		}
	};
}

export default defineConfig(({ command }) => {
	// Empty dist before build
	if(command === 'build') {
		emptyDir('dist');
	}
	return {
		build: {
			lib: iifeLib('src/js/validators.ts', 'FormieValidatorsFrontEnd'),
			outDir: 'dist',
			emptyOutDir: false
		},
		environments: environments,
		builder: {}
	}
});

function emptyDir(dir: string) {
	if (!existsSync(dir)) {
		return
	}
	for (const file of readdirSync(dir)) {
		if (file === '.git') {
			continue
		}
		rmSync(resolve(dir, file), { recursive: true, force: true })
	}
}
