<template>
  <el-switch
    ref="darkSwitchRef"
    :active-action-icon="MoonOutlined"
    :inactive-action-icon="SunOutlined"
    :model-value="darkMode"
    @update:modelValue="updateDarkMode"
  />
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { storeToRefs } from 'pinia';
  import { MoonOutlined, SunOutlined } from '@/components/icons';
  import { doWithTransition } from '@/utils/common';
  import { useThemeStore } from '@/store/modules/theme';

  const themeStore = useThemeStore();
  const { darkMode, weakMode } = storeToRefs(themeStore);

  /** 暗黑主题切换开关 */
  const darkSwitchRef = ref<any>(null);

  /** 切换暗黑模式 */
  const updateDarkMode = (isDark?: any) => {
    doWithTransition(
      () => themeStore.setValue('darkMode', isDark),
      darkSwitchRef.value?.$el?.querySelector?.('.el-switch__action'),
      weakMode.value ? isDark : !isDark
    );
  };
</script>
