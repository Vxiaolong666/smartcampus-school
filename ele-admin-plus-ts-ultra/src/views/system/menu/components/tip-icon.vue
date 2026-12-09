<template>
  <ele-tooltip
    :content="content"
    placement="top-start"
    :popper-options="{
      modifiers: [{ name: 'offset', options: { offset: [-12, 10] } }]
    }"
  >
    <template v-if="$slots.default" #content>
      <slot></slot>
    </template>
    <el-icon
      :size="13"
      style="align-self: center; margin-right: 4px; cursor: help"
      :style="iconStyle"
    >
      <QuestionCircleOutlined style="opacity: 0.6" />
    </el-icon>
  </ele-tooltip>
</template>

<script lang="ts" setup>
  import type { PropType, CSSProperties } from 'vue';
  import { QuestionCircleOutlined } from '@/components/icons';

  defineProps({
    /** 提示信息 */
    content: String,
    /** 图标样式 */
    iconStyle: Object as PropType<CSSProperties>
  });
</script>
