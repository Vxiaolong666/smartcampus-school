<template>
  <div>
    <option-item label="选择模式">
      <el-radio-group v-model="mode">
        <el-radio value="lnglat" label="点击地图模式" />
        <el-radio value="keyword" label="关键字检索模式" />
        <el-radio value="poi" label="POI检索模式" />
      </el-radio-group>
    </option-item>
    <div style="margin-top: 16px">
      <el-button type="primary" class="ele-btn-icon" @click="openMapPicker">
        打开位置选择
      </el-button>
    </div>
    <div style="margin-top: 12px">选中经纬度: {{ result.lngAndLat }}</div>
    <div style="margin-top: 8px">选中位置: {{ result.location }}</div>
    <div style="margin-top: 8px">详细地址: {{ result.address }}</div>
    <!-- 地图位置选择弹窗 -->
    <ele-map-picker
      v-model="visible"
      :return-regions="true"
      :selected="selectedData"
      :dark-mode="darkMode"
      :mode="mode"
      height="100%"
      :modal-props="{
        bodyStyle: { height: '460px', minHeight: '100%', maxHeight: '100%' },
        maxable: true,
        resizable: true,
        resizeIconStyle: { zIndex: 2000 },
        minWidth: 372,
        minHeight: 280,
        destroyOnClose: false
      }"
      :side-style="{ maxWidth: '448px' }"
      :map-plugin="AMapPlugin"
      @done="handleChoose"
    />
  </div>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import type {
    PoiItem,
    SelectMode
  } from 'ele-admin-plus/es/ele-map-picker/types';
  import { useThemeStore } from '@/store/modules/theme';
  import { storeToRefs } from 'pinia';
  import OptionItem from '@/views/extension/avatar/components/option-item.vue';
  import { AMapPlugin } from 'ele-admin-plus/es/ele-map-picker/amap-plugin';

  const themeStore = useThemeStore();
  const { darkMode } = storeToRefs(themeStore);

  /** 是否显示地图选择弹窗 */
  const visible = ref(false);

  /** 地点检索类型 */
  const mode = ref<SelectMode>('lnglat');

  /** 回显选中的位置 */
  const selectedData = ref<PoiItem>();

  /** 选择结果 */
  const result = reactive({
    location: '',
    address: '',
    lngAndLat: ''
  });

  /** 打开位置选择 */
  const openMapPicker = () => {
    visible.value = true;
  };

  /** 地图选择后回调 */
  const handleChoose = (location: PoiItem) => {
    console.log(JSON.parse(JSON.stringify(location)));
    result.location = `${location.city?.province ?? ''}/${location.city?.city ?? ''}/${location.city?.district ?? ''}`;
    result.address = `${location.name ?? ''} ${location.address ?? ''}`;
    result.lngAndLat = `${location.lng},${location.lat}`;
    visible.value = false;
    selectedData.value = location;
  };
</script>
