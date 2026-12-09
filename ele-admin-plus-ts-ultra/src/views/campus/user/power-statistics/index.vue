<template>
  <FeatureGate feature-key="power_statistics">
    <ele-page>
      <ele-card>
        <el-alert
          v-if="!bindings.length && !loading"
          title="尚未绑定宿舍"
          description="请先绑定宿舍后再查看电费统计；未选择宿舍时后端将统计默认绑定的宿舍。"
          type="warning"
          show-icon
          :closable="false"
          class="top-alert"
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

        <el-form inline @submit.prevent="">
          <el-form-item label="宿舍">
            <el-select
              v-model="selectedRoomNum"
              clearable
              filterable
              placeholder="默认（最近绑定）"
              style="width: 260px"
            >
              <el-option
                v-for="b in bindings"
                :key="String(b.room_num)"
                :label="bindingLabel(b)"
                :value="String(b.room_num)"
              />
            </el-select>
          </el-form-item>
          <el-form-item label="时间范围">
            <el-date-picker
              v-model="dateRange"
              type="daterange"
              value-format="YYYY-MM-DD"
              start-placeholder="开始日期"
              end-placeholder="结束日期"
              style="width: 260px"
            />
          </el-form-item>
          <el-form-item>
            <el-button
              type="primary"
              class="ele-btn-icon"
              :icon="SearchOutlined"
              :loading="loading"
              @click="load"
            >
              查询统计
            </el-button>
          </el-form-item>
        </el-form>

        <div v-loading="loading">
          <template v-if="stats">
            <el-row :gutter="16" class="stats-row">
              <el-col
                v-for="card in statCards"
                :key="card.label"
                :xs="12"
                :sm="8"
                :md="6"
              >
                <el-card shadow="never" class="stat-card">
                  <div class="stat-num">{{ card.value }}</div>
                  <div class="stat-name">{{ card.label }}</div>
                </el-card>
              </el-col>
            </el-row>

            <el-divider content-position="left">每日用电趋势</el-divider>
            <el-table :data="dailyTrend" border stripe size="small">
              <el-table-column prop="date" label="日期" width="140" />
              <el-table-column
                prop="usage"
                label="用电量（度）"
                width="150"
                align="right"
              />
              <el-table-column
                prop="cost"
                label="电费（元）"
                width="130"
                align="right"
              />
              <el-table-column
                prop="count"
                label="采集次数"
                width="110"
                align="center"
              />
            </el-table>
            <el-empty
              v-if="!dailyTrend.length"
              description="该时段暂无用电记录"
            />

            <el-divider content-position="left"
              >历史记录（最近 20 条）</el-divider
            >
            <el-table :data="recentRecords" border stripe size="small">
              <el-table-column
                prop="record_time"
                label="记录时间"
                width="170"
              />
              <el-table-column
                prop="balance"
                label="余额"
                width="120"
                align="right"
              />
              <el-table-column
                prop="usage_kwh"
                label="用电量（度）"
                width="140"
                align="right"
              />
              <el-table-column
                prop="usage_cost"
                label="费用变化（元）"
                width="150"
                align="right"
              />
            </el-table>
          </template>
          <el-empty
            v-else-if="!loading"
            description="点击查询统计查看用电数据"
          />
        </div>
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, computed, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { EleMessage } from 'ele-admin-plus';
  import { SearchOutlined } from '@/components/icons';
  import {
    getDormitoryList,
    getPowerStatistics
  } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const bindings = ref<any[]>([]);
  const selectedRoomNum = ref('');
  const dateRange = ref<[string, string] | null>(null);
  const stats = ref<any>(null);

  function bindingLabel(b: any) {
    const place = [b.school_area, b.building, b.room].filter(Boolean).join(' ');
    return b.alias
      ? `${b.alias}（${place || b.room_num}）`
      : place || String(b.room_num);
  }

  function fmt(value: any) {
    return value === null || value === undefined || value === '' ? '-' : value;
  }

  const statCards = computed(() => {
    const s = stats.value ?? {};
    return [
      { label: '总用电量（度）', value: fmt(s.total_usage_kwh) },
      { label: '总电费（元）', value: fmt(s.total_cost) },
      { label: '日均用电（度）', value: fmt(s.daily_avg_usage) },
      { label: '今日用电（度）', value: fmt(s.today_usage) },
      { label: '昨日用电（度）', value: fmt(s.yesterday_usage) },
      { label: '最新余额', value: fmt(s.latest_balance) },
      { label: '健康状态', value: fmt(s.health_text) },
      { label: '预计可用天数', value: fmt(s.estimated_days) }
    ];
  });

  const dailyTrend = computed<any[]>(() =>
    Array.isArray(stats.value?.daily_trend) ? stats.value.daily_trend : []
  );

  const recentRecords = computed<any[]>(() => {
    const records = Array.isArray(stats.value?.records)
      ? stats.value.records
      : [];
    return records.slice(0, 20);
  });

  async function load() {
    loading.value = true;
    try {
      stats.value = await getPowerStatistics({
        room_num: selectedRoomNum.value || undefined,
        start: dateRange.value?.[0] || undefined,
        end: dateRange.value?.[1] || undefined,
        record_sort: 'desc'
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function loadBindings() {
    try {
      bindings.value = await getDormitoryList();
    } catch {
      bindings.value = [];
    }
  }

  onMounted(async () => {
    await loadBindings();
    load();
  });
</script>

<style lang="scss" scoped>
  .top-alert {
    margin-bottom: 16px;
  }

  .stats-row {
    margin-bottom: 8px;
  }

  .stat-card {
    text-align: center;
    margin-bottom: 16px;
  }

  .stat-num {
    font-size: 20px;
    font-weight: 700;
  }

  .stat-name {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-top: 4px;
  }
</style>
