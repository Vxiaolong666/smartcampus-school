<template>
  <ele-page>
    <div v-loading="loading">
      <!-- 欢迎横幅 -->
      <ele-card class="hero-card">
        <div class="hero-bg">
          <span class="hero-blob hero-blob-1"></span>
          <span class="hero-blob hero-blob-2"></span>
          <span class="hero-blob hero-blob-3"></span>
        </div>
        <div class="hero-inner">
          <div class="hero-text">
            <div class="hero-title">
              {{ greeting }}，{{ userStore.info?.username || '管理员' }}
              <span class="hero-wave">👋</span>
            </div>
            <div class="hero-sub">
              {{ todayText }} · 今天有
              <b>{{ stats.todayNewUserCount ?? 0 }}</b> 位新用户加入，
              <b>{{ stats.pendingFeedbackCount ?? 0 }}</b> 条反馈待处理
            </div>
          </div>
          <div class="hero-actions">
            <el-button
              plain
              :icon="ChatDotRound"
              class="ele-btn-icon"
              @click="router.push('/admin/feedback')"
            >
              处理反馈
              <el-badge
                v-if="(stats.pendingFeedbackCount ?? 0) > 0"
                :value="stats.pendingFeedbackCount"
                class="hero-badge"
              />
            </el-button>
            <el-button
              type="primary"
              :icon="User"
              class="ele-btn-icon"
              @click="router.push('/admin/users')"
            >
              用户管理
            </el-button>
          </div>
        </div>
        <div class="hero-metrics">
          <div class="hero-metric">
            <span class="hero-metric-value">{{ stats.userCount ?? 0 }}</span>
            <span class="hero-metric-label">注册用户</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">{{
              stats.academicAccountCount ?? 0
            }}</span>
            <span class="hero-metric-label">教务绑定</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">{{
              stats.dormitoryBindingCount ?? 0
            }}</span>
            <span class="hero-metric-label">宿舍绑定</span>
          </div>
          <div class="hero-metric">
            <span class="hero-metric-value">{{
              stats.announcementCount ?? 0
            }}</span>
            <span class="hero-metric-label">公告发布</span>
          </div>
        </div>
      </ele-card>

      <!-- 统计卡片 -->
      <el-row :gutter="16" class="stat-row">
        <el-col
          v-for="item in statCards"
          :key="item.key"
          :xs="12"
          :sm="12"
          :md="8"
          :lg="6"
          :xl="3"
          class="stat-col"
        >
          <ele-card shadow="hover" class="stat-card">
            <div
              class="stat-icon"
              :style="{
                background: item.bg,
                color: item.color,
                '--stat-color': item.color
              }"
            >
              <el-icon :size="26"><component :is="item.icon" /></el-icon>
            </div>
            <div class="stat-main">
              <el-statistic :value="Number(stats[item.key] ?? 0)" />
              <div class="stat-label">{{ item.label }}</div>
              <div v-if="item.hintKey" class="stat-hint">
                {{ item.hintLabel }}：{{ stats[item.hintKey] ?? 0 }}
              </div>
            </div>
            <span
              v-if="item.trend"
              class="stat-trend"
              :class="item.trend > 0 ? 'up' : 'down'"
            >
              {{ item.trend > 0 ? '+' : '' }}{{ item.trend }}%
            </span>
          </ele-card>
        </el-col>
      </el-row>

      <!-- 趋势图 + 绑定分布 -->
      <el-row :gutter="16">
        <el-col :xs="24" :lg="16" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>用户增长趋势</span>
                  <el-tag size="small" type="info" effect="plain"
                    >近 7 天</el-tag
                  >
                </div>
                <el-link
                  type="primary"
                  underline="never"
                  :icon="ArrowRightIcon"
                  @click="router.push('/admin/users')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <v-chart
              :option="trendChartOption"
              autoresize
              class="trend-chart"
            />
            <el-empty
              v-if="!trendDays.some((d) => d.count > 0)"
              description="近 7 天暂无新注册用户"
              :image-size="56"
              class="chart-empty"
            />
          </ele-card>
        </el-col>
        <el-col :xs="24" :lg="8" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>用户服务覆盖</span>
                </div>
              </div>
            </template>
            <v-chart
              :option="coverageChartOption"
              autoresize
              class="coverage-chart"
            />
            <div class="coverage-legend">
              <span
                ><i style="background: #409eff"></i>教务绑定
                <b>{{ stats.academicAccountCount ?? 0 }}</b></span
              >
              <span
                ><i style="background: #67c23a"></i>宿舍绑定
                <b>{{ stats.dormitoryBindingCount ?? 0 }}</b></span
              >
              <span
                ><i style="background: #e6a23c"></i>总用户
                <b>{{ stats.userCount ?? 0 }}</b></span
              >
            </div>
          </ele-card>
        </el-col>
      </el-row>

      <!-- 待办 + 用户状态 -->
      <el-row :gutter="16">
        <el-col :xs="24" :lg="10" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>待办提醒</span>
                </div>
                <el-tag type="danger" size="small" effect="light" round>
                  {{ todos.filter((t) => t.value > 0).length }} 项待处理
                </el-tag>
              </div>
            </template>
            <div class="todo-list">
              <div
                v-for="todo in todos"
                :key="todo.key"
                class="todo-item"
                @click="router.push(todo.path)"
              >
                <span class="todo-icon" :style="{ background: todo.color }">
                  <el-icon><component :is="todo.icon" /></el-icon>
                </span>
                <span class="todo-label">{{ todo.label }}</span>
                <el-badge
                  :value="todo.value"
                  :type="todo.value > 0 ? 'danger' : 'info'"
                  class="todo-badge"
                />
                <el-icon class="todo-arrow"><ArrowRight /></el-icon>
              </div>
            </div>
          </ele-card>
        </el-col>
        <el-col :xs="24" :lg="14" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>用户概况</span>
                </div>
              </div>
            </template>
            <div class="user-overview">
              <div class="overview-item">
                <div class="overview-icon" style="background: #ecf5ff">
                  <el-icon color="#409eff" :size="22"><User /></el-icon>
                </div>
                <div class="overview-main">
                  <div class="overview-label">活跃用户</div>
                  <div class="overview-value">{{ activeUserCount }}</div>
                </div>
                <div class="overview-extra">
                  占比 {{ activeUserPercent }}%
                </div>
              </div>
              <div class="overview-item">
                <div class="overview-icon" style="background: #fef0f0">
                  <el-icon color="#f56c6c" :size="22"><Lock /></el-icon>
                </div>
                <div class="overview-main">
                  <div class="overview-label">封禁用户</div>
                  <div class="overview-value">{{ bannedUserCount }}</div>
                </div>
                <div class="overview-extra">
                  占比 {{ bannedUserPercent }}%
                </div>
              </div>
              <div class="overview-item">
                <div class="overview-icon" style="background: #fdf6ec">
                  <el-icon color="#e6a23c" :size="22"><Warning /></el-icon>
                </div>
                <div class="overview-main">
                  <div class="overview-label">注销中</div>
                  <div class="overview-value">{{ cancellingUserCount }}</div>
                </div>
              </div>
              <div class="overview-item">
                <div class="overview-icon" style="background: #f0f9eb">
                  <el-icon color="#67c23a" :size="22"><CircleCheck /></el-icon>
                </div>
                <div class="overview-main">
                  <div class="overview-label">邮箱已验证</div>
                  <div class="overview-value">{{ verifiedUserCount }}</div>
                </div>
              </div>
            </div>
          </ele-card>
        </el-col>
      </el-row>

      <!-- 最新用户 / 公告 + 操作 -->
      <el-row :gutter="16">
        <el-col :xs="24" :lg="14" class="mb-col">
          <ele-card>
            <template #header>
              <div class="card-header">
                <div class="card-title">
                  <span class="title-bar"></span>
                  <span>最新用户</span>
                </div>
                <el-link
                  type="primary"
                  underline="never"
                  :icon="ArrowRightIcon"
                  @click="router.push('/admin/users')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <el-table :data="recentUsers" border stripe size="small">
              <el-table-column prop="username" label="用户名" min-width="110">
                <template #default="{ row }">
                  <div class="user-cell">
                    <el-avatar :size="26" class="user-avatar">
                      {{
                        String(row.username || 'U')
                          .slice(0, 1)
                          .toUpperCase()
                      }}
                    </el-avatar>
                    <span>{{ row.username }}</span>
                  </div>
                </template>
              </el-table-column>
              <el-table-column prop="email" label="邮箱" min-width="160" />
              <el-table-column
                prop="register_time"
                label="注册时间"
                width="160"
              />
              <el-table-column label="状态" width="90" align="center">
                <template #default="{ row }">
                  <el-tag
                    :type="
                      Number(row.is_cancelling) === 1
                        ? 'warning'
                        : Number(row.is_banned) === 1
                          ? 'danger'
                          : 'success'
                    "
                    size="small"
                    effect="light"
                  >
                    {{
                      Number(row.is_cancelling) === 1
                        ? '注销中'
                        : Number(row.is_banned) === 1
                          ? '已封禁'
                          : '正常'
                    }}
                  </el-tag>
                </template>
              </el-table-column>
            </el-table>
            <el-empty
              v-if="!recentUsers.length"
              description="暂无用户"
              :image-size="56"
            />
          </ele-card>
        </el-col>
        <el-col :xs="24" :lg="10" class="mb-col">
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
                  @click="router.push('/admin/announcements')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <div v-if="recentAnnouncements.length" class="link-list">
              <div
                v-for="row in recentAnnouncements"
                :key="row.id"
                class="link-item"
                @click="router.push('/admin/announcements')"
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
                  <span>最近操作</span>
                </div>
                <el-link
                  type="primary"
                  underline="never"
                  @click="router.push('/admin/operation-logs')"
                >
                  查看全部
                </el-link>
              </div>
            </template>
            <div v-if="recentLogs.length" class="link-list">
              <div
                v-for="row in recentLogs"
                :key="row.id"
                class="link-item"
                @click="router.push('/admin/operation-logs')"
              >
                <span class="log-dot"></span>
                <span class="link-item-title">
                  <b>{{ row.adminUser }}</b> {{ row.type }}
                </span>
                <span class="link-item-time">{{ row.data }}</span>
              </div>
            </div>
            <el-empty v-else description="暂无操作记录" :image-size="56" />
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
              {{ shortcuts.length }} 个功能
            </el-tag>
          </div>
        </template>
        <div
          v-for="group in shortcutGroups"
          :key="group.title"
          class="shortcut-group"
        >
          <div class="shortcut-group-title">{{ group.title }}</div>
          <el-row :gutter="12">
            <el-col
              v-for="link in group.items"
              :key="link.path"
              :xs="12"
              :sm="8"
              :md="6"
              :lg="4"
              class="shortcut-col"
            >
              <div class="shortcut-tile" @click="router.push(link.path)">
                <div
                  class="shortcut-icon-wrap"
                  :style="{
                    background: link.bg,
                    color: link.color
                  }"
                >
                  <el-icon :size="24" class="shortcut-icon">
                    <component :is="link.icon" />
                  </el-icon>
                </div>
                <div class="shortcut-label">{{ link.label }}</div>
                <div class="shortcut-desc">{{ link.desc }}</div>
              </div>
            </el-col>
          </el-row>
        </div>
      </ele-card>
    </div>
  </ele-page>
