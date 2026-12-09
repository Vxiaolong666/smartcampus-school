<template>
  <ele-page>
    <ele-card bordered header="地图位置选择">
      <option-item label="地图类型">
        <el-radio-group v-model="mapType">
          <el-radio :value="1" label="高德地图" />
          <el-radio :value="2" label="百度地图" />
          <el-radio :value="3" label="天地图" />
        </el-radio-group>
      </option-item>
      <demo-picker v-if="mapType === 1" />
      <demo-picker2 v-else-if="mapType === 2" />
      <demo-picker3 v-else-if="mapType === 3" />
    </ele-card>
    <template v-if="mapType === 1">
      <demo-map />
      <demo-track />
    </template>
    <template v-else-if="mapType === 2">
      <demo-map2 />
      <demo-track2 />
    </template>
    <template v-else-if="mapType === 3">
      <demo-map3 />
      <demo-track3 />
    </template>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import OptionItem from '@/views/extension/avatar/components/option-item.vue';
  import DemoPicker from './components/demo-picker.vue';
  import DemoPicker2 from './components/demo-picker2.vue';
  import DemoPicker3 from './components/demo-picker3.vue';
  import DemoMap from './components/demo-map.vue';
  import DemoMap2 from './components/demo-map2.vue';
  import DemoMap3 from './components/demo-map3.vue';
  import DemoTrack from './components/demo-track.vue';
  import DemoTrack2 from './components/demo-track2.vue';
  import DemoTrack3 from './components/demo-track3.vue';

  defineOptions({ name: 'ExtensionMap' });

  /** 地图类型 */
  const mapType = ref(1);
</script>
