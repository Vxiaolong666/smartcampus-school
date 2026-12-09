<template>
  <ele-card bordered>
    <byte-md-viewer :value="content" style="max-width: 880px; margin: 0 auto" />
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { getDemoMDMermaid } from '@/api/example';

  const content = ref('');

  getDemoMDMermaid()
    .then((res) => {
      content.value = res;
    })
    .catch((e) => {
      console.error(e);
    });
</script>
