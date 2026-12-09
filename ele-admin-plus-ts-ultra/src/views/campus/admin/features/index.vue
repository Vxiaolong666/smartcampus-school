<template>
  <ele-page>
    <ele-card>
      <el-tabs v-model="activeTab">
        <!-- 功能开关列表：复刻 feature_settings.php 功能表格（toggle_feature_status/update_feature_setting/delete_feature_setting/add_feature_setting/toggle_feature_follow） -->
        <el-tab-pane label="功能开关" name="features">
          <CampusCrud
            :columns="columns"
            :search-fields="searchFields"
            :form-fields="formFields"
            :fetch-list="listFeatures"
            :create-api="addFeatureSetting"
            :update-api="updateFeatureSetting"
            :delete-api="(row: any) => deleteFeatureSetting(row.id)"
            :switch-api="
              (row: any, value: number) => toggleFeatureStatus(row.id, value)
            "
            add-title="添加功能标识"
            add-dialog-title="添加功能标识"
            edit-dialog-title="编辑功能设置"
            dialog-width="760px"
          >
            <template #row-extra="{ row }">
              <!-- 「跟随总开关」快捷切换：CampusCrud 的 switchApi 只回传 (row, value) 不带列 prop，
                   无法区分状态列与跟随列，故跟随开关在此按列显式调用 toggle_feature_follow，
                   状态列则走 CampusCrud switchApi -> toggle_feature_status（见上方 switch-api）。 -->
              <el-switch
                :model-value="Number(row.follow_global) === 1"
                title="跟随总开关"
                @change="(val: any) => handleFollow(row, val ? 1 : 0)"
              />
            </template>
          </CampusCrud>
        </el-tab-pane>

        <!-- AI 禁用行为：旧页为单选（mask/redirect，feature_settings.php:116-128），
             存储于 wx_ai_chat 行 disabled_action 列，故用 CampusForm + 单选下拉维护 -->
        <el-tab-pane label="AI 禁用行为" name="ai">
          <CampusForm
            :fields="aiFields"
            :load-api="getAiDisabledAction"
            :save-api="
              (data: any) => saveAiDisabledAction(data.disabled_action)
            "
          />
        </el-tab-pane>

        <!-- 全局公告：保留标识 global_announcement 一行（is_enabled/announcement/announcement_type） -->
        <el-tab-pane label="全局公告" name="global">
          <CampusForm
            :fields="globalFields"
            :load-api="getGlobalAnnouncement"
            :save-api="saveGlobalAnnouncement"
          />
        </el-tab-pane>
      </el-tabs>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref } from 'vue';
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import CampusForm from '@/components/campus/CampusForm.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField
  } from '@/api/campus/model';
  import {
    addFeatureSetting,
    deleteFeatureSetting,
    getAiDisabledAction,
    getGlobalAnnouncement,
    listFeatures,
    saveAiDisabledAction,
    saveGlobalAnnouncement,
    toggleFeatureFollow,
    toggleFeatureStatus,
    updateFeatureSetting
  } from '@/api/campus/admin-ops';

  const activeTab = ref('features');

  const announcementTypeOptions = [
    { label: '信息（蓝色）', value: 'info' },
    { label: '成功（绿色）', value: 'success' },
    { label: '警告（黄色）', value: 'warning' },
    { label: '危险（红色）', value: 'danger' }
  ];

  // 列字段与旧页 feature_settings.php 功能表格一致（排除 global_announcement 行，后端已过滤）
  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'feature_name', label: '功能名称', minWidth: 140 },
    { prop: 'feature_key', label: '功能标识', minWidth: 130 },
    {
      prop: 'is_enabled',
      label: '状态',
      width: 90,
      align: 'center',
      type: 'switch'
    },
    { prop: 'announcement', label: '公告内容', minWidth: 200 },
    {
      prop: 'announcement_type',
      label: '公告类型',
      width: 100,
      align: 'center',
      type: 'tag',
      tagMap: {
        info: { label: '信息', type: 'info' },
        success: { label: '成功', type: 'success' },
        warning: { label: '警告', type: 'warning' },
        danger: { label: '危险', type: 'danger' }
      }
    },
    {
      prop: 'follow_global',
      label: '跟随总开关',
      width: 110,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '跟随', type: 'primary' },
        '0': { label: '不跟随', type: 'info' }
      }
    },
    { prop: 'updated_at', label: '更新时间', width: 170 }
  ];

  const searchFields: CampusSearchField[] = [
    { name: 'keyword', placeholder: '功能名称/标识', width: 200 },
    {
      name: 'is_enabled',
      placeholder: '全部状态',
      type: 'select',
      width: 140,
      options: [
        { label: '已启用', value: '1' },
        { label: '已禁用', value: '0' }
      ]
    }
  ];

  /**
   * 新增/编辑共用表单（CampusCrud 同一份 formFields 驱动两个弹窗）：
   * - 新增读 feature_name/feature_key/is_enabled/announcement/announcement_type/follow_global
   *   （Ajax.php:833-839）；
   * - 编辑只读 id/is_enabled/announcement/announcement_type/follow_global（Ajax.php:776-781，
   *   旧编辑弹窗中名称/标识为只读且不提交，此处一并展示但更新接口不发送）。
   */
  const formFields: CampusField[] = [
    {
      name: 'feature_name',
      label: '功能名称',
      required: true,
      span: 12,
      placeholder: '如：网页端 AI 对话',
      tooltip: '仅新增时生效，编辑不修改名称'
    },
    {
      name: 'feature_key',
      label: '功能标识',
      required: true,
      span: 12,
      placeholder: '如：web_ai_chat',
      tooltip: '仅字母、数字、下划线、短横线；仅新增时生效'
    },
    {
      name: 'is_enabled',
      label: '功能状态',
      type: 'switch',
      span: 12,
      defaultValue: 1,
      tooltip: '禁用后用户将无法访问该功能'
    },
    {
      name: 'follow_global',
      label: '跟随总开关',
      type: 'switch',
      span: 12,
      defaultValue: 1,
      tooltip: '关闭后不受总公告影响，始终显示自己的公告'
    },
    {
      name: 'announcement',
      label: '公告内容',
      type: 'textarea',
      rows: 3,
      placeholder: '留空则不显示公告'
    },
    {
      name: 'announcement_type',
      label: '公告类型',
      type: 'select',
      span: 12,
      options: announcementTypeOptions,
      defaultValue: 'info'
    }
  ];

  /** 跟随总开关快捷切换（toggle_feature_follow：id/follow_global）；成功后行内即时更新标签，失败保持原值 */
  async function handleFollow(row: any, value: number) {
    try {
      await toggleFeatureFollow(row.id, value);
      row.follow_global = value;
      EleMessage.success({ message: '保存成功', plain: true });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  /* ============ AI 禁用行为（wx_ai_chat.disabled_action：mask/redirect 单值） ============ */

  const aiFields: CampusField[] = [
    {
      name: 'disabled_action',
      label: '未启用时的处理方式',
      type: 'select',
      required: true,
      span: 12,
      defaultValue: 'redirect',
      options: [
        { label: '页面直接展示遮罩', value: 'mask' },
        { label: '跳转到用电统计页', value: 'redirect' }
      ],
      tooltip:
        '功能标识 wx_ai_chat（微信小程序端 AI 对话）未启用时底部 Tab 的处理方式；遮罩=Tab 显示「AI助手」并在页内提示，跳转=Tab 改为「用电统计」'
    }
  ];

  /* ============ 全局公告（global_announcement 行） ============ */

  // announce 校验（开启时必填）由后端 save_global_announcement 负责，故此处不设 required
  const globalFields: CampusField[] = [
    {
      name: 'is_enabled',
      label: '总公告开关',
      type: 'switch',
      span: 12,
      defaultValue: 0,
      tooltip: '开启后，勾选了「跟随总开关」的功能页面统一显示下方公告'
    },
    {
      name: 'announcement_type',
      label: '公告类型',
      type: 'select',
      span: 12,
      options: announcementTypeOptions,
      defaultValue: 'info'
    },
    {
      name: 'announcement',
      label: '公告内容',
      type: 'textarea',
      rows: 3,
      span: 24,
      placeholder: '开启后所有页面统一显示该公告；开启状态下留空不生效'
    }
  ];
</script>
