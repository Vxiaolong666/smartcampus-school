<template>
  <ele-page
    :flex-table="active === 'ai'"
    :hide-footer="active === 'ai'"
    :multi-card="active !== 'ai'"
  >
    <page-layout
      :menus="[
        { key: 'ai', title: '完整示例' },
        { key: 'bubble', title: '聊天气泡' },
        { key: 'file', title: '附件卡片' },
        { key: 'input', title: '输入框组件' },
        { key: 'conversations', title: '对话管理' }
      ]"
      v-model:active="active"
      route-path="/extension/chat"
      default-active="ai"
      :style="
        active === 'ai' ? 'height: 100%; min-height: 360px' : 'min-height: 100%'
      "
    >
      <transition name="slide-right" mode="out-in">
        <ele-card
          v-if="active === 'ai'"
          :bordered="true"
          :flex-table="true"
          :body-style="{ padding: 0 }"
          style="height: 100%"
        >
          <ai-chat
            style="height: 100%"
            :ai-sdk-option="{
              systemMessages: [
                { role: 'system', content: 'You are a helpful assistant.' }
              ]
            }"
          />
        </ele-card>
        <demo-bubble v-else-if="active === 'bubble'" />
        <demo-file v-else-if="active === 'file'" />
        <page-grid
          v-else-if="active === 'input'"
          class="ele-chat-wrapper"
          style="display: block"
        >
          <demo-input />
          <demo-speech />
        </page-grid>
        <demo-conversations v-else-if="active === 'conversations'" />
      </transition>
    </page-layout>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import DemoBubble from './components/demo-bubble.vue';
  import DemoFile from './components/demo-file.vue';
  import DemoInput from './components/demo-input.vue';
  import DemoSpeech from './components/demo-speech.vue';
  import DemoConversations from './components/demo-conversations.vue';
  import PageLayout from '@/views/extension/components/page-layout.vue';
  import PageGrid from '@/views/extension/components/page-grid.vue';

  defineOptions({ name: 'ExtensionChat' });

  const active = ref<string>();
</script>
