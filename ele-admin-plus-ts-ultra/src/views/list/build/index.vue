<template>
  <ele-page
    flex-table="auto"
    hide-footer
    :multi-card="false"
    style="min-height: 280px"
  >
    <ele-card bordered flex-table="auto" :body-style="{ padding: 0 }">
      <pro-crud-builder v-model="config" style="flex: 1 0 0" />
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import type { EleCrudProps } from 'ele-admin-plus/es/ele-app/plusx';

  defineOptions({ name: 'ListBuild' });

  const config = ref<EleCrudProps>({});
</script>
