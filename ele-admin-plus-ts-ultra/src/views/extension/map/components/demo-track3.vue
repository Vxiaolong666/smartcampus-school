<template>
  <ele-card bordered header="轨迹展示及轨迹回放">
    <div
      ref="trackMapRef"
      style="height: 360px; max-width: 800px; margin-bottom: 16px"
    >
    </div>
    <div>
      <el-button type="primary" class="ele-btn-icon" @click="startTrackAnim">
        开始移动
      </el-button>
      <el-button type="primary" class="ele-btn-icon" @click="pauseTrackAnim">
        暂停移动
      </el-button>
      <el-button type="primary" class="ele-btn-icon" @click="resumeTrackAnim">
        继续移动
      </el-button>
    </div>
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
  const trackMapRef = ref<HTMLElement | null>(null);

  /** 地图实例 */
  let mapInsTrack: any;

  /** 小车轨迹实例 */
  let carTrack: any;

  /** 轨迹路线 */
  const lineData = [
    [116.472817, 39.996457],
    [116.472821, 39.996521],
    [116.472794, 39.997245],
    [116.472794, 39.997245],
    [116.47288, 39.997252],
    [116.47288, 39.997252],
    [116.473165, 39.997257],
    [116.473542, 39.997226],
    [116.474037, 39.997153],
    [116.474672, 39.997003],
    [116.474672, 39.997003],
    [116.475038, 39.996886],
    [116.475464, 39.996701],
    [116.475755, 39.99655],
    [116.475965, 39.996423],
    [116.476256, 39.996424],
    [116.477531, 39.997644],
    [116.477568, 39.997677],
    [116.47855, 39.998573]
  ];

  /** 渲染轨迹回放地图 */
  const renderTrackMap = () => {
    // @ts-ignore
    if (!T) {
      console.error('天地图API未加载成功');
      return;
    }

    // @ts-ignore
    const lnglats = lineData.map(([lng, lat]) => new T.LngLat(lng, lat));

    // 创建地图
    // @ts-ignore
    mapInsTrack = new T.Map(trackMapRef.value);
    // @ts-ignore
    mapInsTrack.centerAndZoom(new T.LngLat(116.47564, 39.99756), 17);
    if (darkMode.value) {
      mapInsTrack.setStyle('black');
    }

    // 创建小车轨迹实例
    // @ts-ignore
    carTrack = new T.CarTrack(mapInsTrack, {
      interval: 20,
      speed: 2,
      dynamicLine: true,
      Datas: lnglats,
      polylinestyle: {
        color: '#2288FF',
        width: 6,
        opacity: 1
      },
      carstyle: {
        iconUrl: '/tmap/car.png'
      },
      passOneNode: (_lnglat: any, index: number, length: number) => {
        if (index === length) {
          carTrack.pause();
        }
      }
    });
  };

  /** 开始轨迹回放动画 */
  const startTrackAnim = () => {
    if (carTrack) {
      carTrack.stop();
      carTrack.start();
    }
  };

  /** 暂停轨迹回放动画 */
  const pauseTrackAnim = () => {
    if (carTrack) {
      carTrack.pause();
    }
  };

  /** 继续开始轨迹回放动画 */
  const resumeTrackAnim = () => {
    if (carTrack) {
      carTrack.start();
    }
  };

  /** 渲染地图 */
  onMounted(() => {
    renderTrackMap();
  });

  /** 销毁地图 */
  onBeforeUnmount(() => {
    if (carTrack) {
      carTrack.clear();
      carTrack = null;
    }
    if (mapInsTrack) {
      mapInsTrack.clearOverLays();
      mapInsTrack = null;
    }
  });

  /** 同步框架暗黑模式切换 */
  watch(darkMode, (isDark) => {
    if (mapInsTrack) {
      if (isDark) {
        mapInsTrack.setStyle('black');
      } else {
        mapInsTrack.removeStyle();
      }
    }
  });
</script>
