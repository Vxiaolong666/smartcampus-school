<template>
  <div>
    <CampusCrud
      :columns="columns"
      :fetch-list="loadModes"
      :delete-api="(row: any) => deleteScheduleMode(row.id)"
    >
      <template #toolbar-extra>
        <el-button type="primary" @click="openAdd">新增模式</el-button>
      </template>
      <template #row-extra="{ row, reload }">
        <el-button
          link
          type="primary"
          size="small"
          @click="openEdit(row, reload)"
        >
          编辑
        </el-button>
        <el-button
          v-if="Number(row.is_default) !== 1"
          link
          type="warning"
          size="small"
          @click="handleSetDefault(row, reload)"
        >
          设为默认
        </el-button>
      </template>
    </CampusCrud>

    <!-- 新增/编辑课程模式（含节次配置，复刻旧 schedule_time.php） -->
    <ele-modal
      v-model="dialogVisible"
      :title="editingId ? '编辑课程模式' : '新增课程模式'"
      width="min(760px, 94vw)"
      append-to-body
      destroy-on-close
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
    >
      <el-form
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : '110px'"
      >
        <el-form-item label="模式名称" required>
          <el-input
            v-model="form.mode_name"
            clearable
            placeholder="如 标准作息"
          />
        </el-form-item>
        <el-form-item label="教务模式">
          <el-select
            v-model="form.mode_id"
            clearable
            placeholder="选择教务课程模式（可空）"
            style="width: 100%"
          >
            <el-option
              v-for="opt in modeOptions"
              :key="String(opt.value)"
              :label="opt.label"
              :value="opt.value"
            />
          </el-select>
        </el-form-item>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="排序">
              <el-input-number
                v-model="form.sort_order"
                controls-position="right"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="设为默认">
              <el-switch
                v-model="form.is_default"
                :active-value="1"
                :inactive-value="0"
              />
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="节次配置">
          <div style="width: 100%">
            <el-table :data="periods" border size="small">
              <el-table-column label="节次名称" min-width="140">
                <template #default="{ row }">
                  <el-input v-model="row.name" placeholder="如 第1节" />
                </template>
              </el-table-column>
              <el-table-column label="开始" width="150">
                <template #default="{ row }">
                  <el-time-picker
                    v-model="row.start"
                    format="HH:mm"
                    value-format="HH:mm"
                    placeholder="08:00"
                    style="width: 100%"
                  />
                </template>
              </el-table-column>
              <el-table-column label="结束" width="150">
                <template #default="{ row }">
                  <el-time-picker
                    v-model="row.end"
                    format="HH:mm"
                    value-format="HH:mm"
                    placeholder="08:45"
                    style="width: 100%"
                  />
                </template>
              </el-table-column>
              <el-table-column label="操作" width="80" align="center">
                <template #default="{ $index }">
                  <el-button
                    link
                    type="danger"
                    size="small"
                    @click="periods.splice($index, 1)"
                  >
                    删除
                  </el-button>
                </template>
              </el-table-column>
            </el-table>
            <el-button
              size="small"
              style="margin-top: 10px"
              @click="addPeriodRow"
            >
              添加一节
            </el-button>
          </div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave">
          保存
        </el-button>
      </template>
    </ele-modal>
  </div>
</template>

