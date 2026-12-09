<template>
  <div>
    <!-- 加载中 -->
    <div v-if="loading" v-loading="true" class="feature-gate-loading"></div>

    <!-- 管理员手动维护（weihu_open 开启）：隐藏页面内容，仅放行首页（exemptMaintenance） -->
    <ele-page v-else-if="manualActive">
      <ele-card>
        <el-alert
          :type="manualAlertType"
          :closable="false"
          show-icon
          class="gate-alert"
          :title="manualTitle"
          :description="manualText"
        />
        <p v-if="contactText" class="gate-contact">
          如需帮助请联系：{{ contactText }}
        </p>
        <div class="gate-back">
          <el-button
            type="primary"
            class="ele-btn-icon"
            :loading="rechecking"
            @click="load(true)"
          >
            重新检测
          </el-button>
          <el-button @click="router.push('/user/home')">返回首页</el-button>
        </div>
      </ele-card>
    </ele-page>

    <!-- 每日例行维护：仅拦截指定教务/电费页面（与 PHP maintenanceBlockedPages 一致），
         其余页面在维护时段正常使用，不再整站展示维护页 -->
    <ele-page v-else-if="dailyActive">
      <ele-card>
        <el-alert
          type="warning"
          :closable="false"
          show-icon
          class="gate-alert gate-alert-warning"
          :title="dailyTitle"
          :description="dailyText"
        />
        <div class="gate-back">
          <el-button type="primary" @click="router.push('/user/home')">
            返回用户中心
          </el-button>
          <el-button
            class="ele-btn-icon"
            :loading="rechecking"
            @click="load(true)"
          >
            重新检测
          </el-button>
        </div>
      </ele-card>
    </ele-page>

    <!-- 功能未启用：与旧端 checkFeatureAccess 一致的锁定提示 -->
    <ele-page v-else-if="!enabled">
      <ele-card>
        <el-alert
          type="warning"
          :closable="false"
          show-icon
          class="gate-alert gate-alert-warning"
        >
          <template #title>
            <span class="gate-lock-row">
              <component :is="'IconProLockOutlined'" class="gate-lock-icon" />
              <span>{{ blockedText }}</span>
            </span>
          </template>
        </el-alert>
        <div class="gate-back">
          <el-button @click="router.push('/user/home')">返回首页</el-button>
        </div>
      </ele-card>
    </ele-page>

    <!-- 功能已启用：顶部公告（优先总公告，API 已按 follow_global 解析）+ 页面内容 -->
    <template v-else>
      <el-alert
        v-if="announcementText"
        :type="alertType"
        :closable="false"
        show-icon
        class="feature-announcement"
        :class="announcementClass"
        :title="announcementText"
      />
      <slot></slot>
    </template>
  </div>
</template>

