<template>
  <ele-card bordered header="官网底部地图">
    <div ref="locationMapRef" style="height: 360px; max-width: 800px"></div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
  import { useThemeStore } from '@/store/modules/theme';
  import { storeToRefs } from 'pinia';
  import { bMapDarkStyle } from 'ele-admin-plus/es/ele-map-picker/bmap-dark-style';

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
    if (!BMapGL) {
      console.error('百度地图API未加载成功');
      return;
    }

    const title = '武汉易云智科技有限公司';
    const content = '湖北省武汉市洪山区雄楚大道222号';
    const lng = 114.352534;
    const lat = 30.517476;
    // @ts-ignore
    const point = new BMapGL.Point(lng, lat);

    // 创建地图
    // @ts-ignore
    mapInsLocation = new BMapGL.Map(locationMapRef.value);
    mapInsLocation.enableScrollWheelZoom();
    // @ts-ignore
    mapInsLocation.centerAndZoom(new BMapGL.Point(lng, lat + 0.005), 13);
    if (darkMode.value) {
      mapInsLocation.setMapStyleV2(bMapDarkStyle);
    }

    // 创建信息窗体
    const contentHtml = `
      <div style="color: #333;">
        <div style="padding: 0 5px;">地址: ${content}</div>
        <div style="padding: 0 5px;">电话: 020-123456789</div>
        <a
          style="padding: 8px 0 0 5px;text-decoration: none;display: inline-block;color: #1677ff;"
          href="https://api.map.baidu.com/marker?location=${lat},${lng}&title=${title}&content=${content}&output=html"
          target="_blank" ontouchstart="event.stopPropagation()">到这里去→
        </a>
      </div>
    `;
    // @ts-ignore
    const infoWindow = new BMapGL.InfoWindow(contentHtml, {
      width: 280,
      height: 88,
      title,
      enableCloseOnClick: false
    });
    mapInsLocation.openInfoWindow(infoWindow, point);

    // @ts-ignore
    const marker = new BMapGL.Marker(point);
    mapInsLocation.addOverlay(marker);
    marker.addEventListener('click', () => {
      mapInsLocation.openInfoWindow(infoWindow, point);
    });
  };

  /** 渲染地图 */
  onMounted(() => {
    renderLocationMap();
  });

  /** 销毁地图 */
  onBeforeUnmount(() => {
    if (mapInsLocation) {
      mapInsLocation.destroy();
      mapInsLocation = null;
    }
  });

  /** 同步框架暗黑模式切换 */
  watch(darkMode, (value) => {
    if (mapInsLocation) {
      if (value) {
        mapInsLocation.setMapStyleV2(bMapDarkStyle);
      } else {
        mapInsLocation.setMapStyleV2({});
      }
    }
  });
</script>
