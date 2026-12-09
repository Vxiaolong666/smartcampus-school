<template>
  <ele-page
    flex-table="auto"
    hide-footer
    :multi-card="false"
    style="min-height: 280px"
  >
    <ele-card bordered flex-table="auto" :body-style="{ padding: 0 }">
      <pro-form-builder
        v-model="config"
        @previewFormSubmit="handlePreviewFormSubmit"
        style="flex: 1 0 0"
      />
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import type { EleProFormProps } from 'ele-admin-plus/es/ele-app/plusx';

  defineOptions({ name: 'FormBuild' });

  /** 表单配置数据 */
  const config = ref<EleProFormProps>({});

  /** 预览表单提交事件 */
  const handlePreviewFormSubmit = (data: Record<string, any>) => {
    console.log(data);
  };
</script>
