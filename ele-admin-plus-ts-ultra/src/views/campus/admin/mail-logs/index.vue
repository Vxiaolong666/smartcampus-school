<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :fetch-list="listMailLogs"
  >
    <template #toolbar-extra="{ reload }">
      <el-button type="danger" @click="handleClear(reload)">清空日志</el-button>
    </template>
  </CampusCrud>
</template>

<script lang="ts" setup>
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn, CampusSearchField } from '@/api/campus/model';
  import { clearMailLogs, listMailLogs } from '@/api/campus/admin-core';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'to_email', label: '接收邮箱', minWidth: 200 },
    { prop: 'subject', label: '邮件主题', minWidth: 260 },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '成功', type: 'success' },
        '0': { label: '失败', type: 'danger' }
      }
    },
    { prop: 'error_msg', label: '错误信息', minWidth: 180 },
    { prop: 'ip', label: '发送IP', width: 150 },
    { prop: 'create_time', label: '发送时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'to_email', placeholder: '接收邮箱' },
    { name: 'subject', placeholder: '邮件主题' },
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 140,
      options: [
        { label: '成功', value: '1' },
        { label: '失败', value: '0' }
      ]
    }
  ];

  async function handleClear(reload: () => void) {
    try {
      await ElMessageBox.confirm(
        '确定要清空所有邮件发送日志吗？此操作不可恢复！',
        '确认清空',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await clearMailLogs();
      EleMessage.success({ message: '邮件日志已清空', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }
</script>
