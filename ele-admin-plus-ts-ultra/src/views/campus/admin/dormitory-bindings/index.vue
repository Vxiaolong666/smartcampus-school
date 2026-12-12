<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listDormitoryBindings"
    :update-api="updateDormitoryBinding"
    :delete-api="(row: any) => deleteDormitoryBinding(row.id)"
    edit-dialog-title="编辑宿舍绑定"
    dialog-width="560px"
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
    deleteDormitoryBinding,
    listDormitoryBindings,
    updateDormitoryBinding
  } from '@/api/campus/admin-core';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'username', label: '用户名', minWidth: 120 },
    { prop: 'email', label: '邮箱', minWidth: 170 },
    { prop: 'user_qq', label: 'QQ', width: 120 },
    { prop: 'school_area', label: '校区', minWidth: 110 },
    { prop: 'building', label: '楼栋', minWidth: 110 },
    { prop: 'room', label: '房间号', width: 110 },
    { prop: 'room_num', label: '宿舍编号', minWidth: 150 },
    { prop: 'alias', label: '别名', minWidth: 110 },
    {
      prop: 'is_default',
      label: '默认',
      width: 80,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '默认', type: 'success' },
        '0': { label: '否', type: 'info' }
      }
    },
    { prop: 'bind_time', label: '绑定时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'user', placeholder: '搜索用户名/邮箱' },
    { name: 'room', placeholder: '搜索宿舍号/楼栋/房间号' }
  ];

  /** 编辑字段与旧编辑弹窗一致；room_num 只读且后端不更新，故不在表单中 */
  const formFields: CampusField[] = [
    { name: 'school_area', label: '校区', placeholder: '请输入校区' },
    { name: 'building', label: '楼栋', placeholder: '请输入楼栋' },
    { name: 'room', label: '房间号', placeholder: '请输入房间号' },
    { name: 'alias', label: '别名', placeholder: '请输入别名' },
    {
      name: 'is_default',
      label: '设为默认宿舍',
      type: 'switch',
      defaultValue: 0
    }
  ];
</script>
