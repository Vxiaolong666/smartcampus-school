<template>
  <CampusForm
    :fields="fields"
    :load-api="getSmtpSettings"
    :save-api="saveSmtpSettings"
  >
    <template #actions>
      <el-input
        v-model="testEmail"
        clearable
        placeholder="请输入接收测试邮件的邮箱地址"
        style="width: 260px"
        @keyup.enter="handleTestMail"
      />
      <el-button type="success" :loading="testing" @click="handleTestMail">
        发送测试邮件
      </el-button>
    </template>
  </CampusForm>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import {
    getSmtpSettings,
    saveSmtpSettings,
    testMail
  } from '@/api/campus/admin-config';

  // 字段以 smtp.php 表单 name 为准；保存走 Ajax act=set，测试邮件走 act=testMail（test_email）
  const fields: CampusField[] = [
    {
      name: 'Mail_Site_Url',
      label: '网站域名（邮件链接地址）',
      span: 12,
      placeholder: '如 http://example.com/',
      tooltip: '邮件中"查看详情"等链接使用的域名；为空时回落到网站域名 Url'
    },
    { name: 'Mail_Smtp', label: 'SMTP地址', span: 12 },
    {
      name: 'Mail_Port',
      label: 'SMTP端口',
      span: 12,
      tooltip: 'SSL:465，TLS:587'
    },
    {
      name: 'Mail_Secure',
      label: '安全协议',
      type: 'select',
      span: 12,
      options: [
        { label: 'SSL', value: 'ssl' },
        { label: 'TLS', value: 'tls' },
        { label: '无加密', value: 'none' }
      ]
    },
    { name: 'Mail_Name', label: '邮箱账号', span: 12 },
    {
      name: 'Mail_Pwd',
      label: '邮箱密码（授权码）',
      type: 'password',
      span: 12,
      tooltip: 'QQ 邮箱请填写获取的授权码'
    },
    {
      name: 'Mail_Admin_Emails',
      label: '管理员接收邮箱地址',
      span: 24,
      placeholder: '多个邮箱用英文逗号分隔'
    },
    {
      name: 'Mail_Same_Email_Interval',
      label: '同一邮箱最小发送间隔（秒）',
      type: 'number',
      span: 12
    },
    {
      name: 'Mail_Platform_Per_Minute',
      label: '平台1分钟内最多发送邮件数',
      type: 'number',
      span: 12
    }
  ];

  const testEmail = ref('');
  const testing = ref(false);

  async function handleTestMail() {
    const email = testEmail.value.trim();
    if (!email) {
      EleMessage.error({ message: '请输入测试邮箱地址', plain: true });
      return;
    }
    testing.value = true;
    try {
      await testMail(email);
      EleMessage.success({
        message: '测试邮件发送成功！请检查您的邮箱（包括垃圾邮件文件夹）',
        plain: true
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      testing.value = false;
    }
  }
</script>
