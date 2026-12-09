<template>
  <CampusCrud
    :columns="columns"
    :search-fields="searchFields"
    :fetch-list="listOperationLogs"
  />
</template>

<script lang="ts" setup>
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn, CampusSearchField } from '@/api/campus/model';
  import { listOperationLogs } from '@/api/campus/admin-core';

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'adminUser',
      label: '操作者',
      minWidth: 130,
      formatter: (row) => row.adminUser || '系统'
    },
    { prop: 'type', label: '操作类型', minWidth: 220 },
    { prop: 'data', label: '操作时间', width: 170 },
    { prop: 'ip', label: 'IP地址', minWidth: 150 },
    {
      prop: 'city',
      label: '城市',
      width: 120,
      formatter: (row) => row.city || '-'
    }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'adminUser', placeholder: '操作者' },
    { name: 'type', placeholder: '操作类型' }
  ];
</script>
