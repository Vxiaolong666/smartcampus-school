<template>
  <div class="power-config-tabs">
    <el-tabs v-model="activeTab" @tab-change="handleTabChange">
      <!-- 推送配置：字段与分组参考 php/Adminq/power_config.php -->
      <el-tab-pane label="推送配置" name="config">
        <CampusForm
          :fields="fields"
          :load-api="loadConfig"
          :save-api="savePowerConfig"
        />
      </el-tab-pane>

      <!-- 推送日志：复刻 php/Adminq/power_config.php「推送日志」Tab -->
      <el-tab-pane label="推送日志" name="logs" lazy>
        <ele-page hide-footer>
          <ele-card>
            <el-row :gutter="16">
              <el-col :xs="12" :sm="6">
                <el-statistic title="成功发送" :value="logStats.success" />
              </el-col>
              <el-col :xs="12" :sm="6">
                <el-statistic title="发送失败" :value="logStats.failed" />
              </el-col>
              <el-col :xs="12" :sm="6">
                <el-statistic title="每日汇总" :value="logStats.daily" />
              </el-col>
              <el-col :xs="12" :sm="6">
                <el-statistic title="余额提醒" :value="logStats.balance" />
              </el-col>
            </el-row>
            <el-row>
              <el-col :span="24">
                <el-statistic
                  title="推送成功率"
                  :value="logStats.successRate"
                  suffix="%"
                />
              </el-col>
            </el-row>
          </ele-card>
        </ele-page>

        <CampusCrud
          :columns="logColumns"
          :fetch-list="getPushLogs"
          @loaded="handleLogsLoaded"
        >
          <template #toolbar-extra="{ reload }">
            <el-button
              type="danger"
              plain
              :loading="clearing"
              @click="handleClear(reload)"
            >
              一键清空
            </el-button>
            <span class="log-total">共 {{ logTotal }} 条记录</span>
          </template>
        </CampusCrud>
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script lang="ts" setup>
  import { ref, reactive } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusColumn, CampusField } from '@/api/campus/model';
  import {
    clearPowerPushLogs,
    getPowerConfig,
    getPushLogs,
    savePowerConfig
  } from '@/api/campus/admin-config';

  const activeTab = ref<'config' | 'logs'>('config');

  // 频率选项口径同 Adminq/power_config.php：
  // - 每日汇总仅支持每天一次
  // - 余额不足/即将耗尽额外支持“余额下降时提醒”
  // - 欠费提醒仅支持每次/每天
  const dailyFreqOptions = [{ label: '每天提醒一次', value: 'daily' }];
  const baseFreqOptions = [
    { label: '每次都提醒', value: 'always' },
    { label: '每天提醒一次', value: 'daily' }
  ];
  const balanceFreqOptions = [
    ...baseFreqOptions,
    { label: '余额下降时提醒', value: 'threshold' }
  ];

  async function templateOptions(key: string) {
    const d: any = await getPowerConfig();
    const arr = Array.isArray(d?.[key]) ? d[key] : [];
    const options = [
      { label: '请选择模板', value: '' },
      ...arr.map((t: any) => ({
        label: `${t.name ?? '未命名模板'}${
          t.template_id ? ` (${t.template_id})` : ''
        }`,
        value: t.id
      }))
    ];
    const selectedKey =
      key === 'powerFeeTemplates'
        ? 'power_fee_template_id'
        : 'power_report_template_id';
    const selectedId = d?.config?.[selectedKey];
    if (
      selectedId &&
      !options.some((o) => String(o.value) === String(selectedId))
    ) {
      options.push({ label: `当前模板 #${selectedId}`, value: selectedId });
    }
    return options;
  }

  // 字段名与 Ajax act=save_power_config 一致（power_config.php 表单）
  // 分组与顺序参考 php/Adminq/power_config.php
  const fields: CampusField[] = [
    {
      name: 'price_per_kwh',
      label: '每度电价格（元）',
      type: 'number',
      span: 12,
      sectionTitle: '电费价格设置'
    },
    {
      name: 'low_balance_threshold',
      label: '余额不足阈值（元）',
      type: 'number',
      span: 12,
      tooltip: '低于此金额触发余额不足提醒'
    },
    {
      name: 'critical_balance_threshold',
      label: '余额即将耗尽阈值（元）',
      type: 'number',
      span: 12,
      tooltip: '低于此金额触发紧急提醒'
    },
    {
      name: 'daily_summary_enabled',
      label: '每日用电汇总',
      type: 'switch',
      span: 12,
      sectionTitle: '推送功能开关'
    },
    {
      name: 'low_balance_enabled',
      label: '余额不足提醒',
      type: 'switch',
      span: 12
    },
    {
      name: 'critical_balance_enabled',
      label: '余额即将耗尽提醒',
      type: 'switch',
      span: 12
    },
    { name: 'arrears_enabled', label: '欠费提醒', type: 'switch', span: 12 },
    {
      name: 'email_push_enabled',
      label: '邮件推送',
      type: 'switch',
      span: 12,
      sectionTitle: '推送方式开关'
    },
    {
      name: 'wechat_push_enabled',
      label: '微信推送',
      type: 'switch',
      span: 12
    },
    {
      name: 'daily_summary_frequency',
      label: '每日用电汇总频率',
      type: 'select',
      span: 12,
      options: dailyFreqOptions,
      sectionTitle: '各通知类型推送频率'
    },
    {
      name: 'low_balance_frequency',
      label: '余额不足提醒频率',
      type: 'select',
      span: 12,
      options: balanceFreqOptions,
      tooltip: '余额下降时提醒需配合下方余额下降提醒阈值使用'
    },
    {
      name: 'critical_balance_frequency',
      label: '余额即将耗尽提醒频率',
      type: 'select',
      span: 12,
      options: balanceFreqOptions,
      tooltip: '余额下降时提醒需配合下方余额下降提醒阈值使用'
    },
    {
      name: 'arrears_frequency',
      label: '欠费提醒频率',
      type: 'select',
      span: 12,
      options: baseFreqOptions
    },
    {
      name: 'threshold_amount',
      label: '余额下降提醒阈值（元）',
      type: 'number',
      span: 12,
      tooltip: '余额相比上次提醒下降超过此金额时才发送提醒'
    },
    {
      name: 'usage_saving_threshold',
      label: '节能阈值（度/小时）',
      type: 'number',
      span: 12,
      tooltip: '平均每小时用电量低于此值为“节能”状态',
      sectionTitle: '用电健康度阈值'
    },
    {
      name: 'usage_normal_threshold',
      label: '正常阈值（度/小时）',
      type: 'number',
      span: 12,
      tooltip: '平均每小时用电量高于此值为“偏高”状态'
    },
    {
      name: 'power_fee_template_id',
      label: '电费提醒模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('powerFeeTemplates'),
      sectionTitle: '微信订阅消息模板'
    },
    {
      name: 'power_report_template_id',
      label: '电费报告模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('powerReportTemplates')
    },
    {
      name: 'quiet_hours_start',
      label: '服务停止开始时间',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm:ss',
      placeholder: '22:00:00',
      sectionTitle: '服务停止时段',
      tooltip: '此时段内暂停电费查询与推送'
    },
    {
      name: 'quiet_hours_end',
      label: '服务停止结束时间',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm:ss',
      placeholder: '08:00:00'
    }
  ];

  async function loadConfig() {
    const d: any = await getPowerConfig();
    return d?.config ?? {};
  }

  const logColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户',
      minWidth: 120,
      formatter: (row) => row.username || `用户 #${row.user_id ?? ''}`
    },
    {
      prop: 'dormitory',
      label: '宿舍',
      minWidth: 170,
      formatter: (row) =>
        [row.school_area, row.building, row.room || row.room_num]
          .filter(Boolean)
          .join(' ') || '-'
    },
    {
      prop: 'push_type',
      label: '推送类型',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        wechat: { label: '微信', type: 'success' },
        email: { label: '邮件', type: 'primary' }
      }
    },
    {
      prop: 'notify_type',
      label: '通知类型',
      width: 120,
      align: 'center',
      type: 'tag',
      tagMap: {
        daily_summary: { label: '每日汇总', type: 'primary' },
        balance_low: { label: '余额不足', type: 'warning' },
        balance_critical: { label: '即将耗尽', type: 'danger' },
        arrears: { label: '欠费提醒', type: 'danger' }
      }
    },
    {
      prop: 'balance',
      label: '余额',
      width: 100,
      align: 'center',
      formatter: (row) =>
        row.balance === undefined || row.balance === null || row.balance === ''
          ? '-'
          : `${row.balance}元`
    },
    {
      prop: 'status',
      label: '状态',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '已发送', type: 'success' },
        '2': { label: '发送失败', type: 'danger' },
        '0': { label: '待发送', type: 'warning' }
      }
    },
    {
      prop: 'sent_at',
      label: '发送时间',
      width: 170,
      formatter: (row) => row.sent_at || row.created_at || '-'
    },
    {
      prop: 'error_msg',
      label: '错误信息',
      minWidth: 180,
      formatter: (row) => row.error_msg || '-'
    }
  ];

  const logStats = reactive({
    success: 0,
    failed: 0,
    daily: 0,
    balance: 0,
    successRate: 0
  });
  const logTotal = ref(0);

  async function loadLogStats() {
    try {
      const d: any = await getPowerConfig();
      const s = d?.logStats ?? {};
      logStats.success = Number(s.success ?? 0);
      logStats.failed = Number(s.failed ?? 0);
      logStats.daily = Number(s.daily ?? 0);
      logStats.balance = Number(s.balance ?? 0);
      logStats.successRate = Number(s.successRate ?? 0);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  function handleTabChange(name: string | number) {
    if (name === 'logs') {
      loadLogStats();
    }
  }

  function handleLogsLoaded(res: { list: any[]; count: number }) {
    logTotal.value = res?.count ?? 0;
  }

  const clearing = ref(false);

  async function handleClear(reload?: () => void) {
    try {
      await ElMessageBox.confirm(
        '确定要清空全部电费推送日志吗？此操作不可恢复。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    clearing.value = true;
    try {
      await clearPowerPushLogs();
      EleMessage.success({ message: '电费推送日志已清空', plain: true });
      reload?.();
      loadLogStats();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      clearing.value = false;
    }
  }
</script>

<style lang="scss" scoped>
  .power-config-tabs :deep(.el-tabs__header) {
    margin: 0;
    padding: 8px 16px 0;
    background: var(--el-bg-color);
  }

  .log-total {
    margin-left: 12px;
    font-size: 13px;
    color: var(--el-text-color-secondary);
  }
</style>
