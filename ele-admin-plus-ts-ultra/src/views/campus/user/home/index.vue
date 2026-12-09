<template>
  <ele-page>
    <div v-loading="loading">
      <!-- 欢迎横幅 -->
      <ele-card class="hero-card">
        <div class="hero-bg">
          <span class="hero-blob hero-blob-1"></span>
          <span class="hero-blob hero-blob-2"></span>
        </div>
        <div class="hero-inner">
          <div class="hero-text">
            <div class="hero-title">
              {{ greeting }}，{{ user.username || '同学' }}
              <span class="hero-wave">👋</span>
            </div>
            <div class="hero-sub">
              {{ todayText }}
              <span v-if="user.email" class="hero-email">
                · {{ user.email }}
                <el-tag
                  size="small"
                  :type="
                    Number(user.email_verified) === 1 ? 'success' : 'warning'
                  "
                  effect="dark"
                >
                  {{ Number(user.email_verified) === 1 ? '已验证' : '未验证' }}
                </el-tag>
              </span>
            </div>
          </div>
          <div class="hero-actions">
            <el-button
              plain
              :icon="ChatDotRound"
              class="ele-btn-icon"
              @click="router.push('/user/chat')"
            >
              AI 助手
            </el-button>
            <el-button
              type="primary"
              :icon="Calendar"
              class="ele-btn-icon"
              @click="
                router.push(
                  academicBound ? '/user/schedule' : '/user/academic-bind'
                )
              "
            >
              {{ academicBound ? '查看课表' : '绑定教务账号' }}
            </el-button>
          </div>
        </div>
        <div class="hero-metrics">
          <div class="hero-metric">
            <span class="hero-metric-value">{{ user.points ?? 0 }}</span>
            <span class="hero-metric-label">积分</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">Lv.{{ user.level ?? 1 }}</span>
            <span class="hero-metric-label">等级</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">{{ todayCourses.length }}</span>
            <span class="hero-metric-label">今日课程</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">{{ announcements.length }}</span>
            <span class="hero-metric-label">最新公告</span>
          </div>
        </div>
      </ele-card>

      <!-- 状态卡片 -->
      <el-row :gutter="16" class="stat-row">
        <el-col :xs="24" :sm="12" :lg="6" class="stat-col">
          <ele-card shadow="hover" class="stat-card">
            <div
              class="stat-icon"
              :style="{
                background: academicBound ? '#f0f9eb' : '#fdf6ec',
                color: academicBound ? '#67c23a' : '#e6a23c'
              }"
            >
              <el-icon><Reading /></el-icon>
            </div>
            <div class="stat-main">
              <div class="stat-value">
                {{ academicBound ? '已绑定' : '未绑定' }}
              </div>
              <div class="stat-label">教务账号</div>
              <div v-if="academicBound" class="stat-desc">
                {{ academic.student_id }}
                <span v-if="academic.real_name"
                  >（{{ academic.real_name }}）</span
                >
              </div>
              <el-button
                v-else
                type="primary"
                size="small"
                @click="router.push('/user/academic-bind')"
              >
                立即绑定
              </el-button>
            </div>
          </ele-card>
        </el-col>
        <el-col :xs="24" :sm="12" :lg="6" class="stat-col">
          <ele-card shadow="hover" class="stat-card">
            <div class="stat-icon" style="background: #ecf5ff; color: #409eff">
              <el-icon><House /></el-icon>
            </div>
            <div class="stat-main">
              <div class="stat-value">
                {{ dormitoryCount > 0 ? dormitoryCount + ' 个' : '未绑定' }}
              </div>
              <div class="stat-label">宿舍绑定</div>
              <div v-if="defaultDormitory" class="stat-desc">
                默认：{{ defaultDormitoryText }}
              </div>
              <el-button
                v-else-if="dormitoryCount === 0"
                type="primary"
                size="small"
                @click="router.push('/user/dormitory-bind')"
              >
                去绑定
              </el-button>
            </div>
          </ele-card>
        </el-col>
        <el-col :xs="24" :sm="12" :lg="6" class="stat-col">
          <ele-card shadow="hover" class="stat-card">
            <div class="stat-icon" style="background: #f0f9eb; color: #67c23a">
              <el-icon><TrendCharts /></el-icon>
            </div>
            <div class="stat-main">
              <div class="stat-value">{{ gradeSummary.gpa }}</div>
              <div class="stat-label">平均绩点</div>
              <div class="stat-desc">
                {{
                  gradeSummary.semester ||
                  (academicBound ? '点击查看成绩' : '绑定后可查看')
                }}
              </div>
              <el-button
                v-if="academicBound"
                size="small"
                text
                type="primary"
                @click="router.push('/user/grade')"
              >
                查看成绩 →
              </el-button>
            </div>
          </ele-card>
        </el-col>
        <el-col :xs="24" :sm="12" :lg="6" class="stat-col">
          <ele-card shadow="hover" class="stat-card">
            <div class="stat-icon" style="background: #fdf6ec; color: #e6a23c">
              <el-icon><Wallet /></el-icon>
            </div>
            <div class="stat-main">
              <div class="stat-value" style="font-size: 18px">
                {{ powerSummary.balance }}
              </div>
              <div class="stat-label">宿舍电费余额</div>
              <div class="stat-desc">
                {{
                  powerSummary.room ||
                  (dormitoryCount ? '点击查询' : '绑定宿舍后可查')
                }}
              </div>
              <el-button
                v-if="dormitoryCount"
                size="small"
                text
                type="primary"
                @click="router.push('/user/power-fee')"
              >
                电费详情 →
              </el-button>
            </div>
          </ele-card>
        </el-col>
      </el-row>

      <!-- 今日课程时间轴 + 右侧信息 -->
      <el-row :gutter="16">
        <el-col :xs="24" :lg="15" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>今日课程</span>
                  <el-tag size="small" type="info" effect="plain">
                    {{ todayCourses.length }} 节
                  </el-tag>
                </div>
                <el-link
                  type="primary"
                  underline="never"
                  @click="router.push('/user/today-schedule')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <el-alert
              v-if="!academicBound"
              type="warning"
              :closable="false"
              show-icon
              title="尚未绑定教务账号，绑定后可查看成绩与课程"
            >
              <template #default>
                <el-button
                  type="primary"
                  size="small"
                  style="margin-left: 8px"
                  @click="router.push('/user/academic-bind')"
                >
                  立即绑定
                </el-button>
              </template>
            </el-alert>
            <div v-else-if="todayCourses.length" class="course-timeline">
              <div
                v-for="(course, i) in todayCourses.slice(0, 6)"
                :key="i"
                class="timeline-item"
                :class="{ active: i === currentCourseIndex }"
              >
                <div class="timeline-marker">
                  <span class="timeline-dot"></span>
                  <span
                    v-if="i < todayCourses.length - 1"
                    class="timeline-line"
                  ></span>
                </div>
                <div class="timeline-time">{{
                  courseTime(course) || `第${i + 1}节`
                }}</div>
                <div class="timeline-content">
                  <div class="course-name">{{ courseName(course) }}</div>
                  <div class="course-sub">
                    <span v-if="courseRoom(course)">
                      <el-icon><Location /></el-icon>
                      {{ courseRoom(course) }}
                    </span>
                    <span v-if="courseTeacher(course)">
                      <el-icon><User /></el-icon>
                      {{ courseTeacher(course) }}
                    </span>
                  </div>
                </div>
                <el-tag v-if="courseSession(course)" size="small" type="info">
                  {{ courseSession(course) }}
                </el-tag>
              </div>
            </div>
            <el-empty
              v-else-if="academicBound"
              description="今天暂无课程，赶紧去图书馆自习吧"
              :image-size="64"
            />
          </ele-card>
        </el-col>
        <el-col :xs="24" :lg="9" class="mb-col">
          <ele-card class="mb-card">
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>最新公告</span>
                </div>
                <el-link
                  type="primary"
                  underline="never"
                  @click="router.push('/user/announcements')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <div v-if="announcements.length" class="link-list">
              <div
                v-for="row in announcements.slice(0, 5)"
                :key="row.id"
                class="link-item"
                @click="router.push('/user/announcements')"
              >
                <el-tag
                  v-if="Number(row.is_top) === 1"
                  type="danger"
                  size="small"
                >
                  置顶
                </el-tag>
                <span class="link-item-title">{{ row.title }}</span>
                <span class="link-item-time">{{ row.create_time }}</span>
              </div>
            </div>
            <el-empty v-else description="暂无公告" :image-size="56" />
          </ele-card>
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>账号与服务</span>
                </div>
              </div>
            </template>
            <div class="service-list">
              <div
                class="service-item"
                @click="router.push('/user/oauth-bind')"
              >
                <div class="service-icon" style="background: #ecf5ff">
                  <el-icon color="#409eff"><Link /></el-icon>
                </div>
                <div class="service-main">
                  <div class="service-label">第三方绑定</div>
                  <div class="service-desc">QQ / 微信 / 支付宝</div>
                </div>
                <el-icon class="service-arrow"><ArrowRight /></el-icon>
              </div>
              <div
                class="service-item"
                @click="router.push('/user/subscription')"
              >
                <div class="service-icon" style="background: #f0f9eb">
                  <el-icon color="#67c23a"><Bell /></el-icon>
                </div>
                <div class="service-main">
                  <div class="service-label">订阅消息</div>
                  <div class="service-desc">课程 / 成绩 / 电费提醒</div>
                </div>
                <el-icon class="service-arrow"><ArrowRight /></el-icon>
              </div>
              <div class="service-item" @click="router.push('/user/contact')">
                <div class="service-icon" style="background: #fdf6ec">
                  <el-icon color="#e6a23c"><ChatLineSquare /></el-icon>
                </div>
                <div class="service-main">
                  <div class="service-label">意见反馈</div>
                  <div class="service-desc">提交问题与建议</div>
                </div>
                <el-icon class="service-arrow"><ArrowRight /></el-icon>
              </div>
              <div class="service-item" @click="router.push('/user/profile')">
                <div class="service-icon" style="background: #f4f4f5">
                  <el-icon color="#909399"><User /></el-icon>
                </div>
                <div class="service-main">
                  <div class="service-label">个人资料</div>
                  <div class="service-desc">头像 / 昵称 / 账号</div>
                </div>
                <el-icon class="service-arrow"><ArrowRight /></el-icon>
              </div>
            </div>
          </ele-card>
        </el-col>
      </el-row>

      <!-- 快捷入口 -->
      <ele-card>
        <template #header>
          <div class="card-header">
            <div class="card-title">
              <span class="title-bar"></span>
              <span>快捷入口</span>
            </div>
            <el-tag size="small" type="info" effect="plain" round>
              {{ quickEntries.length }} 个功能
            </el-tag>
          </div>
        </template>
        <el-row :gutter="12">
          <el-col
            v-for="item in quickEntries"
            :key="item.path"
            :xs="12"
            :sm="8"
            :md="6"
            :lg="4"
            class="shortcut-col"
          >
            <div class="shortcut-tile" @click="router.push(item.path)">
              <div
                class="shortcut-icon-wrap"
                :style="{ background: item.bg, color: item.color }"
              >
                <el-icon><component :is="item.icon" /></el-icon>
              </div>
              <div class="shortcut-label">{{ item.title }}</div>
              <div class="shortcut-desc">{{ item.desc }}</div>
            </div>
          </el-col>
        </el-row>
      </ele-card>
    </div>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, computed, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import { EleMessage } from 'ele-admin-plus';
  import {
    ChatDotRound,
    Calendar,
    Reading,
    House,
    TrendCharts,
    Wallet,
    Location,
    User,
    Link,
    Bell,
    ChatLineSquare,
    ArrowRight,
    DataAnalysis,
    Timer,
    EditPen,
    Connection,
    Money,
    PieChart,
    Setting,
    Document
  } from '@element-plus/icons-vue';
  import {
    getDormitoryList,
    getGrades,
    getPowerStatistics,
    getTodaySchedule,
    getUserHome
  } from '@/api/campus/user-center';

  const router = useRouter();
  const loading = ref(false);
  const user = ref<any>({});
  const academic = ref<any>(null);
  const dormitoryCount = ref(0);
  const dormitories = ref<any[]>([]);
  const announcements = ref<any[]>([]);
  const todayCourses = ref<any[]>([]);
  const gradeData = ref<any>(null);
  const powerData = ref<any>(null);

  const academicBound = computed(() => !!academic.value);

  const defaultDormitory = computed(
    () => dormitories.value.find((d: any) => Number(d.is_default) === 1) ?? null
  );

  const defaultDormitoryText = computed(() => {
    const d: any = defaultDormitory.value;
    if (!d) {
      return '';
    }
    return (
      d.alias ||
      [d.school_area, d.building, d.room].filter(Boolean).join(' ') ||
      String(d.room_num ?? '')
    );
  });

  const hour = new Date().getHours();
  const greeting = computed(() =>
    hour < 6
      ? '夜深了'
      : hour < 12
        ? '上午好'
        : hour < 14
          ? '中午好'
          : hour < 18
            ? '下午好'
            : '晚上好'
  );

  const weekdayNames = ['周日', '周一', '周二', '周三', '周四', '周五', '周六'];
  const todayText = computed(() => {
    const d = new Date();
    return `${d.getFullYear()}年${d.getMonth() + 1}月${d.getDate()}日 ${weekdayNames[d.getDay()]}`;
  });

  /* 今日课程字段兼容多口径命名（教务 curriculum 返回结构） */
  function courseName(c: any) {
    return c?.kcmc || c?.course_name || c?.name || c?.title || '未命名课程';
  }
  function courseTime(c: any) {
    if (c?.time_text || c?.class_time_text) {
      return c.time_text || c.class_time_text;
    }
    const range = [c?.start_time, c?.end_time].filter(Boolean).join('-');
    if (range) {
      return range;
    }
    if (c?.classTime) {
      return String(c.classTime);
    }
    if (c?.slots) {
      return String(c.slots);
    }
    return '';
  }
  function courseRoom(c: any) {
    return c?.jas || c?.classroom || c?.room || c?.jsmc || '';
  }
  function courseTeacher(c: any) {
    return c?.jsxm || c?.teacher || c?.js || '';
  }
  function courseSession(c: any) {
    return c?.session || c?.period || '';
  }

  /** 当前课程索引（按时间匹配当前小时） */
  const currentCourseIndex = computed(() => {
    const now = new Date();
    const h = now.getHours();
    const idx = todayCourses.value.findIndex((c: any) => {
      const t = courseTime(c);
      const m = t.match(/(\d{1,2}):(\d{2})/);
      if (m) {
        const ch = Number(m[1]);
        return h >= ch && h < ch + 2;
      }
      return false;
    });
    return idx;
  });

  /** 成绩概览 */
  const gradeSummary = computed(() => {
    const g = gradeData.value?.grades;
    return {
      gpa: g?.pjxfjd ?? '-',
      semester: gradeData.value?.semester
        ? String(gradeData.value.semester)
        : ''
    };
  });

  /** 电费概览 */
  const powerSummary = computed(() => {
    const d = powerData.value;
    const room = defaultDormitory.value?.room_num || '';
    if (!d) {
      return {
        balance: dormitoryCount.value ? '点击查询' : '-',
        room: room ? `${room} 宿舍` : ''
      };
    }
    const bal = d.balance ?? d.latest_balance;
    return {
      balance: bal != null ? `${bal} 元` : '-',
      room: room ? `${room} 宿舍` : ''
    };
  });

  const quickEntries: {
    title: string;
    desc: string;
    icon: any;
    path: string;
    bg: string;
    color: string;
  }[] = [
    {
      title: '成绩查询',
      desc: '各学期成绩绩点',
      icon: DataAnalysis,
      path: '/user/grade',
      bg: '#ecf5ff',
      color: '#409eff'
    },
    {
      title: '课程查询',
      desc: '按周查看课表',
      icon: Calendar,
      path: '/user/schedule',
      bg: '#f0f9eb',
      color: '#67c23a'
    },
    {
      title: '今日课程',
      desc: '今天的课程安排',
      icon: Timer,
      path: '/user/today-schedule',
      bg: '#fdf6ec',
      color: '#e6a23c'
    },
    {
      title: '学籍信息',
      desc: '学籍档案详情',
      icon: Document,
      path: '/user/student-info',
      bg: '#f4f4f5',
      color: '#909399'
    },
    {
      title: '教务绑定',
      desc: '绑定/更新账号',
      icon: Link,
      path: '/user/academic-bind',
      bg: '#ecf5ff',
      color: '#409eff'
    },
    {
      title: '宿舍绑定',
      desc: '宿舍与别名',
      icon: House,
      path: '/user/dormitory-bind',
      bg: '#f0f9eb',
      color: '#67c23a'
    },
    {
      title: '电费查询',
      desc: '宿舍电费余额',
      icon: Money,
      path: '/user/power-fee',
      bg: '#fdf6ec',
      color: '#e6a23c'
    },
    {
      title: '电费统计',
      desc: '用电趋势统计',
      icon: PieChart,
      path: '/user/power-statistics',
      bg: '#f4f4f5',
      color: '#909399'
    },
    {
      title: '公告信息',
      desc: '学校通知公告',
      icon: Bell,
      path: '/user/announcements',
      bg: '#ecf5ff',
      color: '#409eff'
    },
    {
      title: 'AI 助手',
      desc: '成绩课表分析',
      icon: ChatDotRound,
      path: '/user/chat',
      bg: '#f0f9eb',
      color: '#67c23a'
    },
    {
      title: '订阅消息',
      desc: '微信订阅次数',
      icon: Connection,
      path: '/user/subscription',
      bg: '#fdf6ec',
      color: '#e6a23c'
    },
    {
      title: '推送设置',
      desc: '电费提醒设置',
      icon: Setting,
      path: '/user/push-settings',
      bg: '#f4f4f5',
      color: '#909399'
    },
    {
      title: '联系与反馈',
      desc: '提交问题反馈',
      icon: EditPen,
      path: '/user/contact',
      bg: '#ecf5ff',
      color: '#409eff'
    },
    {
      title: '个人资料',
      desc: '头像与昵称',
      icon: User,
      path: '/user/profile',
      bg: '#f0f9eb',
      color: '#67c23a'
    }
  ];

  async function load() {
    loading.value = true;
    try {
      const data: any = await getUserHome();
      user.value = data?.user ?? {};
      academic.value = data?.academic ?? null;
      dormitoryCount.value = Number(data?.dormitory_count ?? 0);
      announcements.value = data?.announcements ?? [];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }

    const settle = <T,>(p: Promise<T>) =>
      p.catch(() => undefined as T | undefined);

    // 宿舍列表、今日课程、成绩、电费：失败不阻断首页
    const [dormData, today, gradeRes, powerRes] = await Promise.all([
      settle(getDormitoryList()),
      academicBound.value
        ? settle(getTodaySchedule())
        : Promise.resolve(undefined),
      academicBound.value ? settle(getGrades()) : Promise.resolve(undefined),
      dormitoryCount.value > 0
        ? settle(getPowerStatistics())
        : Promise.resolve(undefined)
    ]);

    dormitories.value = dormData ?? [];
    if (today) {
      const list = Array.isArray(today?.todayCourses)
        ? today.todayCourses
        : Array.isArray(today?.courses)
          ? today.courses
          : [];
      todayCourses.value = list;
    }
    gradeData.value = gradeRes ?? null;
    powerData.value = powerRes ?? null;

    loading.value = false;
  }

  onMounted(load);
