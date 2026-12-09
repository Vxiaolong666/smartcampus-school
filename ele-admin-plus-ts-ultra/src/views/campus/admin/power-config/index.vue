<template>
  <CampusForm
    :fields="fields"
    :load-api="loadConfig"
    :save-api="savePowerConfig"
  >
    <template #actions>
      <el-button type="danger" plain :loading="clearing" @click="handleClear">
        清理电费推送日志
      </el-button>
    </template>
  </CampusForm>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import {
    clearPowerPushLogs,
    getPowerConfig,
    savePowerConfig
  } from '@/api/campus/admin-config';

  const freqOptions = [
    { label: '每天提醒一次', value: 'daily' },
    { label: '每次都提醒', value: 'always' }
  ];

  async function templateOptions(key: string) {
    const d: any = await getPowerConfig();
    const arr = Array.isArray(d?.[key]) ? d[key] : [];
    return arr.map((t: any) => ({
      label: t.name ?? t.template_id ?? String(t.id),
      value: t.id
    }));
  }

  // 字段名与 Ajax act=save_power_config 一致（power_config.php 表单）
  const fields: CampusField[] = [
    { name: 'price_per_kwh', label: '电价（元/度）', type: 'number', span: 12 },
    {
      name: 'low_balance_threshold',
      label: '余额不足阈值（元）',
      type: 'number',
      span: 12
    },
    {
      name: 'critical_balance_threshold',
      label: '严重不足阈值（元）',
      type: 'number',
      span: 12
    },
    {
      name: 'threshold_amount',
      label: '欠费金额阈值',
      type: 'number',
      span: 12
    },
    {
      name: 'usage_saving_threshold',
      label: '用电节省健康度',
      type: 'number',
      span: 12,
      tooltip: '健康度计算阈值（节省）'
    },
    {
      name: 'usage_normal_threshold',
      label: '用电正常健康度',
      type: 'number',
      span: 12,
      tooltip: '健康度计算阈值（正常）'
    },
    {
      name: 'daily_summary_enabled',
      label: '每日用电汇总',
      type: 'switch',
      span: 12
    },
    {
      name: 'low_balance_enabled',
      label: '余额不足提醒',
      type: 'switch',
      span: 12
    },
    {
      name: 'critical_balance_enabled',
      label: '严重不足提醒',
      type: 'switch',
      span: 12
    },
    { name: 'arrears_enabled', label: '欠费提醒', type: 'switch', span: 12 },
    { name: 'email_push_enabled', label: '邮件推送', type: 'switch', span: 12 },
    {
      name: 'wechat_push_enabled',
      label: '微信推送',
      type: 'switch',
      span: 12
    },
    {
      name: 'daily_summary_frequency',
      label: '每日汇总频率',
      type: 'select',
      span: 12,
      options: freqOptions
    },
    {
      name: 'low_balance_frequency',
      label: '余额不足频率',
      type: 'select',
      span: 12,
      options: freqOptions
    },
    {
      name: 'critical_balance_frequency',
      label: '严重不足频率',
      type: 'select',
      span: 12,
      options: freqOptions
    },
    {
      name: 'arrears_frequency',
      label: '欠费提醒频率',
      type: 'select',
      span: 12,
      options: freqOptions
    },
    {
      name: 'quiet_hours_start',
      label: '免打扰开始',
      span: 12,
      placeholder: '22:00:00'
    },
    {
      name: 'quiet_hours_end',
      label: '免打扰结束',
      span: 12,
      placeholder: '08:00:00'
    },
    {
      name: 'power_fee_template_id',
      label: '电费模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('powerFeeTemplates')
    },
    {
      name: 'power_report_template_id',
      label: '电费报告模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('powerReportTemplates')
    }
  ];

  async function loadConfig() {
    const d: any = await getPowerConfig();
    return d?.config ?? {};
  }

  const clearing = ref(false);

  async function handleClear() {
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
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      clearing.value = false;
    }
  }
</script>
