<template>
  <CampusForm
    :fields="fields"
    :load-api="getAiSettings"
    :save-api="saveAiConfig"
  />
</template>

<script lang="ts" setup>
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import { getAiSettings, saveAiConfig } from '@/api/campus/admin-config';

  // 字段以 ai_config.php 表单 name 为准（conf 键）；保存走 Ajax act=ai_config_save
  const fields: CampusField[] = [
    {
      name: 'AI_Token',
      label: 'API Token',
      type: 'password',
      span: 12,
      placeholder: 'sk-...'
    },
    {
      name: 'AI_BaseURL',
      label: 'Base URL',
      span: 12,
      placeholder: 'https://token.sensenova.cn/v1',
      tooltip: '填写到 /v1 即可，系统自动拼接 /chat/completions'
    },
    {
      name: 'AI_Model',
      label: '模型 ID',
      span: 12,
      placeholder: 'deepseek-v4-flash'
    }
  ];
</script>
