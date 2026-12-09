<template>
  <ele-card bordered header="官网底部地图">
    <div ref="locationMapRef" style="height: 360px; max-width: 800px"></div>
  </ele-card>
</template>

<script lang="ts" setup>
  import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
  import AMapLoader from '@amap/amap-jsapi-loader';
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
    const title = '武汉易云智科技有限公司';
    const content = '湖北省武汉市洪山区雄楚大道222号';
    const lng = 114.346084;
    const lat = 30.511215;
    const contentHtml = `
      <div style="color: #333;width: 270px;">
        <div style="padding: 5px;font-size: 16px;">${title}</div>
        <div style="padding: 0 5px;">地址: ${content}</div>
        <div style="padding: 0 5px;">电话: 020-123456789</div>
        <a
          style="padding: 8px 0 0 5px;text-decoration: none;display: inline-block;color: #1677ff;"
          href="https://uri.amap.com/marker?position=${lng},${lat}&name=${title}"
          target="_blank">到这里去→
        </a>
      </div>
    `;

    AMapLoader.load({
      key: import.meta.env.VITE_MAP_KEY,
      version: '2.0',
      plugins: ['AMap.InfoWindow', 'AMap.Marker']
    })
      .then((AMap) => {
        // 创建地图
        const option = {
          zoom: 13,
          center: [lng, lat + 0.005],
          mapStyle: darkMode.value ? 'amap://styles/dark' : void 0
        };
        mapInsLocation = new AMap.Map(locationMapRef.value, option);

        // 创建信息窗体
        const infoWindow = new AMap.InfoWindow({
          content: contentHtml,
          offset: [0, -28]
        });
        infoWindow.open(mapInsLocation, [lng, lat]);

        const marker = new AMap.Marker({ position: [lng, lat] });
        mapInsLocation.add(marker);
        marker.on('click', () => {
          infoWindow.open(mapInsLocation);
        });
      })
      .catch((e) => {
        console.error(e);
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
        mapInsLocation.setMapStyle('amap://styles/dark');
      } else {
        mapInsLocation.setMapStyle('amap://styles/normal');
      }
    }
  });
</script>
