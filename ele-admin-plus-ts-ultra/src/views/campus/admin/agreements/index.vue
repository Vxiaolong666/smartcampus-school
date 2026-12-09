<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :form-fields="formFields"
    :fetch-list="listAgreements"
    :create-api="saveAgreement"
    :update-api="saveAgreement"
    :switch-api="(row: any, value: number) => setAgreementStatus(row.id, value)"
    add-title="新增协议"
    add-dialog-title="新增协议"
    edit-dialog-title="编辑协议"
    dialog-width="820px"
  >
    <template #row-extra="{ row, reload }">
      <el-button
        v-if="Number(row.is_system) !== 1"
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
    deleteAgreement,
    listAgreements,
    saveAgreement,
    setAgreementStatus
  } from '@/api/campus/admin-core';
  import { legacyUpload } from '@/api/campus/http';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'title',
      label: '协议名称',
      minWidth: 200,
      formatter: (row) =>
        `${row.title ?? ''}${Number(row.is_system) === 1 ? '（内置）' : ''}`
    },
    { prop: 'akey', label: '标识(key)', minWidth: 150 },
    { prop: 'sort_order', label: '排序', width: 80, align: 'center' },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'switch'
    },
    { prop: 'updated_at', label: '更新时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'title', placeholder: '协议名称' },
    { name: 'akey', placeholder: '标识(key)' },
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 140,
      options: [
        { label: '启用', value: '1' },
        { label: '停用', value: '0' }
      ]
    }
  ];

  /** 协议图片上传复用 Ajax upload_agreement_image（file 字段，返回相对路径 url），与旧编辑页一致 */
  async function uploadAgreementImage(file: File) {
    const data = await legacyUpload<any>(
      'admin',
      'upload_agreement_image',
      'file',
      file
    );
    return data?.url ?? '';
  }

  /** 内容为 Markdown 文本，由 EasyMDE 编辑器编辑，仍提交同一 content 字段 */
  const formFields: CampusField[] = [
    {
      name: 'title',
      label: '协议名称',
      required: true,
      span: 12,
      placeholder: '如 用户服务协议'
    },
    {
      name: 'akey',
      label: '标识(key)',
      span: 12,
      placeholder: '留空自动生成，如 service',
      tooltip: '仅字母、数字、下划线、短横线；系统内置协议标识固定，不可修改'
    },
    {
      name: 'sort_order',
      label: '排序',
      type: 'number',
      span: 12,
      tooltip: '数字越小越靠前'
    },
    {
      name: 'status',
      label: '启用状态',
      type: 'switch',
      span: 12,
      defaultValue: 1
    },
    {
      name: 'content',
      label: '协议内容',
      type: 'markdown',
      required: true,
      uploadApi: uploadAgreementImage,
      placeholder: '在此使用 Markdown 编写协议内容…'
    }
  ];

  async function handleDelete(row: any, reload: () => void) {
    try {
      await ElMessageBox.confirm('确定要删除该协议吗？操作不可恢复。', '提示', {
        type: 'warning'
      });
    } catch {
      return;
    }
    try {
      await deleteAgreement(row.id);
      EleMessage.success({ message: '删除成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }
</script>
