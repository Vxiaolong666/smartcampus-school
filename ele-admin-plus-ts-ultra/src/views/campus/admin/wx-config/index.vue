<template>
  <div>
    <el-alert
      type="info"
      show-icon
      :closable="false"
      title="在微信公众平台「开发管理 - 开发设置」中获取 AppID 与 AppSecret；AppSecret 非常重要，请妥善保管，泄露后请立即重置。保存后小程序推送功能才能正常使用。"
      style="margin: 16px 16px 0"
    />
    <CampusForm
      :fields="fields"
      :load-api="getWxSettings"
      :save-api="saveWxConfig"
    />
  </div>
</template>

<script lang="ts" setup>
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import { getWxSettings, saveWxConfig } from '@/api/campus/admin-config';

  // 存储表 nteam_wx_config（以 wx_config.php 的 SELECT 为准）；保存走 Ajax act=save_wx_config
  const fields: CampusField[] = [
    {
      name: 'appid',
      label: 'AppID（小程序ID）',
      span: 12,
      required: true,
      placeholder: '请输入小程序 AppID'
    },
    {
      name: 'secret',
      label: 'AppSecret（小程序密钥）',
      type: 'password',
      span: 12,
      required: true,
      placeholder: '请输入小程序 AppSecret'
    },
    {
      name: 'name',
      label: '配置名称',
      span: 12,
      placeholder: '请输入配置名称（可选）'
    }
  ];
</script>