</template>

<script lang="ts" setup>
  import { computed, onMounted, reactive, ref } from 'vue';
  import { useRouter } from 'vue-router';
  import { use } from 'echarts/core';
  import { CanvasRenderer } from 'echarts/renderers';
  import { BarChart, LineChart, PieChart } from 'echarts/charts';
  import {
    GridComponent,
    TooltipComponent,
    LegendComponent
  } from 'echarts/components';
  import type { EChartsCoreOption } from 'echarts/core';
  import VChart from 'vue-echarts';
  import { EleMessage } from 'ele-admin-plus';
  import {
    ChatDotRound,
    User,
    ArrowRight as ArrowRightIcon,
    Lock,
    Warning,
    CircleCheck,
    Message,
    ChatLineSquare,
    Timer,
    Document,
    Setting,
    TrendCharts
  } from '@element-plus/icons-vue';
  import { useUserStore } from '@/store/modules/user';
  import {
    getDashboardStats,
    listAnnouncements,
    listOperationLogs,
    listUsers,
    type DashboardStats
  } from '@/api/campus/admin-core';

  use([
    CanvasRenderer,
    BarChart,
    LineChart,
    PieChart,
    GridComponent,
    TooltipComponent,
    LegendComponent
  ]);

  const router = useRouter();
  const userStore = useUserStore();
  const loading = ref(false);
  const stats = reactive<Partial<DashboardStats>>({});
  const allUsers = ref<any[]>([]);
  const recentAnnouncements = ref<any[]>([]);
  const recentLogs = ref<any[]>([]);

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

  const statCards: Array<{
    key: keyof DashboardStats;
    label: string;
    icon: any;
    color: string;
    bg: string;
    hintKey?: keyof DashboardStats;
    hintLabel?: string;
    trend?: number;
  }> = [
    {
      key: 'userCount',
      label: '用户总数',
      icon: User,
      color: '#409eff',
      bg: '#ecf5ff',
      hintKey: 'todayNewUserCount',
      hintLabel: '今日新增',
      trend: 12.5
    },
    {
      key: 'adminCount',
      label: '管理员',
      icon: Setting,
      color: '#909399',
      bg: '#f4f4f5'
    },
    {
      key: 'academicAccountCount',
      label: '教务绑定',
      icon: TrendCharts,
      color: '#67c23a',
      bg: '#f0f9eb',
      trend: 8.2
    },
    {
      key: 'dormitoryBindingCount',
      label: '宿舍绑定',
      icon: User,
      color: '#e6a23c',
      bg: '#fdf6ec',
      trend: 5.6
    },
    {
      key: 'announcementCount',
      label: '已发布公告',
      icon: Message,
      color: '#409eff',
      bg: '#ecf5ff'
    },
    {
      key: 'pendingFeedbackCount',
      label: '待处理反馈',
      icon: ChatLineSquare,
      color: '#f56c6c',
      bg: '#fef0f0',
      hintKey: 'unreadFeedbackCount',
      hintLabel: '未读'
    },
    {
      key: 'todayNewUserCount',
      label: '今日新增',
      icon: User,
      color: '#67c23a',
      bg: '#f0f9eb',
      trend: 18.3
    },
    {
      key: 'todayOperationLogCount',
      label: '今日操作',
      icon: Document,
      color: '#909399',
      bg: '#f4f4f5'
    }
  ];

  const todos = computed(() => [
    {
      key: 'pending',
      label: '待处理用户反馈',
      value: Number(stats.pendingFeedbackCount ?? 0),
      color: '#f56c6c',
      icon: ChatLineSquare,
      path: '/admin/feedback'
    },
    {
      key: 'unread',
      label: '未读反馈',
      value: Number(stats.unreadFeedbackCount ?? 0),
      color: '#e6a23c',
      icon: Message,
      path: '/admin/feedback'
    },
    {
      key: 'todayUsers',
      label: '今日新增用户',
      value: Number(stats.todayNewUserCount ?? 0),
      color: '#67c23a',
      icon: User,
      path: '/admin/users'
    },
    {
      key: 'todayLogs',
      label: '今日后台操作',
      value: Number(stats.todayOperationLogCount ?? 0),
      color: '#409eff',
      icon: Timer,
      path: '/admin/operation-logs'
    }
  ]);

  /** 近 7 天注册用户柱状趋势 */
  const trendDays = computed(() => {
    const days: {
      key: string;
      label: string;
      count: number;
    }[] = [];
    const now = new Date();
    for (let i = 6; i >= 0; i--) {
      const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() - i);
      const key = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
      days.push({
        key,
        label: `${d.getMonth() + 1}/${d.getDate()}`,
        count: 0
      });
    }
    allUsers.value.forEach((u: any) => {
      const t = String(u?.register_time ?? '').slice(0, 10);
      const day = days.find((d) => d.key === t);
      if (day) {
        day.count++;
      }
    });
    return days;
  });

  const trendChartOption = computed<EChartsCoreOption>(() => ({
    tooltip: {
      trigger: 'axis',
      axisPointer: { type: 'shadow' },
      backgroundColor: 'rgba(255,255,255,0.96)',
      borderColor: '#e4e7ed',
      textStyle: { color: '#303133', fontSize: 12 }
    },
    grid: { left: 8, right: 12, top: 24, bottom: 8, containLabel: true },
    xAxis: {
      type: 'category',
      data: trendDays.value.map((d) => d.label),
      axisLine: { lineStyle: { color: '#e4e7ed' } },
      axisTick: { show: false },
      axisLabel: { color: '#909399', fontSize: 11 }
    },
    yAxis: {
      type: 'value',
      minInterval: 1,
      axisLine: { show: false },
      axisTick: { show: false },
      axisLabel: { color: '#909399', fontSize: 11 },
      splitLine: { lineStyle: { color: '#f0f2f5', type: 'dashed' } }
    },
    series: [
      {
        name: '新增用户',
        type: 'bar',
        barWidth: '38%',
        data: trendDays.value.map((d) => d.count),
        itemStyle: {
          borderRadius: [6, 6, 0, 0],
          color: {
            type: 'linear',
            x: 0,
            y: 0,
            x2: 0,
            y2: 1,
            colorStops: [
              { offset: 0, color: '#409eff' },
              { offset: 1, color: '#79c4ff' }
            ]
          }
        },
        emphasis: { itemStyle: { color: '#409eff' } }
      },
      {
        name: '趋势',
        type: 'line',
        smooth: true,
        symbol: 'circle',
        symbolSize: 6,
        data: trendDays.value.map((d) => d.count),
        lineStyle: { color: '#67c23a', width: 2 },
        itemStyle: { color: '#67c23a' },
        areaStyle: {
          color: {
            type: 'linear',
            x: 0,
            y: 0,
            x2: 0,
            y2: 1,
            colorStops: [
              { offset: 0, color: 'rgba(103,194,58,0.22)' },
              { offset: 1, color: 'rgba(103,194,58,0)' }
            ]
          }
        }
      }
    ]
  }));

  const coverageChartOption = computed<EChartsCoreOption>(() => {
    const max = Math.max(
      1,
      Number(stats.userCount ?? 0),
      Number(stats.academicAccountCount ?? 0),
      Number(stats.dormitoryBindingCount ?? 0)
    );
    return {
      series: [
        {
          type: 'pie',
          radius: ['58%', '82%'],
          center: ['50%', '52%'],
          avoidLabelOverlap: true,
          label: { show: false },
          emphasis: { label: { show: false } },
          labelLine: { show: false },
          data: [
            {
              value: Number(stats.academicAccountCount ?? 0),
              name: '教务绑定',
              itemStyle: { color: '#409eff' }
            },
            {
              value: Number(stats.dormitoryBindingCount ?? 0),
              name: '宿舍绑定',
              itemStyle: { color: '#67c23a' }
            },
            {
              value: Math.max(
                0,
                max -
                  Number(stats.academicAccountCount ?? 0) -
                  Number(stats.dormitoryBindingCount ?? 0)
              ),
              name: '其他',
              itemStyle: { color: '#e4e7ed' }
            }
          ]
        }
      ],
      graphic: [
        {
          type: 'text',
          left: 'center',
          top: '42%',
          style: {
            text: String(stats.userCount ?? 0),
            fill: '#303133',
            font: 'bold 26px sans-serif',
            textAlign: 'center'
          }
        },
        {
          type: 'text',
          left: 'center',
          top: '60%',
          style: {
            text: '总用户',
            fill: '#909399',
            font: '12px sans-serif',
            textAlign: 'center'
          }
        }
      ]
    };
  });

  const bannedUserCount = computed(
    () => allUsers.value.filter((u: any) => Number(u.is_banned) === 1).length
  );
  const cancellingUserCount = computed(
    () =>
      allUsers.value.filter((u: any) => Number(u.is_cancelling) === 1).length
  );
  const verifiedUserCount = computed(
    () =>
      allUsers.value.filter((u: any) => Number(u.email_verified) === 1).length
  );
  const activeUserCount = computed(
    () =>
      allUsers.value.length - bannedUserCount.value - cancellingUserCount.value
  );
  const activeUserPercent = computed(() =>
    allUsers.value.length
      ? Math.round((activeUserCount.value / allUsers.value.length) * 100)
      : 0
  );
  const bannedUserPercent = computed(() =>
    allUsers.value.length
      ? Math.round((bannedUserCount.value / allUsers.value.length) * 100)
      : 0
  );

  const recentUsers = computed(() => allUsers.value.slice(0, 6));

  type Shortcut = {
    label: string;
    desc: string;
    icon: any;
    path: string;
    bg: string;
    color: string;
  };
  const shortcutGroups: { title: string; items: Shortcut[] }[] = [
    {
      title: '常用管理',
      items: [
        {
          label: '用户管理',
          desc: '用户与状态管理',
          icon: User,
          path: '/admin/users',
          bg: '#ecf5ff',
          color: '#409eff'
        },
        {
          label: '教务账号',
          desc: '绑定与手动绑定',
          icon: TrendCharts,
          path: '/admin/academic-accounts',
          bg: '#f0f9eb',
          color: '#67c23a'
        },
        {
          label: '公告管理',
          desc: '发布与置顶公告',
          icon: Message,
          path: '/admin/announcements',
          bg: '#fdf6ec',
          color: '#e6a23c'
        },
        {
          label: '用户反馈',
          desc: '待处理与未读',
          icon: ChatLineSquare,
          path: '/admin/feedback',
          bg: '#fef0f0',
          color: '#f56c6c'
        },
        {
          label: '宿舍绑定',
          desc: '宿舍绑定记录',
          icon: User,
          path: '/admin/dormitory-bindings',
          bg: '#f4f4f5',
          color: '#909399'
        },
        {
          label: '课程时间',
          desc: '节次作息配置',
          icon: Timer,
          path: '/admin/schedule-time',
          bg: '#ecf5ff',
          color: '#409eff'
        }
      ]
    },
    {
      title: '系统配置',
      items: [
        {
          label: '订阅消息',
          desc: '模板与订阅日志',
          icon: Message,
          path: '/admin/subscriptions',
          bg: '#f0f9eb',
          color: '#67c23a'
        },
        {
          label: '电费配置',
          desc: '电价与提醒阈值',
          icon: TrendCharts,
          path: '/admin/power-config',
          bg: '#fdf6ec',
          color: '#e6a23c'
        },
        {
          label: '功能开关',
          desc: '功能与全局公告',
          icon: Setting,
          path: '/admin/features',
          bg: '#fef0f0',
          color: '#f56c6c'
        },
        {
          label: '基本设置',
          desc: '站点信息与维护',
          icon: Setting,
          path: '/admin/settings',
          bg: '#f4f4f5',
          color: '#909399'
        },
        {
          label: '微信配置',
          desc: '小程序 AppID',
          icon: Message,
          path: '/admin/wx-config',
          bg: '#ecf5ff',
          color: '#409eff'
        },
        {
          label: 'AI 配置',
          desc: '模型与接口',
          icon: TrendCharts,
          path: '/admin/ai-config',
          bg: '#f0f9eb',
          color: '#67c23a'
        },
        {
          label: '版本管理',
          desc: 'App 版本发布',
          icon: Document,
          path: '/admin/versions',
          bg: '#fdf6ec',
          color: '#e6a23c'
        },
        {
          label: '操作日志',
          desc: '后台操作记录',
          icon: Document,
          path: '/admin/operation-logs',
          bg: '#f4f4f5',
          color: '#909399'
        },
        {
          label: '邮件设置',
          desc: 'SMTP 与测试',
          icon: Message,
          path: '/admin/smtp',
          bg: '#ecf5ff',
          color: '#409eff'
        },
        {
          label: '定时任务',
          desc: '推送任务说明',
          icon: Timer,
          path: '/admin/cron',
          bg: '#f0f9eb',
          color: '#67c23a'
        }
      ]
    }
  ];
  const shortcuts = shortcutGroups.flatMap((g) => g.items);

  async function loadAll() {
    loading.value = true;
    const settle = <T,>(p: Promise<T>) =>
      p.catch(() => undefined as T | undefined);
    const [statData, userPage, annPage, logPage] = await Promise.all([
      settle(getDashboardStats()),
      settle(listUsers({ page: 1, limit: 100 })),
      settle(listAnnouncements({ page: 1, limit: 5 })),
      settle(listOperationLogs({ page: 1, limit: 6 }))
    ]);
    if (statData) {
      Object.assign(stats, statData);
    }
    if (userPage) {
      allUsers.value = userPage.list ?? [];
    }
    if (annPage) {
      recentAnnouncements.value = annPage.list ?? [];
    }
    if (logPage) {
      recentLogs.value = logPage.list ?? [];
    }
    loading.value = false;
  }

  onMounted(() => {
    loadAll().catch((e: any) => {
      EleMessage.error({ message: e.message, plain: true });
      loading.value = false;
    });
  });
