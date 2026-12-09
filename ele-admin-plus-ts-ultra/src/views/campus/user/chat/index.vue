<template>
  <FeatureGate feature-key="web_ai_chat" allow-missing>
    <ele-page>
      <ele-card>
        <div class="chat-toolbar">
          <el-select
            v-model="model"
            filterable
            placeholder="请选择模型"
            style="width: 260px"
            :loading="modelsLoading"
          >
            <el-option v-for="m in models" :key="m" :label="m" :value="m" />
          </el-select>
          <span class="chat-tip">AI 生成可能有误，注意核实</span>
        </div>

        <div ref="messageBoxRef" class="chat-body">
          <el-empty
            v-if="!messages.length"
            description="有什么可以帮你？试着问问成绩、课表或电费。"
          />
          <div
            v-for="(msg, idx) in messages"
            :key="idx"
            class="chat-row"
            :class="msg.role === 'user' ? 'row-user' : 'row-assistant'"
          >
            <div
              class="chat-bubble"
              :class="msg.role === 'user' ? 'bubble-user' : 'bubble-assistant'"
            >
              <!-- 纯文本渲染（打字机增量文本），不使用 v-html -->
              <span class="chat-text">{{ msg.content || '…' }}</span>
            </div>
          </div>
        </div>

        <div class="chat-input-row">
          <el-input
            v-model="input"
            type="textarea"
            :rows="2"
            maxlength="2000"
            placeholder="输入你的问题，Enter 发送（Shift+Enter 换行由浏览器默认）"
            @keyup.enter.exact="handleSend"
          />
          <el-button
            type="primary"
            :loading="sending"
            :disabled="!input.trim()"
            @click="handleSend"
          >
            发送
          </el-button>
        </div>
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, nextTick, onMounted } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import {
    getAiModels,
    aiChatStream,
    type AiChatMessage
  } from '@/api/campus/user-center';

  const models = ref<string[]>([]);
  const model = ref('');
  const modelsLoading = ref(false);
  const sending = ref(false);
  const input = ref('');
  const messages = ref<AiChatMessage[]>([]);
  const messageBoxRef = ref<HTMLElement | null>(null);

  async function scrollToBottom() {
    await nextTick();
    const el = messageBoxRef.value;
    if (el) {
      el.scrollTop = el.scrollHeight;
    }
  }

  async function loadModels() {
    modelsLoading.value = true;
    try {
      const data: any = await getAiModels();
      models.value = Array.isArray(data?.models) ? data.models : [];
      model.value = data?.default || models.value[0] || '';
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      modelsLoading.value = false;
    }
  }

  async function handleSend() {
    const text = input.value.trim();
    if (!text || sending.value) {
      return;
    }
    messages.value.push({ role: 'user', content: text });
    input.value = '';

    const history = messages.value
      .filter((m) => m.role === 'user' || m.role === 'assistant')
      .map((m) => ({ role: m.role, content: m.content }));

    const assistant: AiChatMessage = { role: 'assistant', content: '' };
    messages.value.push(assistant);
    sending.value = true;
    scrollToBottom();

    try {
      await aiChatStream(history, model.value, (full) => {
        assistant.content = full;
        scrollToBottom();
      });
      if (!assistant.content) {
        assistant.content = '（模型未返回内容，请稍后重试）';
      }
    } catch (e: any) {
      assistant.content = `出错了：${e.message || '网络错误，请稍后重试'}`;
    } finally {
      sending.value = false;
    }
  }

  onMounted(loadModels);
</script>

<style lang="scss" scoped>
  .chat-toolbar {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
  }

  .chat-tip {
    color: var(--el-text-color-secondary);
    font-size: 12px;
  }

  .chat-body {
    height: 52vh;
    overflow-y: auto;
    padding: 12px;
    border: 1px solid var(--el-border-color-light);
    border-radius: 8px;
    background: var(--el-fill-color-lighter);
    margin-bottom: 12px;
  }

  .chat-row {
    display: flex;
    margin-bottom: 12px;
  }

  .row-user {
    justify-content: flex-end;
  }

  .row-assistant {
    justify-content: flex-start;
  }

  .chat-bubble {
    max-width: 75%;
    padding: 10px 14px;
    border-radius: 12px;
    border: 1px solid var(--el-border-color-light);
    background: var(--el-bg-color);
  }

  .bubble-user {
    background: var(--el-color-primary-light-9);
  }

  .chat-text {
    white-space: pre-wrap;
    word-break: break-word;
    line-height: 1.7;
  }

  .chat-input-row {
    display: flex;
    gap: 10px;
    align-items: flex-end;

    .el-button {
      flex-shrink: 0;
    }
  }
</style>
