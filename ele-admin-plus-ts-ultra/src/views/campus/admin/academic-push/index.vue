<template>
  <div>
    <!-- 推送统计 -->
    <ele-page>
      <ele-card>
        <el-row :gutter="16">
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic
              title="启用推送用户"
              :value="stats.total_users ?? 0"
            />
          </el-col>
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic
              title="课程提醒用户"
              :value="stats.schedule_users ?? 0"
            />
          </el-col>
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic
              title="成绩通知用户"
              :value="stats.grade_users ?? 0"
            />
          </el-col>
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic title="今日推送" :value="stats.today_logs ?? 0" />
          </el-col>
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic title="成功日志" :value="stats.success_logs ?? 0" />
          </el-col>
          <el-col :xs="12" :sm="8" :lg="4">
            <el-statistic title="失败日志" :value="stats.failed_logs ?? 0" />
          </el-col>
        </el-row>
      </ele-card>
    </ele-page>

    <!-- 推送配置 -->
    <CampusForm
      :fields="fields"
      :load-api="loadConfig"
      :save-api="saveAcademicPushConfig"
    />

    <!-- 推送日志 -->
    <CampusCrud
      :columns="columns"
      :search-fields="searchFields"
      :fetch-list="getAcademicPushLogs"
      :immediate="false"
      add-title=""
    >
      <template #toolbar-extra="{ reload }">
        <el-button plain @click="handleRefreshMeta"
          >刷新学期/模式缓存</el-button
        >
        <el-button type="warning" plain @click="handleClearLogs(reload)">
          清空推送日志
        </el-button>
        <el-button type="warning" plain @click="handleClearGradeRecords">
          清空成绩记录
        </el-button>
      </template>
    </CampusCrud>
  </div>
</template>

<script lang="ts" setup>
  import { ref, onMounted } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    clearGradeRecords,
    clearPushLogs,
    getAcademicPushConfig,
    getAcademicPushLogs,
    refreshAcademicMeta,
    saveAcademicPushConfig
  } from '@/api/campus/admin-config';

  const stats = ref<Record<string, any>>({});

  async function templateOptions(key: string) {
    const d: any = await getAcademicPushConfig();
    const arr = Array.isArray(d?.[key]) ? d[key] : [];
    return arr.map((t: any) => ({
      label: t.name ?? t.template_id ?? String(t.id),
      value: t.id
    }));
  }

  async function semesterOptions() {
    const d: any = await getAcademicPushConfig();
    const arr = Array.isArray(d?.semesters) ? d.semesters : [];
    return arr.map((s: any) => ({
      label: s.semesterName ?? s.name ?? String(s.semesterId ?? s.id ?? ''),
      value: s.semesterId ?? s.id ?? ''
    }));
  }

  async function modeOptions() {
    const d: any = await getAcademicPushConfig();
    const arr = Array.isArray(d?.modes) ? d.modes : [];
    return arr.map((m: any) => ({
      label: m.kbjcmsmc ?? m.name ?? String(m.kbjcmsid ?? ''),
      value: m.kbjcmsid ?? ''
    }));
  }

  // 字段名与 Ajax act=save_academic_push_config 一致（academic_push_config.php 表单 11 字段）
  const fields: CampusField[] = [
    {
      name: 'schedule_reminder_enabled',
      label: '课程提醒开关',
      type: 'switch',
      span: 12
    },
    {
      name: 'grade_notify_enabled',
      label: '成绩通知开关',
      type: 'switch',
      span: 12
    },
    {
      name: 'wechat_push_enabled',
      label: '微信推送开关',
      type: 'switch',
      span: 12
    },
    {
      name: 'email_push_enabled',
      label: '邮件推送开关',
      type: 'switch',
      span: 12
    },
    {
      name: 'schedule_reminder_time',
      label: '课程提醒时间',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm:ss',
      placeholder: '20:00:00',
      tooltip: '每天提醒明日课程的时间'
    },
    {
      name: 'quiet_hours_start',
      label: '免打扰开始',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm:ss',
      placeholder: '22:00:00'
    },
    {
      name: 'quiet_hours_end',
      label: '免打扰结束',
      type: 'time',
      span: 12,
      valueFormat: 'HH:mm:ss',
      placeholder: '08:00:00'
    },
    {
      name: 'grade_semester',
      label: '成绩查询学期',
      type: 'select',
      span: 12,
      options: semesterOptions,
      tooltip: '推送成绩时使用的学期（教务元数据未缓存时请先点下方刷新）'
    },
    {
      name: 'schedule_template_id',
      label: '课程提醒模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('scheduleTemplates')
    },
    {
      name: 'grade_template_id',
      label: '成绩通知模板',
      type: 'select',
      span: 12,
      options: () => templateOptions('gradeTemplates')
    },
    {
      name: 'default_schedule_mode',
      label: '默认课程模式',
      type: 'select',
      span: 12,
      options: modeOptions
    }
  ];

  async function loadConfig() {
    const d: any = await getAcademicPushConfig();
    stats.value = d?.stats ?? {};
    return d?.config ?? {};
  }

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户',
      minWidth: 130,
      formatter: (row) => row.username || `用户 #${row.user_id ?? ''}`
    },
    { prop: 'student_id', label: '学工号', width: 130 },
    {
      prop: 'notify_type',
      label: '类型',
      width: 110,
      align: 'center',
      type: 'tag',
      tagMap: {
        schedule_reminder: { label: '课程提醒', type: 'primary' },
        grade_notify: { label: '成绩通知', type: 'success' }
      }
    },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '成功', type: 'success' },
        '2': { label: '失败', type: 'danger' },
        '0': { label: '待发送', type: 'info' }
      }
    },
    {
      prop: 'error_message',
      label: '错误信息',
      minWidth: 180,
      formatter: (row) =>
        row.error_message || row.error_msg || row.message || '-'
    },
    {
      prop: 'created_at',
      label: '时间',
      width: 170,
      formatter: (row) => row.created_at || row.create_time || '-'
    }
  ];

  const searchFields: CampusSearchField[] = [
    {
      name: 'notify_type',
      placeholder: '全部类型',
      type: 'select',
      width: 150,
      options: [
        { label: '课程提醒', value: 'schedule_reminder' },
        { label: '成绩通知', value: 'grade_notify' }
      ]
    }
  ];

  async function handleClearLogs(reload: () => void) {
    try {
      await ElMessageBox.confirm(
        '确定要清空全部教务推送日志吗？此操作不可恢复。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await clearPushLogs();
      EleMessage.success({ message: '推送日志已清空', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleClearGradeRecords() {
    try {
      await ElMessageBox.confirm(
        '确定要清空全部成绩推送记录吗？此操作不可恢复。',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await clearGradeRecords();
      EleMessage.success({ message: '成绩推送记录已清空', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleRefreshMeta() {
    try {
      await refreshAcademicMeta();
      EleMessage.success({
        message: '教务元数据已刷新，重新打开页面后配置下拉将更新',
        plain: true
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  onMounted(() => {
    loadConfig().catch(() => {});
  });
</script>
