<template>
  <FeatureGate feature-key="push_notification">
    <ele-page>
      <ele-card v-loading="loading">
        <el-empty
          v-if="!bindings.length && !loading"
          description="尚未绑定宿舍，请先绑定宿舍后再设置推送"
        />
        <template v-else>
          <el-form label-width="130px" @submit.prevent="">
            <el-form-item label="宿舍">
              <el-select
                v-model="selectedBindingId"
                filterable
                placeholder="请选择宿舍"
                style="width: 320px"
                @change="applyBinding"
              >
                <el-option
                  v-for="b in bindings"
                  :key="String(b.binding_id)"
                  :label="bindingLabel(b)"
                  :value="b.binding_id"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="启用推送">
              <el-switch
                v-model="form.is_enabled"
                :active-value="1"
                :inactive-value="0"
              />
            </el-form-item>
            <el-form-item label="推送方式">
              <el-checkbox-group v-model="form.push_types">
                <el-checkbox value="wechat">微信</el-checkbox>
                <el-checkbox value="email">邮件</el-checkbox>
              </el-checkbox-group>
            </el-form-item>
            <el-form-item label="通知类型">
              <el-checkbox-group v-model="form.notify_types">
                <el-checkbox value="daily_summary">每日汇总</el-checkbox>
                <el-checkbox value="balance_low">余额偏低</el-checkbox>
                <el-checkbox value="balance_critical">余额严重不足</el-checkbox>
                <el-checkbox value="arrears">欠费提醒</el-checkbox>
              </el-checkbox-group>
            </el-form-item>
            <el-form-item label="余额偏低阈值">
              <el-input-number
                v-model="form.balance_low_threshold"
                :min="0"
                controls-position="right"
              />
              <span class="unit-text">（度/元，低于该值提醒）</span>
            </el-form-item>
            <el-form-item label="余额严重阈值">
              <el-input-number
                v-model="form.balance_critical_threshold"
                :min="0"
                controls-position="right"
              />
              <span class="unit-text">（度/元，低于该值严重提醒）</span>
            </el-form-item>
            <el-form-item>
              <el-button type="primary" :loading="saving" @click="handleSave">
                保存设置
              </el-button>
            </el-form-item>
          </el-form>
        </template>

        <el-divider content-position="left">推送日志</el-divider>
        <div class="toolbar">
          <el-button :loading="logsLoading" @click="loadLogs"
            >刷新日志</el-button
          >
          <el-button
            type="danger"
            plain
            :loading="clearing"
            @click="handleClearExpired"
          >
            清理过期日志
          </el-button>
        </div>
        <el-table :data="logs" border stripe v-loading="logsLoading">
          <el-table-column prop="title" label="标题" min-width="180" />
          <el-table-column
            prop="content"
            label="内容"
            min-width="240"
            show-overflow-tooltip
          />
          <el-table-column label="状态" width="100" align="center">
            <template #default="{ row }">
              <el-tag
                :type="Number(row.status) === 1 ? 'success' : 'danger'"
                size="small"
              >
                {{ Number(row.status) === 1 ? '已发送' : '失败' }}
              </el-tag>
            </template>
          </el-table-column>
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
          description="暂无推送日志"
        />
      </ele-card>
    </ele-page>
  </FeatureGate>
</template>

<script lang="ts" setup>
  import FeatureGate from '@/views/campus/user/components/FeatureGate.vue';
  import { ref, reactive, onMounted } from 'vue';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    getPushSettings,
    savePushSettings,
    deletePushLogs,
    getUserPushLogs
  } from '@/api/campus/user-center';

  const loading = ref(false);
  const saving = ref(false);
  const logsLoading = ref(false);
  const clearing = ref(false);
  const deletingId = ref<any>(null);
  const bindings = ref<any[]>([]);
  const logs = ref<any[]>([]);
  const selectedBindingId = ref<any>('');

  const form = reactive({
    is_enabled: 0,
    push_types: ['wechat'] as string[],
    notify_types: [
      'daily_summary',
      'balance_low',
      'balance_critical',
      'arrears'
    ] as string[],
    balance_low_threshold: 30,
    balance_critical_threshold: 10
  });

  function bindingLabel(b: any) {
    // get_push_settings 返回 school_area_no/building/room（无校区名称字段）
    const place = [b.school_area || b.school_area_no, b.building, b.room]
      .filter(Boolean)
      .join(' ');
    const name = b.alias || place || String(b.room_num ?? '');
    return Number(b.is_default) === 1 ? `${name}（默认）` : name;
  }

  function splitValues(value: any): string[] {
    return String(value ?? '')
      .split(',')
      .map((v) => v.trim())
      .filter(Boolean);
  }

  function applyBinding() {
    const binding = bindings.value.find(
      (b) => String(b.binding_id) === String(selectedBindingId.value)
    );
    if (!binding) return;
    form.is_enabled = Number(binding.is_enabled) === 1 ? 1 : 0;
    form.push_types = splitValues(binding.push_types || 'wechat');
    form.notify_types = splitValues(binding.notify_types);
    form.balance_low_threshold = Number(binding.balance_low_threshold ?? 30);
    form.balance_critical_threshold = Number(
      binding.balance_critical_threshold ?? 10
    );
  }

  async function load() {
    loading.value = true;
    try {
      const data: any = await getPushSettings();
      bindings.value = Array.isArray(data?.bindings) ? data.bindings : [];
      const first = bindings.value[0];
      if (first) {
        selectedBindingId.value = first.binding_id;
        applyBinding();
      }
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function loadLogs() {
    logsLoading.value = true;
    try {
      const data: any = await getUserPushLogs({ page: 1, pageSize: 10 });
      logs.value = Array.isArray(data?.list) ? data.list : [];
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      logsLoading.value = false;
    }
  }

  async function handleSave() {
    if (!selectedBindingId.value) {
      EleMessage.error({ message: '请选择宿舍', plain: true });
      return;
    }
    saving.value = true;
    try {
      await savePushSettings({
        dormitory_binding_id: selectedBindingId.value,
        push_types: form.push_types.join(',') || 'wechat',
        notify_types: form.notify_types.join(','),
        balance_low_threshold: form.balance_low_threshold,
        balance_critical_threshold: form.balance_critical_threshold,
        is_enabled: form.is_enabled
      });
      EleMessage.success({ message: '保存成功', plain: true });
      load();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  async function handleDeleteLog(row: any) {
    deletingId.value = row.id;
    try {
      await deletePushLogs({ id: row.id });
      EleMessage.success({ message: '已删除该条日志', plain: true });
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
        '确定要清理 5 天前的过期推送日志吗？',
        '提示',
        {
          type: 'warning'
        }
      );
    } catch {
      return;
    }
    clearing.value = true;
    try {
      await deletePushLogs({ scope: 'expired' });
      EleMessage.success({ message: '清理完成', plain: true });
      loadLogs();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      clearing.value = false;
    }
  }

  onMounted(() => {
    load();
    loadLogs();
  });
</script>

<style lang="scss" scoped>
  .toolbar {
    display: flex;
    gap: 8px;
    margin-bottom: 12px;
  }

  .unit-text {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    margin-left: 8px;
  }
</style>
