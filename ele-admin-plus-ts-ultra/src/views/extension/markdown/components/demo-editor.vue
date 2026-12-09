<template>
  <ele-card bordered :body-style="{ padding: '12px' }">
    <byte-md-editor v-model="content" height="660px" :config="config" />
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import { getDemoMD } from '@/api/example';

  /** 编辑器内容 */
  const content = ref('');

  /** 配置 */
  const config = reactive({
    uploadImages: async (files: File[]) => {
      const result: Record<'url' | 'alt' | 'title', string>[] = [];
      files.forEach((file) => {
        result.push({
          url: 'https://cdn.eleadmin.com/20200610/4Z0QR2L0J1XStxBh99jVJ8qLfsGsOgjU.jpg',
          alt: file.name,
          title: ''
        });
      });
      return result;
    }
  });

  /** 回显内容 */
  getDemoMD()
    .then((res) => {
      content.value = res;
    })
    .catch((e) => {
      console.error(e);
    });
</script>
