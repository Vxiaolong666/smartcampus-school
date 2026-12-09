<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listAppVersions"
    :create-api="saveAppVersion"
    :update-api="saveAppVersion"
    :delete-api="(row: any) => deleteAppVersion(row.id)"
    add-title="新增版本"
    add-dialog-title="新增版本"
    edit-dialog-title="编辑版本"
    dialog-width="760px"
  >
    <template #toolbar-extra>
      <span>强制更新总开关</span>
      <el-switch
        v-model="globalEnabled"
        :active-value="1"
        :inactive-value="0"
        :loading="globalSaving"
        @change="handleGlobalChange"
      />
    </template>
    <template #row-extra="{ row }">
      <el-button link type="primary" size="small" @click="handleTest(row)">
        测试下载
      </el-button>
    </template>
  </CampusCrud>
</template>

<script lang="ts" setup>
  import { ref, onMounted } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    deleteAppVersion,
    getVersionGlobal,
    listAppVersions,
    saveAppVersion,
    setVersionGlobal,
    testAppVersionLanzou
  } from '@/api/campus/admin-ops';

  /* 强制更新总开关（nteam_config.app_update_enabled，保存复用 Ajax act=set） */
  const globalEnabled = ref(0);
  const globalSaving = ref(false);

  async function handleGlobalChange(val: number) {
    globalSaving.value = true;
    try {
      await setVersionGlobal(val);
      EleMessage.success({ message: '总开关已更新', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      globalEnabled.value = val === 1 ? 0 : 1;
    } finally {
      globalSaving.value = false;
    }
  }

  onMounted(async () => {
    try {
      const res: any = await getVersionGlobal();
      globalEnabled.value = Number(res?.app_update_enabled ?? 0) === 1 ? 1 : 0;
    } catch {
      globalEnabled.value = 0;
    }
  });

  const platformOptions = [
    { label: '全平台', value: 'all' },
    { label: 'Android', value: 'android' },
    { label: 'iOS', value: 'ios' },
    { label: '鸿蒙', value: 'harmony' }
  ];

  // 列字段与旧页 version_manage.php 表头一致；is_latest 为后端派生的「最新」标记（status=1 的最大 version_code）
  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'version',
      label: '版本号',
      minWidth: 140,
      formatter: (row) =>
        `${row.version ?? ''}${Number(row.is_latest) === 1 ? '（最新）' : ''}`
    },
    { prop: 'version_code', label: '版本数字', width: 100, align: 'center' },
    {
      prop: 'platform',
      label: '平台',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        all: { label: '全平台', type: 'info' },
        android: { label: 'Android', type: 'success' },
        ios: { label: 'iOS', type: 'warning' },
        harmony: { label: '鸿蒙', type: 'danger' }
      }
    },
    {
      prop: 'force_update',
      label: '强制更新',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '强制', type: 'danger' },
        '0': { label: '否', type: 'info' }
      }
    },
    { prop: 'download_url', label: '下载地址', minWidth: 220 },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '上架', type: 'success' },
        '0': { label: '下架', type: 'info' }
      }
    },
    { prop: 'updated_at', label: '更新时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'version', placeholder: '搜索版本号' },
    {
      name: 'platform',
      placeholder: '全部平台',
      type: 'select',
      width: 140,
      options: platformOptions
    },
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 140,
      options: [
        { label: '上架', value: '1' },
        { label: '下架', value: '0' }
      ]
    }
  ];

  // 表单字段与旧页 version_manage.php 弹窗 name 一致：version/version_code/platform/status/force_update/download_url/changelog
  const formFields: CampusField[] = [
    {
      name: 'version',
      label: '版本号',
      required: true,
      span: 12,
      placeholder: '如 1.3.26'
    },
    {
      name: 'version_code',
      label: '版本数字',
      type: 'number',
      required: true,
      span: 12,
      tooltip: '用于比较大小，越大越新'
    },
    {
      name: 'platform',
      label: '平台',
      type: 'select',
      span: 12,
      options: platformOptions,
      defaultValue: 'all'
    },
    {
      name: 'status',
      label: '上架状态',
      type: 'switch',
      span: 12,
      defaultValue: 1
    },
    {
      name: 'force_update',
      label: '强制更新',
      type: 'switch',
      span: 12,
      defaultValue: 0,
      tooltip: '开启后用户必须更新才能继续使用'
    },
    {
      name: 'download_url',
      label: '下载地址',
      required: true,
      placeholder: 'apk 直链 / 应用商店链接 / 蓝奏云分享链接（可带 &pwd=密码）',
      tooltip: '蓝奏云链接可在列表行内点「测试下载」解析直链'
    },
    {
      name: 'changelog',
      label: '更新日志',
      type: 'textarea',
      rows: 4,
      placeholder: '每行一条更新内容'
    }
  ];

  function escapeHtml(value: any) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  /** 行内测试下载：调 app_version_test_lanzou 解析蓝奏云直链，旧页同名弹窗展示 name/filesize/pwd/direct_url */
  async function handleTest(row: any) {
    const url = String(row.download_url ?? '').trim();
    if (!url) {
      EleMessage.warning({ message: '该版本未填写下载地址', plain: true });
      return;
    }
    try {
      const res: any = await testAppVersionLanzou(url);
      const directUrl = escapeHtml(res?.direct_url);
      const html =
        `<div>文件名：${escapeHtml(res?.name ?? '-')}</div>` +
        `<div style="margin-top:6px">大小：${escapeHtml(res?.filesize ?? '-')}</div>` +
        (res?.pwd
          ? `<div style="margin-top:6px">密码：${escapeHtml(res.pwd)}</div>`
          : '') +
        `<div style="margin-top:10px">直链：</div>` +
        `<div style="margin-top:4px;word-break:break-all"><a href="${directUrl}" target="_blank" rel="noopener">${directUrl || '-'}</a></div>`;
      await ElMessageBox.alert(html, '蓝奏云解析结果', {
        dangerouslyUseHTMLString: true,
        confirmButtonText: '知道了'
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }
</script>