<script lang="ts" setup>
  import { ref, computed, onMounted, onActivated } from 'vue';
  import { useRouter } from 'vue-router';
  import {
    getFeatureSettings,
    getMaintenanceWindow,
    getContactInfo,
    type FeatureSetting,
    type MaintenanceWindow
  } from '@/api/campus/user-center';

  /**
   * 页面门控：顶部公告 + 功能开关 + 维护拦截（迁移自 php/user 的
   * renderFeatureAnnouncement / checkFeatureAccess 与 funsion/maintenance_window.php）
   *
   * 拦截顺序（与旧端一致）：手动维护 > 每日例行维护 > 功能开关关闭。
   * - 手动维护：weihu_open 启用即全站拦截，仅首页放行（exemptMaintenance）；
   * - 每日维护：仅 DAILY_BLOCKED_KEYS 中的页面在时段内拦截，其余页面不受影响；
   * - 功能开关：featureKey 对应行 is_enabled=0 时隐藏页面内容并展示锁定提示。
   */
  const MANUAL_KEY = 'weihu_open';

  /** 每日维护期间禁止访问的功能标识（对应 PHP maintenanceBlockedPages 的页面） */
  const DAILY_BLOCKED_KEYS: Record<string, string> = {
    today_schedule: '本周课程',
    grade: '成绩查询',
    schedule: '课程查询',
    student_info: '学籍查询',
    academic_push: '学术推送',
    electricity: '电费查询'
  };

  const props = withDefaults(
    defineProps<{
      /** 功能标识（与 nteam_feature_settings.feature_key 一致）；留空表示仅维护拦截、不限开关与公告 */
      featureKey?: string;
      /** 配置行缺失时是否放行（AI 对话 web_ai_chat 旧端规则：未创建标识时不限制） */
      allowMissing?: boolean;
      /** 仅展示顶部公告、不按开关隐藏页面（首页 index 公告用） */
      announcementOnly?: boolean;
      /** 豁免手动维护拦截（首页用：旧端仅放行 index.php） */
      exemptMaintenance?: boolean;
    }>(),
    { featureKey: '', allowMissing: false, announcementOnly: false, exemptMaintenance: false }
  );

  const router = useRouter();
  const loading = ref(true);
  const rechecking = ref(false);
  const checkedOnce = ref(false);
  const setting = ref<FeatureSetting | null>(null);
  const manualSetting = ref<FeatureSetting | null>(null);
  const manualActive = ref(false);
  const dailyActive = ref(false);
  const dailyWindow = ref<MaintenanceWindow>({ start: '23:00', end: '06:00' });
  const loadFailed = ref(false);
  const contactText = ref('');

  /** HH:MM 转当日分钟数 */
  function toMinutes(hhmm: string) {
    const [h, m] = String(hhmm || '').split(':');
    return (parseInt(h || '0', 10) || 0) * 60 + (parseInt(m || '0', 10) || 0);
  }

  /** 当前是否处于时段内（与 PHP isInMaintenanceWindow 一致，支持跨天，起止相同视为未启用） */
  function inWindow(start: string, end: string) {
    const startMin = toMinutes(start);
    const endMin = toMinutes(end);
    if (startMin === endMin) return false;
    const now = new Date();
    const nowMin = now.getHours() * 60 + now.getMinutes();
    if (startMin < endMin) return nowMin >= startMin && nowMin < endMin;
    return nowMin >= startMin || nowMin < endMin;
  }

  /** 公告类型转 el-alert 类型（danger → error，其余非法值按 info） */
  function toAlertType(t: unknown): 'info' | 'success' | 'warning' | 'error' {
    if (t === 'danger') return 'error';
    if (t === 'success' || t === 'warning' || t === 'info') return t;
    return 'info';
  }

  const enabled = computed(() => {
    // 仅公告模式（首页）或无功能标识（仅维护拦截）：不按开关隐藏页面
    if (props.announcementOnly || !props.featureKey) return true;
    if (loadFailed.value) {
      return true; // 接口异常时放行，避免误锁全部功能（旧端接口层另有拦截）
    }
    if (!setting.value) {
      return props.allowMissing;
    }
    return Number(setting.value.is_enabled) === 1;
  });

  const announcementText = computed(() => {
    const text = setting.value?.announcement ?? '';
    return typeof text === 'string' ? text.trim() : '';
  });

  const alertType = computed(() => toAlertType(setting.value?.announcement_type));

  /** 顶部公告类型样式类（warning 等四类均有兜底样式，见下方 scoped 样式） */
  const announcementClass = computed(() => `feature-announcement--${alertType.value}`);

  const blockedText = computed(() => {
    if (announcementText.value) {
      return announcementText.value;
    }
    const name = setting.value?.feature_name || '该功能';
    return `${name}暂未开放，请稍后再试`;
  });

  /** 手动维护提示：标题取功能名称，公告内容/类型取 weihu_open 配置（API 已解析总公告） */
  const manualTitle = computed(
    () => manualSetting.value?.feature_name?.trim() || '系统维护'
  );
  const manualAlertType = computed(() =>
    toAlertType(manualSetting.value?.announcement_type)
  );
  const manualText = computed(() => {
    const text = manualSetting.value?.announcement ?? '';
    const trimmed = typeof text === 'string' ? text.trim() : '';
    return trimmed || '管理员已开启维护模式，网站功能暂时无法使用，请稍后再试，维护完成后将自动恢复。';
  });

  /** 每日维护提示：页面名优先取功能名称，其次取旧端口径的内置名称 */
  const dailyName = computed(
    () =>
      setting.value?.feature_name?.trim() ||
      DAILY_BLOCKED_KEYS[props.featureKey] ||
      '该功能'
  );
  const dailyTitle = computed(() => `${dailyName.value}暂不可用`);
  const dailyText = computed(() => {
    const { start, end } = dailyWindow.value;
    const crossDay = toMinutes(start) > toMinutes(end);
    const windowText = crossDay ? `每日 ${start} - 次日 ${end}` : `每日 ${start} - ${end}`;
    const now = new Date();
    const nowText = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    return `受学校教务系统每日例行维护影响，该功能在维护时段内暂停访问。维护时段：${windowText}；当前时间：${nowText}。维护结束后自动恢复，其他功能不受影响。`;
  });

  /** 拉取联系方式拼成维护页联系文案（与 PHP renderManualMaintenanceBlocked 的 contacts 一致） */
  async function loadContactText() {
    const info = await getContactInfo();
    const parts: string[] = [];
    if (info?.email) parts.push(`邮箱：${info.email}`);
    if (info?.phone) parts.push(`电话：${info.phone}`);
    if (info?.qq) parts.push(`QQ：${info.qq}`);
    contactText.value = parts.join('　');
  }

  /**
   * 加载并判定门控状态
   * @param force 维护页「重新检测」时强制刷新短缓存；页面进入/激活时走缓存（接口层 TTL）
   */
  async function load(force = false) {
    if (force) rechecking.value = true;
    try {
      const map = await getFeatureSettings(force);
      setting.value = props.featureKey ? (map[props.featureKey] ?? null) : null;
      manualSetting.value = map[MANUAL_KEY] ?? null;
      loadFailed.value = false;

      // 手动维护：开关明确开启才拦截；首页豁免。接口异常读不到配置时不误判（与旧端一致）
      manualActive.value =
        !props.exemptMaintenance &&
        !!manualSetting.value &&
        Number(manualSetting.value.is_enabled) === 1;

      // 每日维护：仅指定页面在时段内拦截（时段未取到时接口层已兜底默认 23:00~06:00）
      const isDailyBlockedPage =
        !!props.featureKey && props.featureKey in DAILY_BLOCKED_KEYS;
      if (isDailyBlockedPage && !manualActive.value) {
        dailyWindow.value = await getMaintenanceWindow(force);
        dailyActive.value = inWindow(dailyWindow.value.start, dailyWindow.value.end);
      } else {
        dailyActive.value = false;
      }

      // 手动维护时补拉联系方式（仅维护状态下需要）
      if (manualActive.value && !contactText.value) {
        loadContactText();
      }
    } catch {
      loadFailed.value = true;
      manualActive.value = false;
      dailyActive.value = false;
    } finally {
      loading.value = false;
      rechecking.value = false;
      checkedOnce.value = true;
    }
  }

  onMounted(() => load(false));

  // 页面被 keep-alive 缓存时，重新激活需复检：管理员刚开启维护时返回本页即可自动隐藏
  onActivated(() => {
    if (checkedOnce.value) load(false);
  });
