<!-- 全局页脚 -->
<template>
  <ele-text type="placeholder" class="ele-footer">
    <div>{{ t('layout.footer.copyright') }}</div>
  </ele-text>
</template>

<script lang="ts" setup>
  import { useI18n } from 'vue-i18n';

  const { t } = useI18n();
</script>
