<template>
  <ele-card bordered header="语音输入">
    <chat-input
      v-model="content"
      placeholder="请输入内容"
      :upload-btn-props="false"
      @input="handleInput"
    >
      <template #inputRightTools>
        <InputTool
          v-if="speechIsListening"
          :icon="VoiceAnimOutlined"
          :iconProps="{ size: 23 }"
          :selected="true"
          label="停止语音输入"
          @click="handleSpeech"
        />
        <InputTool
          v-else
          :icon="AudioOutlined"
          label="语音输入"
          @click="handleSpeech"
        />
      </template>
    </chat-input>
    <div style="margin: 16px 0 0 0">
      使用浏览器内置 API ，建议使用 Edge 浏览器
    </div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, watch } from 'vue';
  import { useSpeechRecognition } from '@vueuse/core';
  import { EleMessage } from 'ele-admin-plus';
  import {
    ChatInput,
    InputTool
  } from 'ele-admin-plus/es/ele-chat/components/index';
  import { AudioOutlined, VoiceAnimOutlined } from '@/components/icons';

  /** 内容 */
  const content = ref('');

  /** 语音识别操作 */
  const {
    isSupported: speechIsSupported,
    isListening: speechIsListening,
    isFinal: speechIsFinal,
    result: speechResult,
    error: speechError,
    start: startSpeech,
    stop: stopSpeech
  } = useSpeechRecognition({
    lang: 'zh-CN',
    continuous: true,
    interimResults: true
  });

  /** 语音识别前输入框内容 */
  let lastContent: string | null = null;

  /** 开始语音识别 */
  const handleSpeech = () => {
    if (!speechIsSupported.value) {
      return;
    }
    if (speechIsListening.value) {
      lastContent = null;
      stopSpeech();
      return;
    }
    lastContent = content.value ?? '';
    startSpeech();
  };

  /** 输入框输入事件 */
  const handleInput = () => {
    lastContent = null;
    stopSpeech();
  };

  /** 同步语音识别结果 */
  watch(speechResult, (text) => {
    if (lastContent != null) {
      content.value = `${lastContent}${text}`;
      if (speechIsFinal.value) {
        lastContent = content.value;
      }
    }
  });

  /** 语音识别失败 */
  watch(speechError, (e) => {
    const errorMsg = e?.message;
    if (errorMsg && errorMsg.includes('not-allowed')) {
      EleMessage.error({ message: '未开启麦克风权限', plain: true });
    }
  });
</script>
