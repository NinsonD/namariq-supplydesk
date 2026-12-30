import js from '@eslint/js';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    { ignores: ['node_modules/**', 'public/build/**'] },
    { files: ['resources/js/**/*.{ts,tsx}'], extends: [js.configs.recommended, ...tseslint.configs.recommended] },
);
