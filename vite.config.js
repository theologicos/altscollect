import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';

const hotFilePath = path.resolve(process.cwd(), 'public/hot');

function hotFilePlugin() {
    const cleanup = () => {
        if (fs.existsSync(hotFilePath)) {
            fs.rmSync(hotFilePath, { force: true });
        }
    };

    return {
        name: 'altscollect-hot-file',
        configureServer(server) {
            const writeHotFile = () => {
                const address = server.httpServer?.address();
                const port = typeof address === 'object' && address ? address.port : 5173;
                const host = server.config.server.host && server.config.server.host !== true
                    ? server.config.server.host
                    : '127.0.0.1';
                const protocol = server.config.server.https ? 'https' : 'http';
                fs.mkdirSync(path.dirname(hotFilePath), { recursive: true });
                fs.writeFileSync(hotFilePath, `${protocol}://${host}:${port}`);
            };

            server.httpServer?.once('listening', writeHotFile);
            server.httpServer?.once('close', cleanup);
            process.once('exit', cleanup);
            process.once('SIGINT', () => {
                cleanup();
                process.exit(0);
            });
            process.once('SIGTERM', () => {
                cleanup();
                process.exit(0);
            });
        },
    };
}

export default defineConfig({
    publicDir: false,
    plugins: [hotFilePlugin()],

    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        cors: true,
    },

    build: {
        outDir: 'public/build',
        manifest: true,
        emptyOutDir: true,

        rollupOptions: {
            input: [
                'resources/css/app.css',
                'resources/css/login.css',
                'resources/css/register.css',
                'resources/css/dashboard.css',
                'resources/css/cashier.css',
                'resources/css/team.css',
                'resources/css/users.css',
                'resources/js/mobile-nav.js',
                'resources/js/dashboard.js',
                'resources/js/cashier.js',
            ],
        },
    },
});
