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
  import { bMapDarkStyle } from 'ele-admin-plus/es/ele-map-picker/bmap-dark-style';

  /** 是否是暗黑主题 */
  const themeStore = useThemeStore();
  const { darkMode } = storeToRefs(themeStore);

  /** 地图容器 */
  const trackMapRef = ref<HTMLElement | null>(null);

  /** 地图实例 */
  let mapInsTrack: any;

  /** 小车轨迹 */
  let trackLine: any;

  /** 轨迹路线 */
  const lineData = [
    [116.485518, 40.003576],
    [116.485522, 40.00364],
    [116.485495, 40.004363],
    [116.485495, 40.004363],
    [116.48558, 40.004371],
    [116.48558, 40.004371],
    [116.485863, 40.00438],
    [116.486237, 40.004354],
    [116.486727, 40.004287],
    [116.487357, 40.004146],
    [116.487357, 40.004146],
    [116.48772, 40.004034],
    [116.488142, 40.003854],
    [116.48843, 40.003708],
    [116.488638, 40.003583],
    [116.488926, 40.003588],
    [116.490189, 40.004826],
    [116.490226, 40.00486],
    [116.491198, 40.00577]
  ];

  /** 渲染轨迹回放地图 */
  const renderTrackMap = () => {
    // @ts-ignore
    if (!BMapGL) {
      console.error('百度地图API未加载成功');
      return;
    }

    const trackData = lineData.map(
      // @ts-ignore
      ([lng, lat]) => new Track.TrackPoint(new BMapGL.Point(lng, lat))
    );

    // 创建地图
    // @ts-ignore
    mapInsTrack = new BMapGL.Map(trackMapRef.value);
    mapInsTrack.enableScrollWheelZoom();
    // @ts-ignore
    mapInsTrack.centerAndZoom(new BMapGL.Point(116.488164, 40.00467), 17);
    if (darkMode.value) {
      mapInsTrack.setMapStyleV2(bMapDarkStyle);
    }

    // 创建小车轨迹
    // @ts-ignore
    trackLine = new Track.LocalTrack({
      trackPath: trackData,
      duration: 10,
      style: {
        sequence: true,
        strokeTextureUrl:
          '//mapopen-pub-jsapi.bj.bcebos.com/jsapiGlgeo/img/down.png',
        strokeTextureWidth: 64,
        strokeTextureHeight: 32,
        traceColor: [68, 187, 85]
      },
      linearTexture: [
        [0, '#2288FF'],
        [1, '#2288FF']
      ]
    });

    // @ts-ignore
    const track = new Track.View(mapInsTrack, {
      lineLayerOptions: {
        style: {
          strokeWeight: 6,
          strokeLineJoin: 'round',
          strokeLineCap: 'round'
        }
      }
    });
    track.addTrackLine(trackLine);

    // @ts-ignore
    const movePoint = new Track.GroundPoint({
      point: trackData[0].getPoint(),
      style: {
        url: '//mapopen-pub-jsapi.bj.bcebos.com/jsapiGlgeo/img/car.png',
        level: 18,
        scale: 1,
        // @ts-ignore
        size: new BMapGL.Size(16, 32),
        // @ts-ignore
        anchor: new BMapGL.Size(0.5, 0.5)
      }
    });

    trackLine.setMovePoint(movePoint);
  };

  /** 开始轨迹回放动画 */
  const startTrackAnim = () => {
    if (trackLine) {
      trackLine.stopAnimation();
      trackLine.startAnimation();
    }
  };

  /** 暂停轨迹回放动画 */
  const pauseTrackAnim = () => {
    if (trackLine) {
      trackLine.pauseAnimation();
    }
  };

  /** 继续开始轨迹回放动画 */
  const resumeTrackAnim = () => {
    if (trackLine) {
      trackLine.resumeAnimation();
    }
  };

  /** 渲染地图 */
  onMounted(() => {
    renderTrackMap();
  });

  /** 销毁地图 */
  onBeforeUnmount(() => {
    if (mapInsTrack) {
      mapInsTrack.destroy();
      mapInsTrack = null;
    }
  });

  /** 同步框架暗黑模式切换 */
  watch(darkMode, (value) => {
    if (mapInsTrack) {
      if (value) {
        mapInsTrack.setMapStyleV2(bMapDarkStyle);
      } else {
        mapInsTrack.setMapStyleV2({});
      }
    }
  });
</script>
