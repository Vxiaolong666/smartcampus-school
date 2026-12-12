<template>
  <div>
    <!-- 网站信息设置：对应旧页 Adminq/set.php 第一个表单（Ajax act=set） -->
    <CampusForm
      :fields="basicFields"
      :load-api="loadBasic"
      :save-api="saveBasicSettings"
    />
    <el-alert
      v-if="!maintReady"
      type="warning"
      show-icon
      :closable="false"
      title="当前数据库缺少 Maintenance_Start / Maintenance_End 字段，请先导入 php/config_maintenance_update.sql 后再设置维护时段"
      style="margin: 0 16px 12px"
    />
    <!-- 每日维护时段：对应旧页第二个独立表单（Ajax act=save_maintenance_config） -->
    <CampusForm
      :fields="maintFields"
      :load-api="loadBasic"
      :save-api="saveMaintenanceConfig"
    />
  </div>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import {
    getBasicSettings,
    saveBasicSettings,
    saveMaintenanceConfig
  } from '@/api/campus/admin-config';

  const maintReady = ref(true);

  async function loadBasic() {
    const data = await getBasicSettings();
    maintReady.value =
      data?.maintColumnsReady === 1 || data?.maintColumnsReady === true;
    return data ?? {};
  }

  // 字段名以 set.php 表单 name 为准（Descriptison 为旧页原拼写；index_fang 为小写 name）
  const basicFields: CampusField[] = [
    { name: 'Name', label: '网站名称', span: 12 },
    { name: 'SiteName', label: '网站标题', span: 12 },
    { name: 'Url', label: '网站域名', span: 12, placeholder: '请输入网站域名' },
    { name: 'Keywords', label: '网站关键词', span: 12 },
    { name: 'ICP', label: 'ICP备案号', span: 12 },
    { name: 'Jump', label: 'QQ/VX 访问跳出提示页', type: 'switch', span: 12 },
    {
      name: 'index_fang',
      label: '防止 XSS 扒站 JS 开关',
      type: 'switch',
      span: 12,
      tooltip: '旧配置键 Index_Fang'
    },
    {
      name: 'Descriptison',
      label: '网站描述',
      type: 'textarea',
      rows: 4,
      span: 24
    }
  ];

  const maintFields: CampusField[] = [
    {
      name: 'Maintenance_Start',
      label: '维护开始时间',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm',
      placeholder: '23:00',
      tooltip: '开始时间晚于结束时间表示跨天（23:00 ~ 次日 06:00）'
    },
    {
      name: 'Maintenance_End',
      label: '维护结束时间',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm',
      placeholder: '06:00',
      tooltip: '与「电费推送配置」的服务停止时段相互独立'
    }
  ];
</script>