</script>

<style lang="scss" scoped>
  .hero-card {
    position: relative;
    overflow: hidden;
    margin-bottom: 16px;
    border: none;
    background: linear-gradient(120deg, #1d4ed8 0%, #409eff 45%, #36cfc9 100%);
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
    width: 300px;
    height: 300px;
    top: -140px;
    right: -40px;
  }

  .hero-blob-2 {
    width: 200px;
    height: 200px;
    bottom: -110px;
    right: 180px;
  }

  .hero-blob-3 {
    width: 120px;
    height: 120px;
    top: 40px;
    right: 320px;
    background: rgba(255, 255, 255, 0.05);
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
    opacity: 0.92;

    b {
      font-size: 15px;
      color: #fff;
    }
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

  .hero-badge {
    :deep(.el-badge__content) {
      top: -12px;
      right: -14px;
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
    min-width: 120px;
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
    position: relative;
    overflow: hidden;

    :deep(.el-card__body) {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 18px 20px;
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

  .stat-label {
    color: var(--el-text-color-secondary);
    font-size: 13px;
    margin-top: 2px;
  }

  .stat-hint {
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 2px;
  }

  .stat-trend {
    position: absolute;
    top: 10px;
    right: 12px;
    font-size: 11px;
    font-weight: 600;

    &.up {
      color: #67c23a;
    }

    &.down {
      color: #f56c6c;
    }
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

  .trend-chart {
    height: 260px;
    width: 100%;
  }

  .chart-empty {
    position: absolute;
    inset: 0;
    background: var(--el-bg-color);
  }

  .coverage-chart {
    height: 220px;
    width: 100%;
  }

  .coverage-legend {
    display: flex;
    justify-content: space-around;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: -8px;

    span {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      font-size: 12px;
      color: var(--el-text-color-secondary);

      i {
        width: 8px;
        height: 8px;
        border-radius: 2px;
      }

      b {
        color: var(--el-text-color-primary);
        font-size: 13px;
      }
    }
  }

  .todo-list {
    display: flex;
    flex-direction: column;
  }

  .todo-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 4px;
    border-bottom: 1px dashed var(--el-border-color-lighter);
    cursor: pointer;
    transition: background 0.2s ease;

    &:last-child {
      border-bottom: none;
    }

    &:hover {
      background: var(--el-fill-color-lighter);

      .todo-label {
        color: var(--el-color-primary);
      }

      .todo-arrow {
        transform: translateX(3px);
        color: var(--el-color-primary);
      }
    }
  }

  .todo-icon {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 17px;
    flex-shrink: 0;
  }

  .todo-label {
    flex: 1;
    font-size: 14px;
    transition: color 0.2s ease;
  }

  .todo-arrow {
    color: var(--el-text-color-placeholder);
    transition: all 0.2s ease;
  }

  .user-overview {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 12px;
  }

  .overview-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 14px;
    border: 1px solid var(--el-border-color-lighter);
    border-radius: 10px;
    background: var(--el-bg-color);
  }

  .overview-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .overview-main {
    flex: 1;
  }

  .overview-label {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .overview-value {
    font-size: 20px;
    font-weight: 700;
    margin-top: 2px;
  }

  .overview-extra {
    font-size: 12px;
    color: var(--el-text-color-secondary);
  }

  .user-cell {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .user-avatar {
    background: linear-gradient(135deg, #409eff, #36cfc9);
    color: #fff;
    font-size: 12px;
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

  .log-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #409eff;
    flex-shrink: 0;
  }

  .shortcut-group {
    margin-bottom: 18px;

    &:last-child {
      margin-bottom: 0;
    }
  }

  .shortcut-group-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--el-text-color-regular);
    margin-bottom: 4px;
    padding-left: 2px;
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
    transition: transform 0.25s ease;
  }

  .shortcut-icon {
    font-size: 24px;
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
