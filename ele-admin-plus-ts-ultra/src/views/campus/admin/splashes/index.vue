<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listSplashes"
    :create-api="saveSplash"
    :update-api="saveSplash"
    :delete-api="(row: any) => deleteSplash(row.id)"
    add-title="新增广告"
    add-dialog-title="新增广告"
    edit-dialog-title="编辑广告"
    dialog-width="760px"
  >
    <template #toolbar-extra>
      <span class="global-switch-label">全局开关</span>
      <el-switch
        v-model="globalEnabled"
        :active-value="1"
        :inactive-value="0"
        :loading="globalSaving"
        @change="handleGlobalChange"
      />
    </template>
  </CampusCrud>
</template>

<script lang="ts" setup>
  import { ref, onMounted } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    deleteSplash,
    getSplashGlobal,
    listSplashes,
    saveSplash,
    setSplashGlobal,
    uploadSplashImage
  } from '@/api/campus/admin-ops';

  /* 全局开关（nteam_config.splash_enabled，保存复用 Ajax act=set） */
  const globalEnabled = ref(0);
  const globalSaving = ref(false);

  async function handleGlobalChange(val: number) {
    globalSaving.value = true;
    try {
      await setSplashGlobal(val);
      EleMessage.success({ message: '全局开关已更新', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      globalEnabled.value = val === 1 ? 0 : 1;
    } finally {
      globalSaving.value = false;
    }
  }

  onMounted(async () => {
    try {
      const res: any = await getSplashGlobal();
      globalEnabled.value = Number(res?.splash_enabled ?? 0) === 1 ? 1 : 0;
    } catch {
      globalEnabled.value = 0;
    }
  });

  // 列字段与旧页 splash_config.php 列表一致：image/title/url_wx/url_app/url/duration/sort/status
  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'image', label: '图片', width: 90, align: 'center', type: 'image' },
    { prop: 'title', label: '名称', minWidth: 140 },
    { prop: 'url_wx', label: '小程序链接', minWidth: 160 },
    { prop: 'url_app', label: 'Uniapp链接', minWidth: 160 },
    { prop: 'url', label: '通用链接', minWidth: 160 },
    {
      prop: 'duration',
      label: '时长',
      width: 80,
      align: 'center',
      formatter: (row) =>
        row.duration === undefined ||
        row.duration === null ||
        row.duration === ''
          ? '-'
          : `${row.duration}s`
    },
    { prop: 'sort', label: '排序', width: 80, align: 'center' },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '启用', type: 'success' },
        '0': { label: '停用', type: 'info' }
      }
    }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'title', placeholder: '搜索名称' }
  ];

  // 表单字段与旧页 splash_config.php 表单 name 一致（image 为上传回填的路径字段）
  const formFields: CampusField[] = [
    {
      name: 'image',
      label: '开屏图片',
      type: 'image',
      required: true,
      uploadApi: uploadSplashImage,
      tooltip: 'jpg / png / gif / webp，≤5MB；建议竖屏图，如 1080×1920'
    },
    {
      name: 'title',
      label: '名称',
      span: 12,
      placeholder: '如：开学季开屏'
    },
    {
      name: 'url_wx',
      label: '小程序跳转链接',
      placeholder: '留空回退通用链接；站内如 /pages/academic-grade/index'
    },
    {
      name: 'url_app',
      label: 'Uniapp跳转链接',
      placeholder: '留空回退通用链接；站内如 /pages/academic-grade/index'
    },
    {
      name: 'url',
      label: '通用跳转链接',
      placeholder: '站内以 / 开头，站外需 http(s)://；留空不跳转'
    },
    {
      name: 'duration',
      label: '展示时长（秒）',
      type: 'number',
      span: 8,
      defaultValue: 3,
      tooltip: '1-15，后端自动钳制'
    },
    {
      name: 'sort',
      label: '排序',
      type: 'number',
      span: 8
    },
    {
      name: 'status',
      label: '状态',
      type: 'switch',
      span: 8,
      defaultValue: 1
    }
  ];
</script>
