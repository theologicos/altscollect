import { defineConfig } from 'vite';

export default defineConfig({
    build: {
        outDir: 'public/build',
        manifest: true,
        emptyOutDir: true,

        rollupOptions: {
            input: [
                'resources/css/app.css',
                'resources/css/login.css',
            ],
        },
    },
});
