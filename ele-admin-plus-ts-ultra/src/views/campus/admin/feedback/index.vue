<template>
  <div>
    <CampusCrud
      :columns="columns"
      :search-fields="searchFields"
      :fetch-list="listFeedback"
      :delete-api="(row: any) => deleteFeedback(row.id)"
    >
      <template #row-extra="{ row, reload }">
        <el-button
          link
          type="primary"
          size="small"
          @click="openHandle(row, reload)"
        >
          处理
        </el-button>
        <el-button
          v-if="Number(row.status) === 0"
          link
          type="info"
          size="small"
          @click="handleRead(row, reload)"
        >
          标已读
        </el-button>
      </template>
    </CampusCrud>

    <!-- 反馈提交配置（留言开关 / 人机验证开关，复刻旧页配置区） -->
    <div style="margin-top: 16px">
      <CampusForm
        :fields="configFields"
        :load-api="getFeedbackConfig"
        :save-api="saveFeedbackConfig"
      />
    </div>

    <!-- 处理弹窗：处理状态 + 处理备注（复刻旧 user_feedback.php 的处理弹窗） -->
    <ele-modal
      v-model="handleVisible"
      :title="`处理反馈 #${handleForm.id}`"
      width="500px"
      append-to-body
      destroy-on-close
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <el-form
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '100px'"
      >
        <el-form-item label="处理状态">
          <el-select v-model="handleForm.handle_status" style="width: 100%">
            <el-option
              v-for="item in handleStatusOptions"
              :key="item.value"
              :label="item.label"
              :value="item.value"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="处理备注">
          <el-input
            v-model="handleForm.remark"
            type="textarea"
            :rows="3"
            maxlength="500"
            show-word-limit
            placeholder="处理备注（用户端可见，选填）"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="handleVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="submitHandle">
          保存
        </el-button>
      </template>
    </ele-modal>
  </div>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { useMobile } from '@/utils/use-mobile';

  const { mobile } = useMobile();
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    deleteFeedback,
    getFeedbackConfig,
    listFeedback,
    markFeedbackRead,
    saveFeedbackConfig,
    setFeedbackStatus
  } from '@/api/campus/admin-core';

  /** 处理状态映射与 ContactMsgs.php contactMsgStatusMap 一致（0 待处理 ~ 4 已忽略） */ const handleStatusOptions =
    [
      { label: '待处理', value: 0 },
      { label: '处理中', value: 1 },
      { label: '已解决', value: 2 },
      { label: '已驳回', value: 3 },
      { label: '已忽略', value: 4 }
    ];

  /** 反馈提交配置表单（旧页 user_feedback.php 配置区，键名与 feedback_config_save 一致） */
  const configFields: CampusField[] = [
    {
      name: 'contact_form_open',
      label: '留言提交开关',
      type: 'switch',
      span: 12,
      defaultValue: 1,
      tooltip: '关闭后三端都不能提交新反馈'
    },
    {
      name: 'contact_form_captcha',
      label: '人机验证开关',
      type: 'switch',
      span: 12,
      defaultValue: 1,
      tooltip: '启用后提交反馈前需通过验证码'
    }
  ];

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'subject',
      label: '主题',
      minWidth: 150,
      formatter: (row) => row.subject || '（无主题）'
    },
    { prop: 'content', label: '内容', minWidth: 260 },
    {
      prop: 'name',
      label: '提交人',
      minWidth: 140,
      formatter: (row) =>
        Number(row.user_id) > 0
          ? row.nickname || row.username || `用户 #${row.user_id}`
          : row.name || '-'
    },
    { prop: 'phone', label: '手机', width: 130 },
    { prop: 'email', label: '邮箱', minWidth: 180 },
    {
      prop: 'source',
      label: '来源',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        user: { label: '用户端', type: 'primary' },
        site: { label: '官网', type: 'info' }
      }
    },
    {
      prop: 'handle_status',
      label: '处理状态',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        '0': { label: '待处理', type: 'warning' },
        '1': { label: '处理中', type: 'primary' },
        '2': { label: '已解决', type: 'success' },
        '3': { label: '已驳回', type: 'danger' },
        '4': { label: '已忽略', type: 'info' }
      }
    },
    {
      prop: 'status',
      label: '已读状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '0': { label: '未读', type: 'danger' },
        '1': { label: '已读', type: 'info' }
      }
    },
    { prop: 'remark', label: '处理备注', minWidth: 160 },
    { prop: 'create_time', label: '提交时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    {
      name: 'source',
      placeholder: '全部来源',
      type: 'select',
      width: 140,
      options: [
        { label: '用户端', value: 'user' },
        { label: '官网留言', value: 'site' }
      ]
    },
    {
      name: 'mstatus',
      placeholder: '全部状态',
      type: 'select',
      width: 140,
      options: handleStatusOptions.map((item) => ({
        label: item.label,
        value: String(item.value)
      }))
    }
  ];

  async function handleRead(row: any, reload: () => void) {
    try {
      await markFeedbackRead(row.id);
      EleMessage.success({ message: '已标记为已读', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  /* 处理弹窗（contact_msg_status：id/handle_status/remark） */
  const handleVisible = ref(false);
  const saving = ref(false);
  const handleForm = ref({ id: 0, handle_status: 0, remark: '' });
  const pendingReload = ref<(() => void) | null>(null);

  function openHandle(row: any, reload: () => void) {
    handleForm.value = {
      id: row.id,
      handle_status: Number(row.handle_status ?? 0),
      remark: row.remark ?? ''
    };
    pendingReload.value = reload;
    handleVisible.value = true;
  }

  async function submitHandle() {
    saving.value = true;
    try {
      await setFeedbackStatus(
        handleForm.value.id,
        handleForm.value.handle_status,
        handleForm.value.remark
      );
      EleMessage.success({ message: '操作成功', plain: true });
      handleVisible.value = false;
      pendingReload.value?.();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }
</script>
