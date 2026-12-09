<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listAdmins"
    :create-api="addAdmin"
    :update-api="updateAdmin"
    add-title="添加管理员"
    add-dialog-title="添加管理员"
    edit-dialog-title="编辑管理员"
    dialog-width="560px"
  >
    <template #row-extra="{ row, reload }">
      <el-button
        v-if="Number(row.id) !== 1"
        link
        type="danger"
        size="small"
        @click="handleDelete(row, reload)"
      >
        删除
      </el-button>
    </template>
  </CampusCrud>
</template>

<script lang="ts" setup>
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    addAdmin,
    deleteAdmin,
    listAdmins,
    updateAdmin
  } from '@/api/campus/admin-core';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'adminUser', label: '用户名', minWidth: 140 },
    { prop: 'adminQq', label: 'QQ', minWidth: 140 },
    {
      prop: 'adminRank',
      label: '权限等级',
      width: 130,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '超级管理员', type: 'danger' },
        '2': { label: '普通管理员', type: 'primary' }
      }
    }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'adminUser', placeholder: '用户名' },
    { name: 'adminQq', placeholder: 'QQ' }
  ];

  /** adminPwd 新增必填、编辑留空不修改（以 alist.php 两个弹窗为准；此处不设 required，空值由后端/新增校验把关） */
  const formFields: CampusField[] = [
    {
      name: 'adminUser',
      label: '用户名',
      required: true,
      placeholder: '请输入用户名'
    },
    {
      name: 'adminPwd',
      label: '密码',
      type: 'password',
      placeholder: '新增时必填，编辑时留空则不修改'
    },
    { name: 'adminQq', label: 'QQ', required: true, placeholder: '请输入QQ号' },
    {
      name: 'adminRank',
      label: '权限等级',
      type: 'select',
      required: true,
      defaultValue: '2',
      options: [
        { label: '超级管理员', value: '1' },
        { label: '普通管理员', value: '2' }
      ]
    }
  ];

  async function handleDelete(row: any, reload: () => void) {
    try {
      await ElMessageBox.confirm(
        `确定要删除管理员 "${row.adminUser}" 吗？`,
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await deleteAdmin(row.id);
      EleMessage.success({ message: '删除成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }
</script>
