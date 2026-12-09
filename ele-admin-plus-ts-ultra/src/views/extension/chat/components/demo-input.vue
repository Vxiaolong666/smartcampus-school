<template>
  <ele-card bordered header="输入框组件">
    <option-item label="按钮状态" style="margin: 0 0 16px 0">
      <el-radio-group v-model="status">
        <el-radio :value="0" label="正常" />
        <el-radio :value="1" label="禁用" />
        <el-radio :value="2" label="加载中" />
      </el-radio-group>
    </option-item>
    <chat-input
      v-model="content"
      placeholder="按 Enter 发送，按 Shift + Enter 换行"
      :send-btn-props="{
        disabled: status === 1,
        loading: status === 2,
        label: status === 2 ? '停止生成' : status === 1 ? '请输入你的问题' : ''
      }"
      :upload-btn-props="false"
    />
  </ele-card>
  <ele-card bordered header="自定义底部按钮">
    <chat-input
      v-model="content2"
      placeholder="请输入内容"
      :files="files"
      @fileRemove="handleFileRemove"
      @fileUpload="handleFileUpload"
    >
      <template #inputLeftTools>
        <input-tool
          :button="true"
          :icon="ModelOutlined"
          :label="modelSelected ?? '模型选择'"
          :dropdown-items="modelItems"
          :dropdown-props="{
            iconProps: { size: 13 },
            modelValue: modelSelected,
            'onUpdate:modelValue': (value) => (modelSelected = value)
          }"
        >
          <el-icon :size="12" style="margin-left: 2px">
            <ArrowDown />
          </el-icon>
        </input-tool>
        <input-tool
          :button="true"
          :icon="DeepThinkOutlined"
          :selected="isDeepThink"
          label="深度思考"
          @click="isDeepThink = !isDeepThink"
        />
      </template>
    </chat-input>
  </ele-card>
  <ele-card bordered header="操作按钮组件">
    <div style="display: flex; flex-wrap: wrap; gap: 12px">
      <input-tool :icon="DeepThinkOutlined" type="primary" label="图标按钮" />
      <input-tool :icon="DeepThinkOutlined" label="图标按钮" />
      <input-tool :icon="DeepThinkOutlined" label="选中效果" :selected="true" />
      <input-tool :button="true" :icon="DeepThinkOutlined" label="按钮风格" />
      <input-tool
        :button="true"
        :icon="DeepThinkOutlined"
        label="选中效果"
        :selected="true"
      />
      <input-tool
        :button="true"
        :icon="DeepThinkOutlined"
        label="主色按钮"
        type="primary"
      />
    </div>
    <div style="margin: 22px 0 12px 0">非椭圆风格</div>
    <div style="display: flex; flex-wrap: wrap; gap: 12px">
      <input-tool
        :icon="DeepThinkOutlined"
        type="primary"
        label="图标按钮"
        :round="false"
      />
      <input-tool :icon="DeepThinkOutlined" label="图标按钮" :round="false" />
      <input-tool
        :icon="DeepThinkOutlined"
        label="选中效果"
        :selected="true"
        :round="false"
      />
      <input-tool
        :button="true"
        :icon="DeepThinkOutlined"
        label="按钮风格"
        :round="false"
      />
      <input-tool
        :button="true"
        :icon="DeepThinkOutlined"
        label="选中效果"
        :selected="true"
        :round="false"
      />
      <input-tool
        :button="true"
        :icon="DeepThinkOutlined"
        label="主色按钮"
        type="primary"
        :round="false"
      />
    </div>
    <div style="margin: 22px 0 12px 0">加载中状态</div>
    <div
      style="
        display: flex;
        flex-wrap: wrap;
        gap: 22px;
        --ele-chat-input-tool-padding: 0 12px 0 10px;
        --ele-chat-input-tool-label-margin: 0 0 0 8px;
        --ele-chat-input-tool-icon-size: 20px;
      "
    >
      <input-tool label="停止生成" :selected="true" :loading="true" />
      <input-tool
        :icon="VoiceAnimOutlined"
        :iconProps="{ size: 23 }"
        type="primary"
        label="停止语音输入"
      />
      <input-tool
        :button="true"
        label="加载中"
        :selected="true"
        :loading="true"
      />
      <input-tool
        :button="true"
        label="加载中"
        :selected="true"
        :loading="true"
        :round="false"
      />
      <input-tool
        :button="true"
        label="加载中"
        type="primary"
        :loading="true"
      />
    </div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import {
    ChatInput,
    InputTool
  } from 'ele-admin-plus/es/ele-chat/components/index';
  import type { FileItem } from 'ele-admin-plus/es/ele-chat/types';
  import {
    ArrowDown,
    ModelOutlined,
    DeepThinkOutlined,
    VoiceAnimOutlined
  } from '@/components/icons';
  import OptionItem from '@/views/extension/avatar/components/option-item.vue';

  /** 内容 */
  const content = ref('');

  /** 状态 */
  const status = ref(2);

  /** 内容2 */
  const content2 = ref('');

  /** 选中模型 */
  const modelSelected = ref();

  /** 深度思考 */
  const isDeepThink = ref(false);

  /** 已上传附件 */
  const files = ref<FileItem[]>([
    {
      key: '1',
      name: 'RZ8FQmZfHkcffMlTBCJllBFjEhEsObVo.jpg',
      description: 'jpg  37.3KB'
    },
    {
      key: '2',
      name: '21a93c2641b5486aae6d29b46a353073.pdf',
      description: 'pdf  820.3KB'
    },
    {
      key: '3',
      name: '20200708224450.docx',
      description: 'docx  2.5MB'
    }
  ]);

  /** 附件删除事件 */
  const handleFileRemove = (file: FileItem) => {
    const index = files.value.indexOf(file);
    files.value.splice(index, 1);
  };

  /** 附件上传事件 */
  const handleFileUpload = (data: FileItem) => {
    files.value.push({ ...data });
  };

  /** 模型列表 */
  const modelItems = [
    {
      title: 'GPT-5 Mini',
      command: 'GPT-5 Mini',
      icon: ModelOutlined
    },
    {
      title: 'Gemini 2.5 Flash',
      command: 'Gemini 2.5 Flash',
      icon: ModelOutlined
    },
    {
      title: 'Claude Sonnet 4.6',
      command: 'Claude Sonnet 4.6',
      icon: ModelOutlined
    },
    {
      title: 'DeepSeek-V3.2',
      command: 'DeepSeek-V3.2',
      icon: ModelOutlined
    },
    {
      title: 'Qwen3-Coder-Next',
      command: 'Qwen3-Coder-Next',
      icon: ModelOutlined
    },
    {
      title: 'ERNIE-5.0-Thinking',
      command: 'ERNIE-5.0-Thinking',
      icon: ModelOutlined
    }
  ];
</script>