</script>

<style lang="scss" scoped>
  .feature-gate-loading {
    min-height: 180px;
  }

  .feature-announcement {
    margin: 16px 16px 0;
  }

  /*
   * 公告类型样式兜底：el-alert 自带 warning 等类型样式，但个别主题/按需引入场景下
   * warning（警告黄）可能缺失而与 info 无区分。这里按类型显式补齐背景/文字色
   * （全部取 --el-color-* 变量，深色模式自动适配），四类行为一致。
   */
  :deep(.feature-announcement--info.el-alert),
  :deep(.gate-alert.el-alert--info) {
    background-color: var(--el-color-info-light-8);
  }

  :deep(.feature-announcement--warning),
  :deep(.gate-alert-warning.el-alert) {
    background-color: var(--el-color-warning-light-8);
  }

  :deep(.feature-announcement--success.el-alert) {
    background-color: var(--el-color-success-light-8);
  }

  :deep(.feature-announcement--error.el-alert) {
    background-color: var(--el-color-danger-light-8);
  }

  .gate-contact {
    margin: 16px 0 0;
    color: var(--el-text-color-secondary);
    font-size: 13px;
  }

  .gate-lock-row {
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }

  .gate-lock-icon {
    font-size: 16px;
    flex-shrink: 0;
  }

  .gate-back {
    margin-top: 16px;
    display: flex;
    gap: 12px;
  }
</style>
