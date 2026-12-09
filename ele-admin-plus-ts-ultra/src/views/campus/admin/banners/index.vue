<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listBanners"
    :create-api="saveBanner"
    :update-api="saveBanner"
    :delete-api="(row: any) => deleteBanner(row.id)"
    add-title="新增轮播图"
    add-dialog-title="新增轮播图"
    edit-dialog-title="编辑轮播图"
    dialog-width="760px"
  />
</template>

<script lang="ts" setup>
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    deleteBanner,
    listBanners,
    saveBanner,
    uploadBannerImage
  } from '@/api/campus/admin-ops';

  // 列字段与旧页 banner_config.php 列表一致：image/title/url_wx/url_app/url_web/url/sort/status
  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'image',
      label: '图片',
      width: 100,
      align: 'center',
      type: 'image'
    },
    { prop: 'title', label: '名称', minWidth: 140 },
    { prop: 'url_wx', label: '小程序链接', minWidth: 160 },
    { prop: 'url_app', label: 'Uniapp链接', minWidth: 160 },
    { prop: 'url_web', label: '网页端链接', minWidth: 160 },
    { prop: 'url', label: '通用链接', minWidth: 160 },
    { prop: 'sort', label: '排序', width: 80, align: 'center' },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '启用', type: 'success' },
        '0': { label: '禁用', type: 'info' }
      }
    }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'title', placeholder: '搜索名称' }
  ];

  // 表单字段与旧页 banner_config.php 表单 name 一致（image 为隐藏路径字段，由上传回填）
  const formFields: CampusField[] = [
    {
      name: 'image',
      label: '轮播图图片',
      type: 'image',
      required: true,
      uploadApi: uploadBannerImage,
      tooltip: 'jpg / png / gif / webp，≤5MB；建议尺寸 750×360 以上'
    },
    {
      name: 'title',
      label: '名称',
      span: 12,
      placeholder: '如：开学季活动图'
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
      name: 'url_web',
      label: '网页端跳转链接',
      placeholder: '留空则用通用链接中的站外地址'
    },
    {
      name: 'url',
      label: '通用跳转链接',
      placeholder: '兜底链接；站内以 / 开头，站外需 http(s)://'
    },
    {
      name: 'sort',
      label: '排序',
      type: 'number',
      span: 12,
      tooltip: '数字越小越靠前'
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