</script>

<style lang="scss" scoped>
  .hero-card {
    position: relative;
    overflow: hidden;
    margin-bottom: 16px;
    border: none;
    background: linear-gradient(120deg, #0e7490 0%, #409eff 50%, #36cfc9 100%);
    color: #fff;

    :deep(.el-card__body) {
      position: relative;
      z-index: 1;
      padding: 26px 28px 20px;
    }
  }

  .hero-bg {
    position: absolute;
    inset: 0;
    pointer-events: none;
  }

  .hero-blob {
    position: absolute;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, 0.18);
    background: rgba(255, 255, 255, 0.08);
  }

  .hero-blob-1 {
    width: 280px;
    height: 280px;
    top: -130px;
    right: -30px;
  }

  .hero-blob-2 {
    width: 180px;
    height: 180px;
    bottom: -100px;
    right: 220px;
  }

  .hero-inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
  }

  .hero-title {
    font-size: 24px;
    font-weight: 700;
    letter-spacing: 0.5px;
  }

  .hero-wave {
    display: inline-block;
    margin-left: 4px;
    animation: wave 2.5s ease-in-out infinite;
  }

  @keyframes wave {
    0%,
    60%,
    100% {
      transform: rotate(0deg);
    }
    70% {
      transform: rotate(18deg);
    }
    80% {
      transform: rotate(-8deg);
    }
    90% {
      transform: rotate(12deg);
    }
  }

  .hero-sub {
    margin-top: 8px;
    font-size: 13px;
    opacity: 0.95;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }

  .hero-email {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .hero-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;

    :deep(.el-button) {
      border-color: rgba(255, 255, 255, 0.6);
      color: #fff;
      background: rgba(255, 255, 255, 0.14);

      &.el-button--primary {
        background: #fff;
        color: #409eff;
        border-color: #fff;
      }
    }
  }

  .hero-metrics {
    display: flex;
    margin-top: 22px;
    padding-top: 18px;
    border-top: 1px solid rgba(255, 255, 255, 0.22);
    flex-wrap: wrap;
  }

  .hero-metric {
    display: flex;
    flex-direction: column;
    min-width: 100px;
    margin-right: 32px;

    &:last-child {
      margin-right: 0;
    }
  }

  .hero-metric-value {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.2;
  }

  .hero-metric-label {
    margin-top: 4px;
    font-size: 12px;
    opacity: 0.85;
  }

  .stat-row {
    margin-bottom: 4px;
  }

  .stat-col {
    margin-bottom: 16px;
  }

  .stat-card {
    :deep(.el-card__body) {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 18px 20px;
      min-height: 92px;
    }
  }

  .stat-icon {
    flex-shrink: 0;
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    transition: transform 0.2s ease;
  }

  .stat-card:hover .stat-icon {
    transform: scale(1.08);
  }

  .stat-main {
    flex: 1;
    min-width: 0;
  }

  .stat-value {
    font-size: 20px;
    font-weight: 700;
  }

  .stat-label {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-top: 2px;
  }

  .stat-desc {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    margin-top: 4px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .mb-col {
    margin-bottom: 16px;
  }

  .mb-card {
    margin-bottom: 16px;
  }

  .card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
  }

  .card-title {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 15px;
    font-weight: 600;
  }

  .title-bar {
    display: inline-block;
    width: 3px;
    height: 15px;
    border-radius: 2px;
    background: linear-gradient(180deg, #409eff, #36cfc9);
  }

  .course-timeline {
    display: flex;
    flex-direction: column;
    padding: 4px 0;
  }

  .timeline-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 10px 8px;
    border-radius: 8px;
    transition: background 0.2s ease;

    &.active {
      background: var(--el-fill-color-light);
    }
  }

  .timeline-marker {
    position: relative;
    width: 12px;
    display: flex;
    justify-content: center;
    flex-shrink: 0;
    align-self: stretch;
  }

  .timeline-dot {
    position: relative;
    z-index: 1;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #409eff;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #409eff;
    margin-top: 5px;
  }

  .timeline-line {
    position: absolute;
    top: 16px;
    bottom: -20px;
    width: 1px;
    background: var(--el-border-color);
  }

  .timeline-time {
    width: 90px;
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    padding-top: 3px;
  }

  .timeline-content {
    flex: 1;
    min-width: 0;
  }

  .course-name {
    font-size: 15px;
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .course-sub {
    margin-top: 5px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    display: flex;
    gap: 12px;
    flex-wrap: wrap;

    span {
      display: inline-flex;
      align-items: center;
      gap: 3px;
    }
  }

  .link-list {
    display: flex;
    flex-direction: column;
  }

  .link-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 4px;
    border-bottom: 1px dashed var(--el-border-color-lighter);
    cursor: pointer;
    min-width: 0;

    &:last-child {
      border-bottom: none;
    }

    &:hover .link-item-title {
      color: var(--el-color-primary);
    }
  }

  .link-item-title {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 14px;
  }

  .link-item-time {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .service-list {
    display: flex;
    flex-direction: column;
  }

  .service-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 4px;
    border-bottom: 1px dashed var(--el-border-color-lighter);
    cursor: pointer;
    transition: background 0.2s ease;

    &:last-child {
      border-bottom: none;
    }

    &:hover {
      background: var(--el-fill-color-lighter);

      .service-arrow {
        transform: translateX(3px);
        color: var(--el-color-primary);
      }
    }
  }

  .service-icon {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
  }

  .service-main {
    flex: 1;
    min-width: 0;
  }

  .service-label {
    font-size: 14px;
    font-weight: 600;
  }

  .service-desc {
    margin-top: 2px;
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .service-arrow {
    color: var(--el-text-color-placeholder);
    transition: all 0.2s ease;
  }

  .shortcut-col {
    margin-bottom: 12px;
  }

  .shortcut-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 18px 8px 14px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 12px;
    cursor: pointer;
    transition: all 0.25s ease;
    background: var(--el-bg-color);

    &:hover {
      border-color: var(--el-color-primary);
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(64, 158, 255, 0.16);

      .shortcut-label {
        color: var(--el-color-primary);
      }

      .shortcut-icon-wrap {
        transform: scale(1.1);
      }
    }
  }

  .shortcut-icon-wrap {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    transition: transform 0.25s ease;
  }

  .shortcut-label {
    font-size: 14px;
    font-weight: 600;
    transition: color 0.2s ease;
  }

  .shortcut-desc {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }
</style>
