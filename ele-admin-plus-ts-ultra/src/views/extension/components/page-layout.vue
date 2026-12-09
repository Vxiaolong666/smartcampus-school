<!-- 左右布局 -->
<template>
  <div class="demo-card-layout">
    <ele-card
      bordered
      class="demo-card-layout-side"
      :body-style="{ padding: 0 }"
    >
      <div class="demo-side-menus ele-scrollbar-hide">
        <div
          v-for="item in menus"
          :key="item.key ?? item.title"
          class="demo-side-menu-item"
          :class="{ 'is-active': item.key && item.key === active }"
          @click="handleItemClick(item)"
        >
          <div>{{ item.title }}</div>
        </div>
      </div>
    </ele-card>
    <div class="demo-card-layout-body">
      <slot></slot>
    </div>
  </div>
</template>

<script lang="ts" setup>
  import type { PropType } from 'vue';
  import { watch } from 'vue';
  import { useRoute, useRouter } from 'vue-router';

  interface MenuItem {
    key: string | number;
    title: string;
  }

  const props = defineProps({
    /** 菜单数据 */
    menus: Array as PropType<MenuItem[]>,
    /** 选中菜单 */
    active: [String, Number],
    /** 路由地址 */
    routePath: String,
    /** 默认选中菜单 */
    defaultActive: String
  });

  const emit = defineEmits({
    'update:active': (_active?: string | number) => true
  });

  const route = useRoute();
  const { push } = useRouter();

  /** 更新菜单选中 */
  const updateActive = (key?: string | number) => {
    if (props.active !== key) {
      emit('update:active', key);
    }
  };

  /** 菜单项点击事件 */
  const handleItemClick = (item: MenuItem) => {
    if (!props.routePath) {
      updateActive(item.key);
    } else {
      push(`${props.routePath}?type=${item.key}`);
    }
  };

  watch(
    () => route.query.type,
    (type) => {
      if (props.routePath && route.path === props.routePath) {
        updateActive([type].flat()[0] || props.defaultActive);
      }
    },
    { immediate: true }
  );
</script>

<style lang="scss" scoped>
  .demo-card-layout {
    display: flex;

    .demo-card-layout-side.ele-card {
      flex-shrink: 0;
      width: 128px;
      margin: 0;
      transition: none;
    }
  }

  .demo-card-layout-body {
    flex: 1;
    padding: 0 0 0 16px;
    box-sizing: border-box;
    overflow: hidden;
  }

  .demo-side-menus {
    padding: 6px;
  }

  .demo-side-menu-item {
    display: flex;
    align-items: center;
    padding: 8px 16px;
    border-radius: var(--el-border-radius-base);
    margin: 0 0 2px 0;
    transition: all 0.2s;
    cursor: pointer;

    &:hover {
      background: var(--el-fill-color-light);
    }

    &.is-active {
      color: var(--el-color-primary);
      background: var(--el-color-primary-light-9);
    }
  }

  @media screen and (max-width: 767.99px) {
    .demo-card-layout {
      flex-direction: column;

      .demo-card-layout-side.ele-card {
        width: 100%;
        border: 1px solid var(--el-border-color-light);
        box-shadow: var(--el-box-shadow-lighter);
        position: sticky;
        top: 0;
        z-index: 999;
      }
    }

    .demo-card-layout-body {
      padding: 16px 0 0 0;
    }

    .demo-side-menus {
      display: flex;
      align-items: center;
      padding: 4px;
      overflow: auto;
    }

    .demo-side-menu-item {
      flex-shrink: 0;
      margin: 0 2px 0 0;
      padding: 4px 10px;
    }
  }
</style>