<script lang="ts" setup>
  import { ref, reactive, onMounted } from 'vue';
  import { useMobile } from '@/utils/use-mobile';

  const { mobile } = useMobile();
  import { EleMessage } from 'ele-admin-plus';
  import CampusCrud from '@/components/campus/CampusCrud.vue';
  import type { CampusColumn } from '@/api/campus/model';
  import {
    deleteScheduleMode,
    getScheduleModes,
    getScheduleTimeDetail,
    saveScheduleMode as saveModeApi,
    setDefaultScheduleMode
  } from '@/api/campus/admin-config';

  interface PeriodRow {
    name: string;
    start: string;
    end: string;
  }

  const modeOptions = ref<{ label: string; value: string }[]>([]);
  const defaultPeriodsCache = ref<PeriodRow[]>([]);

  const columns: CampusColumn[] = [
    { prop: 'id', label: 'ID', width: 70, align: 'center' },
    { prop: 'mode_name', label: '模式名称', minWidth: 160 },
    { prop: 'mode_id', label: '教务模式ID', width: 140 },
    {
      prop: 'is_default',
      label: '默认',
      width: 90,
      align: 'center',
      type: 'tag',
      tagMap: {
        '1': { label: '默认', type: 'success' },
        '0': { label: '否', type: 'info' }
      }
    },
    { prop: 'period_count', label: '节次数', width: 90, align: 'center' },
    { prop: 'period_range', label: '节次时间范围', minWidth: 170 },
    { prop: 'sort_order', label: '排序', width: 80, align: 'center' },
    { prop: 'updated_at', label: '更新时间', width: 170 }
  ];

  async function loadModes() {
    const d: any = await getScheduleModes();
    const opts = Array.isArray(d?.modeOptions) ? d.modeOptions : [];
    modeOptions.value = opts.map((m: any) => ({
      label: m.kbjcmsmc ?? m.name ?? String(m.kbjcmsid ?? ''),
      value: String(m.kbjcmsid ?? '')
    }));
    if (Array.isArray(d?.defaultPeriods)) {
      defaultPeriodsCache.value = d.defaultPeriods;
    }
    const list = Array.isArray(d?.list) ? d.list : [];
    return { list, count: Number(d?.count ?? list.length) };
  }

  /* 新增/编辑弹窗 */
  const dialogVisible = ref(false);
  const saving = ref(false);
  const editingId = ref(0);
  const pendingReload = ref<(() => void) | null>(null);
  const form = reactive({
    mode_name: '',
    mode_id: '',
    sort_order: 0,
    is_default: 0
  });
  const periods = ref<PeriodRow[]>([]);

  function clonePeriods(rows: any[]): PeriodRow[] {
    return (Array.isArray(rows) ? rows : []).map((r: any) => ({
      name: r?.name ?? '',
      start: r?.start ?? '',
      end: r?.end ?? ''
    }));
  }

  function resetForm() {
    editingId.value = 0;
    form.mode_name = '';
    form.mode_id = '';
    form.sort_order = 0;
    form.is_default = 0;
    periods.value = clonePeriods(defaultPeriodsCache.value);
    if (!periods.value.length) {
      periods.value = [{ name: '第1节', start: '08:00', end: '08:45' }];
    }
  }

  async function openAdd() {
    resetForm();
    pendingReload.value = null;
    dialogVisible.value = true;
  }

  async function openEdit(row: any, reload: () => void) {
    try {
      const d: any = await getScheduleTimeDetail(Number(row.id));
      const mode = d?.mode ?? {};
      editingId.value = Number(mode.id ?? row.id);
      form.mode_name = mode.mode_name ?? row.mode_name ?? '';
      form.mode_id = mode.mode_id ?? row.mode_id ?? '';
      form.sort_order = Number(mode.sort_order ?? row.sort_order ?? 0);
      form.is_default = Number(mode.is_default ?? row.is_default ?? 0);
      const src =
        Array.isArray(mode.periods) && mode.periods.length
          ? mode.periods
          : (d?.defaultPeriods ?? row.periods ?? []);
      periods.value = clonePeriods(src);
      pendingReload.value = reload;
      dialogVisible.value = true;
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  function addPeriodRow() {
    const n = periods.value.length + 1;
    periods.value.push({ name: `第${n}节`, start: '', end: '' });
  }

  async function handleSave() {
    if (!form.mode_name.trim()) {
      EleMessage.warning({ message: '请输入模式名称', plain: true });
      return;
    }
    const rows = periods.value
      .map((r) => ({
        name: r.name.trim(),
        start: r.start.trim(),
        end: r.end.trim()
      }))
      .filter((r) => r.name && r.start && r.end);
    saving.value = true;
    try {
      await saveModeApi({
        id: editingId.value,
        mode_name: form.mode_name.trim(),
        mode_id: form.mode_id,
        is_default: form.is_default,
        sort_order: form.sort_order,
        periods: rows
      });
      EleMessage.success({ message: '保存成功', plain: true });
      dialogVisible.value = false;
      pendingReload.value?.();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  async function handleSetDefault(row: any, reload: () => void) {
    try {
      await setDefaultScheduleMode(row.id);
      EleMessage.success({ message: '已设为默认模式', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  onMounted(() => {
    loadModes().catch(() => {});
  });
</script>
