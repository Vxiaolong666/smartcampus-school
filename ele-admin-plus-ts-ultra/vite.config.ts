import { resolve } from 'node:path';
import type { PluginOption, ProxyOptions } from 'vite';
import { defineConfig, loadEnv } from 'vite';
import vue from '@vitejs/plugin-vue';
import vueJsx from '@vitejs/plugin-vue-jsx';
import vueDevTools from 'vite-plugin-vue-devtools';
import Compression from 'vite-plugin-compression';
import Components from 'unplugin-vue-components/vite';
import type { ComponentResolver } from 'unplugin-vue-components/types';
import { ElementPlusResolver } from 'unplugin-vue-components/resolvers';
import { EleAdminResolver } from './components/utils/resolvers';
import { ComponentsResolver } from './src/components/resolvers';

export default defineConfig(({ command, mode }) => {
  const isBuild = command === 'build';
  const env = loadEnv(mode, process.cwd());
  // 别名配置
  const alias: Record<string, string> = {
    '@/': resolve('src') + '/',
    'vue-i18n': 'vue-i18n/dist/vue-i18n.cjs.js',
    'ele-admin-plus/es': resolve('components'),
    'ele-admin-plus': resolve('components')
  };
  // 插件配置
  const plugins: PluginOption[] = [vue(), vueJsx()];
  const componentsResolvers: (ComponentResolver | ComponentResolver[])[] = [
    ComponentsResolver()
  ];
  if (env.VITE_AS_NEEDED === 'true') {
    // 组件按需引入插件
    componentsResolvers.push(
      ElementPlusResolver({
        importStyle: 'sass'
      })
    );
    componentsResolvers.push(
      EleAdminResolver({
        importStyle: 'sass'
      })
    );
  } else {
    // 全局安装
    alias['./as-needed'] = './global-import';
  }
  plugins.push(
    Components({
      dts: false,
      globsExclude: ['src/components/*/components/**'],
      resolvers: componentsResolvers
    })
  );
  if (env.VITE_DEV_TOOLS === 'true') {
    // vue 调试插件
    plugins.push(vueDevTools());
  }
  if (isBuild) {
    // gzip 压缩插件
    plugins.push(
      Compression({
        disable: !isBuild,
        threshold: 10240,
        algorithm: 'gzip',
        ext: '.gz'
      })
    );
  }
  // 接口代理配置（开发环境对接现有 PHP 后端，见 php/ele/Api.php 说明）
  // 注意：站点文档根目录即 php 文件夹本身（如 /ele/Api.php、/Adminq/Ajax.php），
  // 故 /php 前缀需在转发时去掉，/uploads 为上传文件目录。
  const proxy: Record<string, string | ProxyOptions> = {
    // Ele 框架核心接口（/login、/auth/user、/captcha 等）重写到 /ele/Api.php?act=*
    '/api': {
      target: 'http://127.0.0.12/ele',
      changeOrigin: true,
      rewrite: (path) => {
        const [pathname, query = ''] = path.split('?');
        const act = pathname.replace(/^\/api\//, '');
        return `/Api.php?act=${act}${query ? `&${query}` : ''}`;
      }
    },
    // 既有 PHP 后端接口（Adminq/Ajax.php、user/ajax.php、api.php、验证码图片等）
    '/php': {
      target: 'http://127.0.0.12',
      changeOrigin: true,
      rewrite: (path) => path.replace(/^\/php(?=\/)/, '')
    },
    // 上传文件（接口返回 /uploads/... 相对路径）
    '/uploads': {
      target: 'http://127.0.0.12',
      changeOrigin: true
    },
    // 站点静态图片（OAuth 渠道品牌图标 /images/logo/*.svg 等）
    '/images': {
      target: 'http://127.0.0.12',
      changeOrigin: true
    }
  };
  return {
    resolve: { alias },
    plugins,
    css: {
      preprocessorOptions: {
        scss: {
          additionalData: `@use "@/styles/variables.scss" as *;`
        }
      }
    },
    optimizeDeps: {
      include: [
        'echarts/core',
        'echarts/charts',
        'echarts/renderers',
        'echarts/components',
        'vue-echarts',
        'echarts-wordcloud',
        'sortablejs',
        'vuedraggable'
      ]
    },
    build: {
      target: 'chrome63',
      reportCompressedSize: false,
      chunkSizeWarningLimit: 4000,
      assetsInlineLimit: 0,
      sourcemap: false
    },
    server: { proxy }
  };
});
