<template>
  <ele-card bordered header="官网底部地图">
    <div ref="locationMapRef" style="height: 360px; max-width: 800px"></div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
  import { useThemeStore } from '@/store/modules/theme';
  import { storeToRefs } from 'pinia';

  /** 是否是暗黑主题 */
  const themeStore = useThemeStore();
  const { darkMode } = storeToRefs(themeStore);

  /** 地图容器 */
  const locationMapRef = ref<HTMLElement | null>(null);

  /** 地图实例 */
  let mapInsLocation: any;

  /** 渲染官网底部地图 */
  const renderLocationMap = () => {
    // @ts-ignore
    if (!T) {
      console.error('天地图API未加载成功');
      return;
    }

    const title = '武汉易云智科技有限公司';
    const content = '湖北省武汉市洪山区雄楚大道222号';
    const lng = 114.340582;
    const lat = 30.513577;
    // @ts-ignore
    const point = new T.LngLat(lng, lat);

    // 创建地图
    // @ts-ignore
    mapInsLocation = new T.Map(locationMapRef.value);
    // @ts-ignore
    mapInsLocation.centerAndZoom(new T.LngLat(lng, lat + 0.005), 13);
    if (darkMode.value) {
      mapInsLocation.setStyle('black');
    }

    // 创建信息窗体
    const contentHtml = `
      <div style="color: #333;font-size: 14px;">
        <div style="padding: 0 0 5px 0;font-size: 16px;">${title}</div>
        <div>地址: ${content}</div>
        <div>电话: 020-123456789</div>
        <a
          style="padding: 8px 0 0 0;text-decoration: none;display: inline-block;color: #1677ff;"
          href="https://map.tianditu.gov.cn/share/550985f55a2f499a83ac361dcba6e71c"
          target="_blank">到这里去→
        </a>
      </div>
    `;
    // @ts-ignore
    const infoWindow = new T.InfoWindow();
    infoWindow.setContent(contentHtml);

    // @ts-ignore
    const marker = new T.Marker(point);
    mapInsLocation.addOverLay(marker);
    marker.addEventListener('click', () => {
      marker.openInfoWindow(infoWindow);
    });
    marker.openInfoWindow(infoWindow);
  };

  /** 渲染地图 */
  onMounted(() => {
    renderLocationMap();
  });

  /** 销毁地图 */
  onBeforeUnmount(() => {
    if (mapInsLocation) {
      mapInsLocation.closeInfoWindow();
      mapInsLocation.clearOverLays();
      mapInsLocation = null;
    }
  });

  /** 同步框架暗黑模式切换 */
  watch(darkMode, (isDark) => {
    if (mapInsLocation) {
      if (isDark) {
        mapInsLocation.setStyle('black');
      } else {
        mapInsLocation.removeStyle();
      }
    }
  });
</script>
