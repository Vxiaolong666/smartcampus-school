<template>
  <menu-search />
  <!-- 全屏切换 -->
  <layout-tool class="hidden-sm-and-down" @click="toggleFullscreen">
    <el-icon style="transform: scale(1.18)">
      <CompressOutlined v-if="isFullscreen" style="stroke-width: 4" />
      <ExpandOutlined v-else style="stroke-width: 4" />
    </el-icon>
  </layout-tool>
  <!-- 语言切换 -->
  <layout-tool :class="{ 'hidden-sm-and-down': tabBar && tabInHeader }">
    <i18n-icon :icon-style="{ transform: 'scale(1.15)' }" />
  </layout-tool>
  <!-- 消息通知 -->
  <layout-tool :class="{ 'hidden-sm-and-down': tabBar && tabInHeader }">
    <header-notice />
  </layout-tool>
  <!-- 用户信息 -->
  <layout-tool>
    <header-user />
  </layout-tool>
  <!-- 夜间模式 -->
  <layout-tool class="ele-dark-switch hidden-sm-and-down">
    <dark-switch />
  </layout-tool>
  <!-- 主题设置 -->
  <layout-tool @click="openSetting" style="position: relative">
    <el-icon>
      <MoreOutlined />
    </el-icon>
    <div v-if="themeTip" class="ele-theme-setting-tip">
      <IconOutline />
      <div>
        <div>试试切换布局或主题~</div>
        <IconOutline :width="152" :height="34" />
      </div>
    </div>
  </layout-tool>
</template>

<script lang="ts" setup>
  import { useI18n } from 'vue-i18n';
  import { storeToRefs } from 'pinia';
  import {
    LayoutTool,
    requestFullscreen,
    exitFullscreen,
    useModal,
    EleMessage
  } from 'ele-admin-plus';
  import {
    ExpandOutlined,
    CompressOutlined,
    MoreOutlined
  } from '@/components/icons';
  import { useThemeStore } from '@/store/modules/theme';
  import HeaderUser from './header-user.vue';
  import HeaderNotice from './header-notice.vue';
  import I18nIcon from './i18n-icon.vue';
  import DarkSwitch from './dark-switch.vue';
  import MenuSearch from './menu-search.vue';
  import IconOutline from './covers/icon-outline.vue';

  const props = defineProps({
    /** 是否全屏状态 */
    isFullscreen: Boolean
  });

  const emit = defineEmits({
    'update:isFullscreen': (_isFullscreen: boolean) => true
  });

  const { openModal } = useModal();

  const themeStore = useThemeStore();
  const { tabBar, tabInHeader, themeTip } = storeToRefs(themeStore);

  const { t } = useI18n();

  /** 全屏切换 */
  const toggleFullscreen = () => {
    if (props.isFullscreen) {
      exitFullscreen();
      emit('update:isFullscreen', false);
      return;
    }
    try {
      requestFullscreen();
      emit('update:isFullscreen', true);
    } catch (e: any) {
      console.error(e);
      EleMessage.error({ message: e.message, plain: true });
    }
  };

  /** 打开主题设置抽屉 */
  const openSetting = () => {
    themeStore.setValue('themeTip', false);
    openModal({
      modalId: 'theme-setting-drawer',
      type: 'drawer',
      asyncComponent: () => import('./setting-drawer.vue'),
      props: {
        size: 268,
        title: t('layout.setting.title'),
        zIndex: 199999,
        bodyStyle: { padding: 0, height: '100%' },
        modalClass: 'ele-setting-drawer'
      },
      keepAlive: true
    });
  };
</script>
