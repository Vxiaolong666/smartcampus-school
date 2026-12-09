<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listAnnouncements"
    :create-api="saveAnnouncement"
    :update-api="saveAnnouncement"
    :delete-api="(row: any) => deleteAnnouncement(row.id)"
    add-title="添加公告"
    add-dialog-title="添加公告"
    edit-dialog-title="编辑公告"
    dialog-width="860px"
  />
</template>

<script lang="ts" setup>
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import { legacyUpload } from '@/api/campus/http';
  import {
    deleteAnnouncement,
    listAnnouncements,
    saveAnnouncement
  } from '@/api/campus/admin-core';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'thumbnail',
      label: '缩略图',
      width: 90,
      align: 'center',
      type: 'image'
    },
    { prop: 'title', label: '标题', minWidth: 200 },
    {
      prop: 'is_top',
      label: '置顶',
      width: 80,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '置顶', type: 'danger' },
        '0': { label: '否', type: 'info' }
      }
    },
    {
      prop: 'is_published',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '已发布', type: 'success' },
        '0': { label: '未发布', type: 'warning' }
      }
    },
    { prop: 'author', label: '作者', width: 120 },
    { prop: 'view_count', label: '浏览', width: 80, align: 'center' },
    { prop: 'create_time', label: '创建时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'title', placeholder: '搜索公告标题' },
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 150,
      options: [
        { label: '已发布', value: '1' },
        { label: '未发布', value: '0' }
      ]
    }
  ];

  /** 图片上传复用 Ajax upload_announcement_image（file + type=thumbnail/image），返回相对路径 url */
  async function uploadAnnouncementImage(file: File, type: string) {
    const data = await legacyUpload<any>(
      'admin',
      'upload_announcement_image',
      'file',
      file,
      { type }
    );
    return data?.url ?? '';
  }

  /** 内容由 EasyMDE 编辑器编辑（与旧编辑页一致），仍提交同一 content 字段 */
  const formFields: CampusField[] = [
    {
      name: 'title',
      label: '公告标题',
      required: true,
      placeholder: '请输入公告标题'
    },
    {
      name: 'content',
      label: '公告内容',
      type: 'markdown',
      required: true,
      uploadApi: (file) => uploadAnnouncementImage(file, 'image'),
      placeholder: '在此使用 Markdown 编写公告内容…'
    },
    {
      name: 'thumbnail',
      label: '缩略图',
      type: 'image',
      span: 12,
      uploadApi: (file) => uploadAnnouncementImage(file, 'thumbnail'),
      tooltip: '建议尺寸 300x200'
    },
    {
      name: 'image',
      label: '大图',
      type: 'image',
      span: 12,
      uploadApi: (file) => uploadAnnouncementImage(file, 'image'),
      tooltip: '用于公告详情页展示'
    },
    { name: 'author', label: '作者', span: 12, placeholder: '留空则显示系统' },
    {
      name: 'is_top',
      label: '置顶显示',
      type: 'switch',
      span: 12,
      defaultValue: 0
    },
    {
      name: 'is_published',
      label: '立即发布',
      type: 'switch',
      span: 12,
      defaultValue: 1
    }
  ];
</script>
