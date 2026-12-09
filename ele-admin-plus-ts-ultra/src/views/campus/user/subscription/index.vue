<template>
  <ele-page>
    <ele-card v-loading="loading">
      <el-alert
        title="订阅次数需在微信小程序中补充"
        description="网页端仅展示当前订阅状态与记录；如某类消息次数不足，请打开小程序在对应模板点击「立即订阅」增加次数。"
        type="info"
        show-icon
        :closable="false"
        class="top-alert"
      />

      <el-divider content-position="left">订阅模板与次数</el-divider>
      <el-empty
        v-if="!subscriptions.length && !loading"
        description="暂无订阅模板"
      />
      <el-table v-else :data="subscriptions" border stripe>
        <el-table-column prop="name" label="模板名称" min-width="180" />
        <el-table-column label="场景" width="130">
          <template #default="{ row }">
            {{ sceneTypeText(row.scene_type) }}
          </template>
        </el-table-column>
        <el-table-column label="订阅次数" width="120" align="center">
          <template #default="{ row }">
            <el-tag :type="row.subscribe_count < 2 ? 'danger' : 'success'">
              {{ row.subscribe_count }} 次
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="最近订阅时间" width="180">
          <template #default="{ row }">{{
            row.subscribe_time || '-'
          }}</template>
        </el-table-column>
        <el-table-column prop="description" label="描述" min-width="180" />
      </el-table>

      <el-divider content-position="left">订阅记录</el-divider>
      <div class="toolbar">
        <el-button :loading="logsLoading" @click="loadLogs">刷新记录</el-button>
        <el-button
          type="danger"
          plain
          :loading="clearing"
          @click="handleClearExpired"
        >
          清理过期记录
        </el-button>
      </div>
      <el-table :data="logs" border stripe v-loading="logsLoading">
        <el-table-column label="模板" min-width="180">
          <template #default="{ row }">
            {{ row.template_name || row.template_id || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="110">
          <template #default="{ row }">
            {{ row.action === 'subscribe' ? '订阅' : row.action || '-' }}
          </template>
        </el-table-column>
        <el-table-column
          prop="count_change"
          label="次数变化"
          width="110"
          align="center"
        />
        <el-table-column prop="created_at" label="时间" width="170" />
        <el-table-column label="操作" width="90" align="center">
          <template #default="{ row }">
            <el-button
              link
              type="danger"
              :loading="deletingId === row.id"
              @click="handleDeleteLog(row)"
            >
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-empty
        v-if="!logs.length && !logsLoading"
        description="暂无订阅记录"
      />
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, onMounted } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    getUserSubscriptions,
    getUserSubscriptionLogs,
    deleteSubscriptionLogs
  } from '@/api/campus/user-center';

  const loading = ref(false);
  const logsLoading = ref(false);
  const clearing = ref(false);
  const deletingId = ref<any>(null);
  const subscriptions = ref<any[]>([]);
  const logs = ref<any[]>([]);

  const sceneTypeNames: Record<string, string> = {
    schedule_reminder: '课程提醒',
    grade_notify: '成绩通知',
    power_fee: '电费提醒',
    power_report: '电费报告',
    subscription_alert: '额度提醒'
  };

  function sceneTypeText(sceneType: any) {
    return sceneTypeNames[String(sceneType ?? '')] ?? sceneType ?? '-';
  }

  async function loadSubscriptions() {
    loading.value = true;
    try {
      const data: any = await getUserSubscriptions();
      subscriptions.value = Array.isArray(data?.list) ? data.list : [];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function loadLogs() {
    logsLoading.value = true;
    try {
      const data: any = await getUserSubscriptionLogs({
        page: 1,
        pageSize: 10
      });
      logs.value = Array.isArray(data?.list) ? data.list : [];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      logsLoading.value = false;
    }
  }

  async function handleDeleteLog(row: any) {
    deletingId.value = row.id;
    try {
      await deleteSubscriptionLogs({ id: row.id });
      EleMessage.success({ message: '已删除该条记录', plain: true });
      loadLogs();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      deletingId.value = null;
    }
  }

  async function handleClearExpired() {
    try {
      await ElMessageBox.confirm(
        '确定要清理 5 天前的过期订阅记录吗？',
        '提示',
        { type: 'warning' }
      );
    } catch {
      return;
    }
    clearing.value = true;
    try {
      await deleteSubscriptionLogs({ scope: 'expired' });
      EleMessage.success({ message: '清理完成', plain: true });
      loadLogs();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      clearing.value = false;
    }
  }

  onMounted(() => {
    loadSubscriptions();
    loadLogs();
  });
</script>

<style lang="scss" scoped>
  .top-alert {
    margin-bottom: 8px;
  }

  .toolbar {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
  }
</style>
