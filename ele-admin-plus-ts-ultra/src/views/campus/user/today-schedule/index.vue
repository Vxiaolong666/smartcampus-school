<template>
  <FeatureGate feature-key="today_schedule">
    <ele-page>
      <ele-card>
        <el-alert
          v-if="unbound"
          title="未绑定教务账号"
          description="请先绑定教务账号后再查看今日课程。"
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
          <div class="day-selector">
            <el-button
              v-for="(label, idx) in dayNames"
              :key="idx"
              :type="weekday === idx ? 'primary' : undefined"
              @click="selectDay(idx)"
            >
              <span class="day-btn-main">
                <span>{{ label }}</span>
                <span v-if="weekDates[idx]" class="day-btn-date">
                  {{ weekDates[idx].slice(5) }}
                </span>
                <span v-if="idx === todayWeekday" class="day-btn-today"
                  >今天</span
                >
              </span>
            </el-button>
          </div>

          <el-alert
            :title="`${weekdayName}课程${isToday ? '（今天）' : ''} · ${dateText} · 第${currentWeek}周`"
            type="info"
            show-icon
            :closable="false"
            class="day-alert"
          />

          <div v-loading="loading">
            <template v-if="todayCourses.length">
              <template v-for="section in sections" :key="section.key">
                <template v-if="section.courses.length">
                  <el-divider content-position="left">
                    {{ section.label }}
                    <el-tag size="small" type="info"
                      >{{ section.courses.length }} 节</el-tag
                    >
                  </el-divider>
                  <el-row :gutter="16">
                    <el-col
                      v-for="(course, i) in section.courses"
                      :key="i"
                      :xs="24"
                      :sm="12"
                      :md="8"
                    >
                      <el-card shadow="hover" class="course-card">
                        <div class="course-name">{{
                          course.courseName || '未命名课程'
                        }}</div>
                        <div class="course-meta">
                          <span>{{ sectionLabel(course) }}</span>
                          <span v-if="course.location">{{
                            course.location
                          }}</span>
                          <span>
                            {{
                              course.teacherName || course.teacher || '教师待定'
                            }}
                          </span>
                        </div>
                      </el-card>
                    </el-col>
                  </el-row>
                </template>
              </template>
            </template>
            <el-empty v-else-if="!loading" :description="`这一天没有课程`" />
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
  import { getTodaySchedule } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const unbound = ref(false);
  const weekday = ref(new Date().getDay());
  const todayWeekday = ref(new Date().getDay());
  const currentWeek = ref(1);
  const dateText = ref('');
  const weekDates = ref<string[]>([]);
  const todayCourses = ref<any[]>([]);
  const groups = ref<Record<string, any[]>>({});

  const dayNames = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];
  const dayNamesFull = [
    '星期日',
    '星期一',
    '星期二',
    '星期三',
    '星期四',
    '星期五',
    '星期六'
  ];
  const sessionLabels: Record<string, string> = {
    morning: '上午',
    afternoon: '下午',
    evening: '晚上'
  };

  const weekdayName = computed(() => dayNamesFull[weekday.value] ?? '');
  const isToday = computed(() => weekday.value === todayWeekday.value);

  const sections = computed(() => {
    const source =
      groups.value && Object.keys(groups.value).length
        ? groups.value
        : {
            morning: todayCourses.value.filter((c) => c.session === 'morning'),
            afternoon: todayCourses.value.filter(
              (c) => c.session === 'afternoon'
            ),
            evening: todayCourses.value.filter(
              (c) => c.session !== 'morning' && c.session !== 'afternoon'
            )
          };
    return ['morning', 'afternoon', 'evening'].map((key) => ({
      key,
      label: sessionLabels[key],
      courses: source[key] ?? []
    }));
  });

  function sectionLabel(course: any) {
    const slots: number[] = Array.isArray(course.slots) ? course.slots : [];
    if (slots.length) {
      const first = Math.min(...slots);
      const last = Math.max(...slots);
      return first === last ? `第${first}节` : `第${first}-${last}节`;
    }
    return course.weekNoteDetail || course.classTime || '节次待定';
  }

  async function load(day?: number) {
    loading.value = true;
    try {
      const data: any = await getTodaySchedule(day);
      unbound.value = false;
      weekday.value = Number(data?.weekday ?? weekday.value);
      todayWeekday.value = Number(data?.todayWeekday ?? todayWeekday.value);
      currentWeek.value = Number(data?.currentWeek ?? 1);
      dateText.value = data?.date ?? '';
      weekDates.value = Array.isArray(data?.weekDates) ? data.weekDates : [];
      todayCourses.value = Array.isArray(data?.todayCourses)
        ? data.todayCourses
        : [];
      groups.value = data?.groups ?? {};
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

  function selectDay(day: number) {
    if (day === weekday.value && todayCourses.value.length) {
      return;
    }
    weekday.value = day;
    load(day);
  }

  onMounted(() => load());
</script>

<style lang="scss" scoped>
  .day-selector {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 8px;
    margin-bottom: 16px;
  }

  .day-btn-main {
    display: flex;
    flex-direction: column;
    align-items: center;
    line-height: 1.3;
  }

  .day-btn-date {
    font-size: 14px;
    font-weight: 700;
  }

  .day-btn-today {
    font-size: 10px;
  }

  .day-alert {
    margin-bottom: 16px;
  }

  .course-card {
    margin-bottom: 16px;
  }

  .course-name {
    font-weight: 700;
    font-size: 15px;
  }

  .course-meta {
    display: flex;
    flex-direction: column;
    gap: 4px;
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-top: 8px;
  }
</style>
