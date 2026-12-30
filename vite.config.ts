import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '');
  const appDomain = env.APP_DOMAIN || 'localhost';
  const escapedAppDomain = appDomain.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  const appDomainPattern = `(?:[a-z0-9-]+\\.)*${escapedAppDomain}`;

  return {
    plugins: [
      laravel({
        input: ['resources/css/app.css', 'resources/js/app.tsx'],
        refresh: true,
        fonts: [
          bunny('Instrument Sans', {
            weights: [400, 500, 600],
          }),
        ],
      }),
      inertia({ ssr: false }),
      react({
        babel: {
          plugins: ['babel-plugin-react-compiler'],
        },
      }),
      tailwindcss(),
      wayfinder({
        formVariants: true,
      }),
    ],
    server: {
      host: '0.0.0.0',
      port: 5173,
      strictPort: true,
      allowedHosts: [
        appDomain,
        `.${appDomain}`,
        'localhost',
        '.localhost',
      ],
      cors: {
        origin: new RegExp(
          `^https?:\\/\\/(?:localhost|(?:[a-z0-9-]+\\.)*localhost|${appDomainPattern})(?::\\d+)?$`,
          'i',
        ),
        credentials: true,
      },
      hmr: {
        host: 'localhost',
        port: 5173,
      },
    },
  };
});
