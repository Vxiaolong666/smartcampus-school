<template>
  <ele-page>
    <page-layout
      :menus="[
        { key: 'editor', title: '编辑器' },
        { key: 'viewer', title: '解析器' },
        { key: 'math', title: '公式' },
        { key: 'mermaid', title: '图表' }
      ]"
      v-model:active="active"
      route-path="/extension/markdown"
      default-active="editor"
      style="min-height: 100%"
    >
      <transition name="slide-right" mode="out-in">
        <demo-editor v-if="active === 'editor'" />
        <demo-viewer v-else-if="active === 'viewer'" />
        <demo-viewer-math v-else-if="active === 'math'" />
        <demo-viewer-mermaid v-else-if="active === 'mermaid'" />
      </transition>
    </page-layout>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import PageLayout from '@/views/extension/components/page-layout.vue';
  import DemoEditor from './components/demo-editor.vue';
  import DemoViewer from './components/demo-viewer.vue';
  import DemoViewerMath from './components/demo-viewer-math.vue';
  import DemoViewerMermaid from './components/demo-viewer-mermaid.vue';

  defineOptions({ name: 'ExtensionMarkdown' });

  const active = ref<string>();
</script>
