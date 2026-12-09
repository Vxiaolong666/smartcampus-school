<template>
  <ele-page>
    <ele-card>
      <el-tabs v-model="activeTab">
        <!-- 消息模板：复刻 subscription_manage.php「消息模板」Tab（save_wx_template/delete_wx_template） -->
        <el-tab-pane label="消息模板" name="templates">
          <CampusCrud
            :columns="templateColumns"
            :search-fields="templateSearchFields"
            :form-fields="templateFormFields"
            :fetch-list="listWxTemplates"
            :create-api="saveWxTemplate"
            :update-api="saveWxTemplate"
            :delete-api="(row: any) => deleteWxTemplate(row.id)"
            add-title="添加模板"
            add-dialog-title="添加模板"
            edit-dialog-title="编辑模板"
            dialog-width="820px"
          />
        </el-tab-pane>

        <!-- 用户订阅：复刻「用户订阅」Tab 的列表与增加/重置次数
             「增加」复用 CampusCrud 的编辑按钮（edit-title=增加）：其弹窗字段 count/remark
             与 Ajax add_subscription_count 的 id/count/remark 对齐（列表下发 count=1 默认值）；
             「重置」为行内按钮调 reset_subscription_count。 -->
        <el-tab-pane label="用户订阅" name="subscriptions">
          <CampusCrud
            :columns="subscriptionColumns"
            :search-fields="subscriptionSearchFields"
            :form-fields="addCountFields"
            :fetch-list="fetchSubscriptions"
            :update-api="handleAddCountSubmit"
            edit-title="增加"
            edit-dialog-title="增加订阅次数"
            dialog-width="480px"
          >
            <template #row-extra="{ row, reload }">
              <el-button
                link
                type="danger"
                size="small"
                @click="handleReset(row, reload)"
              >
                重置
              </el-button>
            </template>
          </CampusCrud>
        </el-tab-pane>

        <!-- 订阅日志：只读，走 admin_ops.php 的 subscription/log/page（等价复刻旧 get_subscription_logs） -->
        <el-tab-pane label="订阅日志" name="logs">
          <CampusCrud
            :columns="logColumns"
            :fetch-list="listSubscriptionLogs"
          />
        </el-tab-pane>
      </el-tabs>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    addSubscriptionCount,
    deleteWxTemplate,
    listSubscriptionLogs,
    listSubscriptions,
    listWxTemplates,
    resetSubscriptionCount,
    saveWxTemplate
  } from '@/api/campus/admin-ops';

  const activeTab = ref('templates');

  /* ============ 消息模板 ============ */

  // 场景类型映射与旧页 subscription_manage.php:51-57 的 $sceneTypeNames 一致
  const sceneTypeOptions = [
    { label: '课程提醒', value: 'schedule_reminder' },
    { label: '成绩通知', value: 'grade_notify' },
    { label: '电费提醒', value: 'power_fee' },
    { label: '电费报告', value: 'power_report' },
    { label: '额度提醒', value: 'subscription_alert' }
  ];

  const templateColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'name', label: '模板名称', minWidth: 140 },
    { prop: 'template_id', label: '模板ID', minWidth: 180 },
    {
      prop: 'scene_type',
      label: '场景类型',
      width: 120,
      align: 'center',
      type: 'tag',
      tagMap: {
        schedule_reminder: { label: '课程提醒', type: 'primary' },
        grade_notify: { label: '成绩通知', type: 'success' },
        power_fee: { label: '电费提醒', type: 'warning' },
        power_report: { label: '电费报告', type: 'info' },
        subscription_alert: { label: '额度提醒', type: 'danger' }
      }
    },
    { prop: 'description', label: '描述', minWidth: 160 },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '启用', type: 'success' },
        '0': { label: '禁用', type: 'info' }
      }
    }
  ];

  const templateSearchFields: CampusSearchField[] = [
    { name: 'name', placeholder: '模板名称' },
    { name: 'template_id', placeholder: '模板ID' },
    {
      name: 'status',
      placeholder: '全部状态',
      type: 'select',
      width: 130,
      options: [
        { label: '启用', value: '1' },
        { label: '禁用', value: '0' }
      ]
    }
  ];

  // 表单字段与旧页模板弹窗 name 一致（subscription_manage.php:379-422，与 Ajax.php:1034-1041 对齐）
  const templateFormFields: CampusField[] = [
    {
      name: 'template_id',
      label: '模板ID',
      required: true,
      span: 12,
      placeholder: '微信订阅消息模板ID'
    },
    {
      name: 'name',
      label: '模板名称',
      required: true,
      span: 12,
      placeholder: '如：课程提醒模板'
    },
    {
      name: 'scene_type',
      label: '场景类型',
      type: 'select',
      required: true,
      span: 12,
      options: sceneTypeOptions,
      placeholder: '请选择场景类型'
    },
    {
      name: 'status',
      label: '状态',
      type: 'switch',
      span: 12,
      defaultValue: 1
    },
    { name: 'description', label: '模板描述', placeholder: '可选' },
    {
      name: 'fields',
      label: '字段配置(JSON)',
      type: 'textarea',
      rows: 3,
      placeholder: '[{"field":"thing8","name":"课程名称","type":"thing"}]'
    },
    {
      name: 'default_data',
      label: '默认消息数据(JSON)',
      type: 'textarea',
      rows: 3,
      placeholder: '{"thing8":{"value":"测试内容"}}'
    }
  ];

  /* ============ 用户订阅 ============ */

  const subscriptionColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户信息',
      minWidth: 160,
      formatter: (row) =>
        `${row.username || '未知'}${row.nickname ? `（${row.nickname}）` : ''}`
    },
    {
      prop: 'template_name',
      label: '模板名称',
      minWidth: 140,
      formatter: (row) => row.template_name || row.template_id || '-'
    },
    { prop: 'subscribe_count', label: '剩余次数', width: 100, align: 'center' },
    {
      prop: 'subscribe_time',
      label: '最后订阅时间',
      width: 170,
      formatter: (row) => row.subscribe_time || '-'
    },
    {
      prop: 'status',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '有效', type: 'success' },
        '0': { label: '无效', type: 'info' }
      }
    }
  ];

  // 筛选参数与旧页一致：keyword（用户名/昵称/OpenID）、template（template_id 精确值）
  const subscriptionSearchFields: CampusSearchField[] = [
    { name: 'keyword', placeholder: '用户名/昵称/OpenID', width: 200 },
    { name: 'template', placeholder: '模板ID' }
  ];

  // 增加次数弹窗字段：Ajax.php:1285-1287 的 id（行主键自动带入）/count/remark
  const addCountFields: CampusField[] = [
    {
      name: 'count',
      label: '增加次数',
      type: 'number',
      required: true,
      tooltip: '必须为大于 0 的整数'
    },
    { name: 'remark', label: '备注', placeholder: '可选' }
  ];

  /** 订阅列表拉取时为每行预填增加次数弹窗默认值（count=1，对应旧弹窗默认 1） */
  async function fetchSubscriptions(params: Record<string, any>) {
    const res = await listSubscriptions(params);
    (res.list ?? []).forEach((row: any) => {
      row.count = 1;
      row.remark = '';
    });
    return res;
  }

  async function handleAddCountSubmit(data: Record<string, any>) {
    const count = Number(data.count);
    if (!count || count < 1) {
      return Promise.reject(new Error('请输入有效的增加次数'));
    }
    return addSubscriptionCount(data.id, count, data.remark ?? '');
  }

  /** 重置次数：旧页为二次确认后调 reset_subscription_count（只传订阅行 id） */
  async function handleReset(row: any, reload: () => void) {
    try {
      await ElMessageBox.confirm(
        `确定要重置用户「${row.username || '该用户'}」的订阅次数为 0 吗？`,
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    try {
      await resetSubscriptionCount(row.id);
      EleMessage.success({ message: '重置成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  /* ============ 订阅日志（只读） ============ */

  // action_name 由后端按旧 Ajax.php:1346-1350 的映射拼装，与旧页日志表列一致
  const logColumns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    {
      prop: 'username',
      label: '用户',
      minWidth: 140,
      formatter: (row) =>
        `${row.username || '未知'}${row.nickname ? `（${row.nickname}）` : ''}`
    },
    {
      prop: 'template_name',
      label: '模板',
      minWidth: 140,
      formatter: (row) => row.template_name || row.template_id || '-'
    },
    { prop: 'action_name', label: '操作类型', width: 120, align: 'center' },
    {
      prop: 'count_change',
      label: '次数变化',
      width: 100,
      align: 'center',
      formatter: (row) => {
        if (
          row.count_change === undefined ||
          row.count_change === null ||
          row.count_change === ''
        ) {
          return '-';
        }
        const n = Number(row.count_change);
        return n > 0 ? `+${n}` : String(row.count_change);
      }
    },
    { prop: 'created_at', label: '时间', width: 170 }
  ];
</script>
