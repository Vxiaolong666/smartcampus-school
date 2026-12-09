<template>
  <div>
    <CampusForm
      :fields="fields"
      :load-api="getCancelSettings"
      :save-api="saveCancelConfig"
    />

    <CampusCrud
      :columns="columns"
      :search-fields="searchFields"
      :fetch-list="getCancelRecordPage"
      :delete-api="(row: any) => deleteCancelRecord(row.id)"
    >
      <template #toolbar-extra="{ reload }">
        <el-button type="warning" plain @click="handleClear(reload)">
          清空记录（保留冷静期）
        </el-button>
      </template>
    </CampusCrud>
  </div>
</template>

<script lang="ts" setup>
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    clearCancelRecords,
    deleteCancelRecord,
    getCancelRecordPage,
    getCancelSettings,
    saveCancelConfig
  } from '@/api/campus/admin-config';

  // verify_mode 选项与 AccountCancellation.php cancelVerifyModes() 一致
  const fields: CampusField[] = [
    { name: 'enable', label: '注销功能开关', type: 'switch', span: 12 },
    {
      name: 'verify_mode',
      label: '验证方式',
      type: 'select',
      span: 12,
      options: [
        { label: '密码 + 人机验证', value: 'password' },
        { label: '邮件验证码 + 人机验证', value: 'email' },
        { label: '密码 + 人机验证 + 邮件验证码', value: 'password_email' }
      ]
    },
    {
      name: 'cooling_enable',
      label: '冷静期开关',
      type: 'switch',
      span: 12,
      tooltip: '开启后提交注销进入冷静期，期内登录自动撤销'
    },
    {
      name: 'cooling_days',
      label: '冷静期天数',
      type: 'number',
      span: 12
    },
    {
      name: 'mail_submit',
      label: '提交时邮件通知',
      type: 'switch',
      span: 12
    },
    {
      name: 'mail_deleted',
      label: '注销成功邮件',
      type: 'switch',
      span: 12
    },
    {
      name: 'mail_revoked',
      label: '撤销注销邮件',
      type: 'switch',
      span: 12
    }
  ];

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户',
      minWidth: 140,
      formatter: (row) =>
        row.username || row.name || `用户 #${row.user_id ?? ''}`
    },
    { prop: 'email', label: '邮箱', minWidth: 180 },
    {
      prop: 'status',
      label: '状态',
      width: 110,
      align: 'center',
      type: 'tag',
      tagMap: {
        pending: { label: '冷静期', type: 'warning' },
        cancelled: { label: '已撤销', type: 'info' },
        deleted: { label: '已注销', type: 'success' },
        failed: { label: '失败', type: 'danger' }
      }
    },
    {
      prop: 'created_at',
      label: '提交时间',
      width: 170,
      formatter: (row) => row.created_at || row.apply_time || '-'
    },
    {
      prop: 'processed_at',
      label: '处理时间',
      width: 170,
      formatter: (row) => row.processed_at || row.delete_time || '-'
    }
  ];

  const searchFields: CampusSearchField[] = [
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 150,
      options: [
        { label: '冷静期', value: 'pending' },
        { label: '已撤销', value: 'cancelled' },
        { label: '已注销', value: 'deleted' },
        { label: '失败', value: 'failed' }
      ]
    }
  ];

  async function handleClear(reload: () => void) {
    try {
      await ElMessageBox.confirm(
        '确定要清空注销记录吗？冷静期中的记录会保留。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await clearCancelRecords();
      EleMessage.success({ message: '注销记录已清空', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }
</script>
