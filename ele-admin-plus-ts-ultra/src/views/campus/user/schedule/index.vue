<template>
  <FeatureGate feature-key="schedule">
    <ele-page>
      <ele-card>
        <el-alert
          v-if="unbound"
          title="未绑定教务账号"
          description="请先绑定教务账号后再使用课程查询功能。"
          type="warning"
          show-icon
          :closable="false"
        >
          <template #default>
            <el-button
              type="primary"
              size="small"
              style="margin-top: 8px"
              @click="router.push('/user/academic-bind')"
            >
              立即绑定
            </el-button>
          </template>
        </el-alert>

        <template v-else>
          <el-form inline @submit.prevent="">
            <el-form-item label="周次">
              <el-select
                v-model="week"
                style="width: 150px"
                @change="loadSchedule"
              >
                <el-option label="当前周" value="" />
                <el-option
                  v-for="i in 20"
                  :key="i"
                  :label="`第${i}周`"
                  :value="String(i)"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="课表模式">
              <el-select
                v-model="kbjcmsid"
                clearable
                placeholder="默认"
                style="width: 220px"
                @change="loadSchedule"
              >
                <el-option
                  v-for="m in modes"
                  :key="String(m.kbjcmsid)"
                  :label="m.kbjcmsmc"
                  :value="String(m.kbjcmsid)"
                />
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button
                type="primary"
                class="ele-btn-icon"
                :icon="SearchOutlined"
                :loading="loading"
                @click="loadSchedule"
              >
                查询
              </el-button>
            </el-form-item>
            <el-form-item v-if="currentWeek">
              <el-tag type="primary">当前第{{ currentWeek }}周</el-tag>
            </el-form-item>
          </el-form>

          <div v-loading="loading">
            <template v-if="groupedCourses.length">
              <template v-for="group in groupedCourses" :key="group.day">
                <el-divider content-position="left">
                  {{ group.label }}
                  <span v-if="dateByDay[group.day]" class="date-text">
                    {{ dateByDay[group.day] }}
                  </span>
                </el-divider>
                <el-table :data="group.courses" border stripe size="small">
                  <el-table-column
                    prop="courseName"
                    label="课程名称"
                    min-width="180"
                  />
                  <el-table-column label="节次" width="150">
                    <template #default="{ row }">
                      {{ row.weekNoteDetail || row.classTime || '-' }}
                    </template>
                  </el-table-column>
                  <el-table-column label="地点" min-width="130">
                    <template #default="{ row }">{{
                      row.location || '-'
                    }}</template>
                  </el-table-column>
                  <el-table-column label="教师" width="120">
                    <template #default="{ row }">
                      {{ row.teacherName || row.teacher || '-' }}
                    </template>
                  </el-table-column>
                  <el-table-column label="周次" width="110">
                    <template #default="{ row }">
                      {{ row.classWeek || row.weeks || '-' }}
                    </template>
                  </el-table-column>
                  <el-table-column
                    prop="credit"
                    label="学分"
                    width="80"
                    align="center"
                  >
                    <template #default="{ row }">{{
                      row.credit ?? '-'
                    }}</template>
                  </el-table-column>
                  <el-table-column label="性质" width="110">
                    <template #default="{ row }">{{
                      row.courseNature || '-'
                    }}</template>
                  </el-table-column>
                </el-table>
              </template>
            </template>
            <el-empty v-else-if="!loading" description="暂无课程数据" />
          </div>
        </template>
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
  import { getSchedule } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const unbound = ref(false);
  const modes = ref<any[]>([]);
  const week = ref('');
  const kbjcmsid = ref('');
  const currentWeek = ref(0);
  const courses = ref<any[]>([]);
  const dates = ref<any[]>([]);

  const dayLabels: Record<number, string> = {
    1: '周一',
    2: '周二',
    3: '周三',
    4: '周四',
    5: '周五',
    6: '周六',
    7: '周日'
  };

  const dateByDay = computed<Record<number, string>>(() => {
    const map: Record<number, string> = {};
    const xqToDay: Record<string, number> = {
      一: 1,
      二: 2,
      三: 3,
      四: 4,
      五: 5,
      六: 6,
      日: 7
    };
    dates.value.forEach((d: any) => {
      const xq = String(d.xqmc ?? '').trim();
      const key = xq.slice(-1);
      if (xqToDay[key]) {
        map[xqToDay[key]] = d.mxrq ?? '';
      }
    });
    return map;
  });

  const groupedCourses = computed(() => {
    const groups: { day: number; label: string; courses: any[] }[] = [];
    for (let day = 1; day <= 7; day++) {
      const list = courses.value
        .filter((c) => Number(c.weekDay) === day)
        .sort((a, b) =>
          String(a.classTime ?? '').localeCompare(String(b.classTime ?? ''))
        );
      if (list.length) {
        groups.push({ day, label: dayLabels[day], courses: list });
      }
    }
    return groups;
  });

  async function loadSchedule() {
    loading.value = true;
    try {
      const data: any = await getSchedule({
        week: week.value || undefined,
        kbjcmsid: kbjcmsid.value || undefined
      });
      unbound.value = false;
      modes.value = Array.isArray(data?.modes) ? data.modes : [];
      currentWeek.value = Number(data?.currentWeek ?? 0);
      courses.value = Array.isArray(data?.schedule?.courses)
        ? data.schedule.courses
        : [];
      dates.value = Array.isArray(data?.schedule?.date)
        ? data.schedule.date
        : [];
    } catch (e: any) {
      if (String(e.message || '').includes('未绑定教务账号')) {
        unbound.value = true;
      } else {
        EleMessage.error({ message: e.message, plain: true });
      }
    } finally {
      loading.value = false;
    }
  }

  onMounted(loadSchedule);
</script>

<style lang="scss" scoped>
  .date-text {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    margin-left: 8px;
  }
</style>
