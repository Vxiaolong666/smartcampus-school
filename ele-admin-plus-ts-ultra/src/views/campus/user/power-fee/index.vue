<template>
  <FeatureGate feature-key="electricity">
    <ele-page>
      <ele-card v-loading="loading">
        <el-alert
          v-if="!bindings.length && !loading"
          title="尚未绑定宿舍"
          description="请先绑定宿舍后再查询电费。"
          type="warning"
          show-icon
          :closable="false"
        >
          <template #default>
            <el-button
              type="primary"
              size="small"
              style="margin-top: 8px"
              @click="router.push('/user/dormitory-bind')"
            >
              去绑定宿舍
            </el-button>
          </template>
        </el-alert>

        <template v-else>
          <el-form inline @submit.prevent="">
            <el-form-item label="宿舍">
              <el-select
                v-model="selectedRoomNum"
                filterable
                placeholder="请选择宿舍"
                style="width: 300px"
              >
                <el-option
                  v-for="b in bindings"
                  :key="String(b.room_num)"
                  :label="bindingLabel(b)"
                  :value="String(b.room_num)"
                />
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button
                type="primary"
                class="ele-btn-icon"
                :icon="SearchOutlined"
                :loading="querying"
                :disabled="!selectedRoomNum"
                @click="handleQuery"
              >
                查询电费
              </el-button>
            </el-form-item>
          </el-form>

          <el-descriptions
            v-if="result"
            title="电费结果"
            :column="2"
            border
            class="desc-block"
          >
            <el-descriptions-item label="当前余额">
              {{ result.balance ?? '-' }} {{ result.unit || '' }}
            </el-descriptions-item>
            <el-descriptions-item label="状态">
              {{ result.msg || statusText(result.status) }}
            </el-descriptions-item>
            <el-descriptions-item label="剩余电量（度）">
              {{ displayValue(result.remaining_kwh) }}
            </el-descriptions-item>
            <el-descriptions-item label="电价（元/度）">
              {{ displayValue(result.price_per_kwh) }}
            </el-descriptions-item>
            <el-descriptions-item label="预计可用天数">
              {{ displayValue(result.estimated_days) }}
            </el-descriptions-item>
            <el-descriptions-item
              v-if="result.waterBalance !== undefined"
              label="冷水余额"
            >
              {{ result.waterBalance }}
            </el-descriptions-item>
            <el-descriptions-item
              v-if="result.hotWaterBalance !== undefined"
              label="热水余额"
            >
              {{ result.hotWaterBalance }}
            </el-descriptions-item>
          </el-descriptions>
          <el-empty v-else description="选择宿舍后点击查询" />
        </template>
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { EleMessage } from 'ele-admin-plus';
  import { SearchOutlined } from '@/components/icons';
  import { getDormitoryList, queryPowerFee } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const querying = ref(false);
  const bindings = ref<any[]>([]);
  const selectedRoomNum = ref('');
  const result = ref<any>(null);

  function bindingLabel(b: any) {
    const place = [b.school_area, b.building, b.room].filter(Boolean).join(' ');
    return b.alias
      ? `${b.alias}（${place || b.room_num}）`
      : place || String(b.room_num);
  }

  function displayValue(value: any) {
    return value === null || value === undefined || value === '' ? '-' : value;
  }

  function statusText(status: any) {
    if (status === 'low') return '余额偏低';
    if (status === 'warning') return '余额偏低';
    if (status === 'normal') return '余额充足';
    return '-';
  }

  async function handleQuery() {
    const binding = bindings.value.find(
      (b) => String(b.room_num) === selectedRoomNum.value
    );
    querying.value = true;
    try {
      result.value = await queryPowerFee({
        room_num: selectedRoomNum.value,
        school_area_no: binding?.school_area_no ?? '',
        building_no: binding?.building_no ?? ''
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      querying.value = false;
    }
  }

  async function load() {
    loading.value = true;
    try {
      bindings.value = await getDormitoryList();
      const def = bindings.value.find((b) => Number(b.is_default) === 1);
      const first = def ?? bindings.value[0];
      if (first) {
        selectedRoomNum.value = String(first.room_num);
      }
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .desc-block {
    margin-top: 8px;
  }
</style>
