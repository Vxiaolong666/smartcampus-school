<template>
  <div>
    <ele-page v-if="unbound">
      <ele-card>
        <el-alert
          v-if="unbound"
          title="未绑定教务账号"
          description="请先绑定教务账号后再设置教务推送。"
          type="warning"
          show-icon
          :closable="false"
        >
          <template #default>
            <el-button
              type="primary"
              size="small"
              style="margin-top: 8px"
              @click="router.push('/user/academic-bind')"
            >
              立即绑定
            </el-button>
          </template>
        </el-alert>
      </ele-card>
    </ele-page>
    <CampusForm
      v-if="!unbound"
      :fields="fields"
      :load-api="loadApi"
      :save-api="saveApi"
    />
  </div>
</template>

<script lang="ts" setup>
  import { ref, onMounted } from 'vue';
  import { useRouter } from 'vue-router';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type { CampusField } from '@/api/campus/model';
  import {
    getAcademicPushSettings,
    saveAcademicPushSettings
  } from '@/api/campus/user-center';

  const router = useRouter();
  const unbound = ref(false);

  // 字段以 user/ajax.php get/save_academic_push_settings 为准
  const fields: CampusField[] = [
    {
      name: 'push_types',
      label: '推送方式',
      type: 'input',
      span: 12,
      defaultValue: 'wechat',
      placeholder: 'wechat',
      tooltip: '多个类型以英文逗号分隔，如 wechat、email'
    },
    {
      name: 'schedule_reminder_time',
      label: '课程提醒时间',
      type: 'input',
      span: 12,
      defaultValue: '20:00',
      placeholder: '20:00',
      tooltip: '格式为 HH:mm，如 20:00'
    },
    {
      name: 'schedule_reminder_enabled',
      label: '课程提醒',
      type: 'switch',
      span: 12,
      defaultValue: 1
    },
    {
      name: 'grade_notify_enabled',
      label: '成绩通知',
      type: 'switch',
      span: 12,
      defaultValue: 1
    },
    {
      name: 'is_enabled',
      label: '启用推送',
      type: 'switch',
      span: 12,
      defaultValue: 1
    }
  ];

  async function loadApi(): Promise<Record<string, any>> {
    const data: any = await getAcademicPushSettings();
    if (data && data.has_academic_account === false) {
      unbound.value = true;
      return {};
    }
    const settings = data?.settings ?? {};
    const result: Record<string, any> = { ...settings };
    // 后端存储为 HH:mm:ss，表单按 HH:mm 展示
    const time = String(result.schedule_reminder_time ?? '');
    if (time.length === 8 && time.endsWith(':00')) {
      result.schedule_reminder_time = time.slice(0, 5);
    }
    return result;
  }

  async function saveApi(data: Record<string, any>) {
    await saveAcademicPushSettings({
      push_types: data.push_types || 'wechat',
      schedule_reminder_enabled: Number(data.schedule_reminder_enabled) ? 1 : 0,
      schedule_reminder_time: data.schedule_reminder_time || '20:00',
      grade_notify_enabled: Number(data.grade_notify_enabled) ? 1 : 0,
      is_enabled: Number(data.is_enabled) ? 1 : 0
    });
    return '保存成功';
  }

  onMounted(async () => {
    try {
      const data: any = await getAcademicPushSettings();
      unbound.value = !!data && data.has_academic_account === false;
    } catch {
      // 加载失败由 CampusForm 的 loadApi 统一提示
    }
  });
</script>
