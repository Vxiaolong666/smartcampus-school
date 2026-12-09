<template>
  <div>
    <ele-page v-if="!tablesReady">
      <ele-card>
        <el-alert
          type="warning"
          :closable="false"
          title="官网配置相关数据表尚未导入，请先执行旧后台的建表/升级脚本后再使用本页。"
        />
      </ele-card>
    </ele-page>

    <CampusForm
      :fields="configFields"
      :load-api="loadConfig"
      :save-api="saveHomeConfig"
    />

    <CampusCrud
      :columns="downloadColumns"
      :form-fields="downloadFields"
      :fetch-list="loadDownloads"
      :create-api="saveHomeDownload"
      :update-api="saveHomeDownload"
      :delete-api="(row: any) => deleteHomeDownload(row.id)"
      add-title="新增下载方式"
      add-dialog-title="新增下载方式"
      edit-dialog-title="编辑下载方式"
    />

    <CampusCrud
      :columns="faqColumns"
      :form-fields="faqFields"
      :fetch-list="loadFaqs"
      :create-api="saveHomeFaq"
      :update-api="saveHomeFaq"
      :delete-api="(row: any) => deleteHomeFaq(row.id)"
      add-title="新增 FAQ"
      add-dialog-title="新增 FAQ"
      edit-dialog-title="编辑 FAQ"
    />
  </div>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusColumn, CampusField } from '@/api/campus/model';
  import {
    deleteHomeDownload,
    deleteHomeFaq,
    getHomeConfig,
    saveHomeConfig,
    saveHomeDownload,
    saveHomeFaq
  } from '@/api/campus/admin-config';

  const tablesReady = ref(true);

  // 字段与 Ajax act=home_config_save 一致（home_config.php 基础配置表单）
  const configFields: CampusField[] = [
    {
      name: 'site_url',
      label: '官网地址',
      span: 12,
      placeholder: 'https://example.com'
    },
    { name: 'contact_email', label: '联系邮箱', span: 12 },
    { name: 'contact_phone', label: '联系电话', span: 12 },
    { name: 'contact_qq', label: '联系 QQ', span: 12 },
    { name: 'contact_address', label: '联系地址', span: 12 },
    { name: 'contact_worktime', label: '工作时间', span: 12 },
    {
      name: 'contact_desc',
      label: '联系方式说明',
      type: 'textarea',
      rows: 3
    },
    {
      name: 'download_intro',
      label: '下载页介绍',
      type: 'textarea',
      rows: 3
    },
    { name: 'faq_intro', label: 'FAQ 页介绍', type: 'textarea', rows: 3 }
  ];

  async function loadConfig() {
    const d: any = await getHomeConfig();
    tablesReady.value = Number(d?.tablesReady ?? 1) === 1;
    return d?.config ?? {};
  }

  async function loadDownloads() {
    const d: any = await getHomeConfig();
    const list = Array.isArray(d?.downloads) ? d.downloads : [];
    return { list, count: list.length };
  }

  async function loadFaqs() {
    const d: any = await getHomeConfig();
    const list = Array.isArray(d?.faqs) ? d.faqs : [];
    return { list, count: list.length };
  }

  const statusTag = {
    '1': { label: '启用', type: 'success' },
    '0': { label: '停用', type: 'info' }
  };

  const downloadColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'title', label: '标题', minWidth: 160 },
    { prop: 'url', label: '链接', minWidth: 220 },
    { prop: 'description', label: '说明', minWidth: 180 },
    { prop: 'sort', label: '排序', width: 80, align: 'center' },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: statusTag
    }
  ];

  const downloadFields: CampusField[] = [
    { name: 'title', label: '标题', required: true, span: 12 },
    { name: 'url', label: '下载链接', required: true, span: 12 },
    {
      name: 'icon',
      label: '图标',
      span: 12,
      placeholder: '图标地址或类名（以旧页为准）'
    },
    { name: 'sort', label: '排序', type: 'number', span: 12 },
    {
      name: 'description',
      label: '说明',
      type: 'textarea',
      rows: 3
    },
    {
      name: 'status',
      label: '状态',
      type: 'switch',
      span: 12,
      defaultValue: 1
    }
  ];

  const faqColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'category', label: '分类', width: 130 },
    { prop: 'question', label: '问题', minWidth: 220 },
    { prop: 'sort', label: '排序', width: 80, align: 'center' },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: statusTag
    }
  ];

  const faqFields: CampusField[] = [
    {
      name: 'category',
      label: '分类',
      span: 12,
      defaultValue: '常见问题'
    },
    { name: 'sort', label: '排序', type: 'number', span: 12 },
    { name: 'question', label: '问题', required: true },
    {
      name: 'answer',
      label: '答案',
      type: 'textarea',
      required: true,
      rows: 4
    },
    {
      name: 'status',
      label: '状态',
      type: 'switch',
      span: 12,
      defaultValue: 1
    }
  ];
</script>
