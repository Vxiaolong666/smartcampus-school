<template>
  <ele-page hide-footer :flex-table="flexTable">
    <!-- 搜索区：使用框架卡片 + 行内表单 -->
    <ele-card v-if="searchFields.length" :body-style="{ paddingBottom: '2px' }">
      <el-form inline @submit.prevent="" @keyup.enter="handleSearch">
        <el-form-item
          v-for="field in searchFields"
          :key="field.name"
          :label="field.placeholder ? void 0 : field.name"
        >
          <el-time-picker
            v-if="field.type === 'time'"
            v-model="query[field.name]"
            :format="searchTimeFormat(field)"
            :value-format="searchTimeFormat(field)"
            :placeholder="field.placeholder || '请选择时间'"
            clearable
            :style="{ width: fieldWidth(field.width) }"
          />
          <el-date-picker
            v-else-if="isDateSearchField(field)"
            v-model="query[field.name]"
            :type="searchDatePickerType(field)"
            :format="searchDateValueFormat(field)"
            :value-format="searchDateValueFormat(field)"
            :placeholder="
              field.type === 'daterange'
                ? void 0
                : field.placeholder || '请选择'
            "
            :start-placeholder="
              field.type === 'daterange'
                ? field.placeholder || '开始日期'
                : void 0
            "
            :end-placeholder="field.type === 'daterange' ? '结束日期' : void 0"
            clearable
            :style="{ width: fieldWidth(field.width) }"
          />
          <el-select
            v-else-if="field.type === 'select'"
            v-model="query[field.name]"
            clearable
            :placeholder="field.placeholder || '请选择'"
            :style="{ width: fieldWidth(field.width) }"
          >
            <el-option
              v-for="opt in field.options || []"
              :key="String(opt.value)"
              :label="opt.label"
              :value="opt.value"
            />
          </el-select>
          <el-input
            v-else
            v-model="query[field.name]"
            clearable
            :placeholder="field.placeholder || '请输入'"
            :style="{ width: fieldWidth(field.width) }"
          />
        </el-form-item>
        <el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            class="ele-btn-icon"
            @click="handleSearch"
          >
            查询
          </el-button>
          <el-button
            :icon="RefreshLeft"
            class="ele-btn-icon"
            @click="handleReset"
          >
            重置
          </el-button>
        </el-form-item>
      </el-form>
    </ele-card>

    <!-- 表格区：使用框架高级表格 -->
    <ele-card :body-style="{ padding: '10px' }" :flex-table="flexTable">
      <ele-pro-table
        ref="tableRef"
        :columns="tableColumns"
        :datasource="datasource"
        :row-key="rowKey"
        v-model:selections="selections"
        :load-on-created="immediate"
        :show-overflow-tooltip="true"
        :border="true"
        :stripe="true"
        :pagination="{ pageSize: pageSize }"
        highlight-current-row
      >
        <template #toolbar>
          <el-button
            v-if="showAddButton"
            type="primary"
            :icon="Plus"
            class="ele-btn-icon"
            @click="openAdd"
          >
            {{ addTitle }}
          </el-button>
          <slot name="toolbar-extra" :reload="reload"></slot>
        </template>
        <!-- 动态列插槽：根据列类型渲染 -->
        <template #campus-cell="{ row, column }">
          <el-switch
            v-if="getColumn(column.property)?.type === 'switch'"
            :model-value="Number(row[column.property]) === 1"
            @change="
              (val: any) => handleSwitch(row, getColumn(column.property)!, val)
            "
          />
          <el-image
            v-else-if="
              getColumn(column.property)?.type === 'image' &&
              row[column.property]
            "
            :src="row[column.property]"
            :preview-src-list="[row[column.property]]"
            fit="cover"
            style="width: 40px; height: 40px; border-radius: 4px"
          />
          <span v-else-if="getColumn(column.property)?.type === 'image'"
            >-</span
          >
          <span
            v-else-if="getColumn(column.property)?.type === 'password'"
            class="campus-password"
          >
            {{
              visiblePasswords.has(String(row[rowKey]))
                ? row[column.property]
                : '••••••'
            }}
            <el-button
              link
              size="small"
              :icon="visiblePasswords.has(String(row[rowKey])) ? Hide : View"
              @click="togglePassword(row)"
            >
              {{ visiblePasswords.has(String(row[rowKey])) ? '隐藏' : '显示' }}
            </el-button>
          </span>
          <el-tag
            v-else-if="getColumn(column.property)?.type === 'tag'"
            :type="
              (getColumn(column.property)?.tagMap?.[
                String(row[column.property])
              ]?.type as any) || 'info'
            "
          >
            {{
              getColumn(column.property)?.tagMap?.[String(row[column.property])]
                ?.label ??
              row[column.property] ??
              '-'
            }}
          </el-tag>
          <span v-else>{{ row[column.property] ?? '-' }}</span>
        </template>
        <!-- 操作列 -->
        <template #action="{ row }">
          <el-button
            v-if="showEditButton"
            link
            type="primary"
            @click="openEdit(row)"
          >
            编辑
          </el-button>
          <slot name="row-extra" :row="row" :reload="reload"></slot>
          <el-button
            v-if="showDeleteButton"
            link
            type="danger"
            @click="handleDelete(row)"
          >
            删除
          </el-button>
        </template>
      </ele-pro-table>
    </ele-card>

    <!-- 新增/编辑弹窗：使用框架弹窗 -->
    <ele-modal
      v-model="dialogVisible"
      :title="editing ? editDialogTitle : addDialogTitle"
      :width="dialogWidth"
      :responsive="true"
      :body-style="{ maxHeight: '70vh', overflowY: 'auto' }"
      :close-on-click-modal="false"
      destroy-on-close
      @closed="resetForm"
    >
      <el-form
        ref="formRef"
        :model="formData"
        :rules="rules"
        :label-position="mobile ? 'top' : 'right'"
        :label-width="mobile ? void 0 : dialogLabelWidth"
        @submit.prevent=""
      >
        <el-row :gutter="16">
          <el-col
            v-for="field in formFields"
            :key="field.name"
            :xs="24"
            :sm="24"
            :md="field.span || 24"
          >
            <el-form-item :label="field.label" :prop="field.name">
              <el-input
                v-if="!field.type || field.type === 'input'"
                v-model="formData[field.name]"
                clearable
                :placeholder="field.placeholder"
              />
              <el-input
                v-else-if="field.type === 'password'"
                v-model="formData[field.name]"
                show-password
                clearable
                :placeholder="field.placeholder"
              />
              <el-input
                v-else-if="field.type === 'textarea'"
                v-model="formData[field.name]"
                type="textarea"
                :rows="field.rows || 4"
                :placeholder="field.placeholder"
              />
              <EasyMdeEditor
                v-else-if="field.type === 'markdown'"
                v-model="formData[field.name]"
                :upload-api="field.uploadApi"
                :placeholder="field.placeholder"
              />
              <el-input-number
                v-else-if="field.type === 'number'"
                v-model="formData[field.name]"
                controls-position="right"
                style="width: 100%"
              />
              <el-select
                v-else-if="field.type === 'select'"
                v-model="formData[field.name]"
                clearable
                :placeholder="field.placeholder || '请选择'"
                style="width: 100%"
              >
                <el-option
                  v-for="opt in resolvedOptions[field.name] || []"
                  :key="String(opt.value)"
                  :label="opt.label"
                  :value="opt.value"
                />
              </el-select>
              <el-switch
                v-else-if="field.type === 'switch'"
                v-model="formData[field.name]"
                :active-value="1"
                :inactive-value="0"
              />
              <el-time-picker
                v-else-if="field.type === 'time'"
                v-model="formData[field.name]"
                :format="timeFormat(field)"
                :value-format="timeFormat(field)"
                :placeholder="field.placeholder || '请选择时间'"
                clearable
                style="width: 100%"
              />
              <el-date-picker
                v-else-if="isDateField(field)"
                v-model="formData[field.name]"
                :type="datePickerType(field)"
                :format="dateValueFormat(field)"
                :value-format="dateValueFormat(field)"
                :placeholder="
                  field.type === 'daterange'
                    ? void 0
                    : field.placeholder || '请选择'
                "
                :start-placeholder="
                  field.type === 'daterange'
                    ? field.placeholder || '开始日期'
                    : void 0
                "
                :end-placeholder="
                  field.type === 'daterange' ? '结束日期' : void 0
                "
                clearable
                style="width: 100%"
              />
              <div
                v-else-if="field.type === 'image'"
                class="campus-image-field"
              >
                <el-image
                  v-if="formData[field.name]"
                  :src="formData[field.name]"
                  fit="cover"
                  class="campus-image-preview"
                />
                <el-upload
                  :show-file-list="false"
                  :http-request="(opt: any) => handleFieldUpload(opt, field)"
                >
                  <el-button size="small">选择图片</el-button>
                </el-upload>
              </div>
              <div v-if="field.tooltip" class="campus-field-tip">
                {{ field.tooltip }}
              </div>
            </el-form-item>
          </el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSubmit">
          确定
        </el-button>
      </template>
    </ele-modal>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed, watch, onMounted, useSlots } from 'vue';
  import type {
    FormInstance,
    FormRules,
    UploadRequestOptions
  } from 'element-plus';
  import { ElMessageBox } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import {
    Search,
    RefreshLeft,
    Plus,
    Hide,
    View
  } from '@element-plus/icons-vue';
  import { useMobile } from '@/utils/use-mobile';
  import EasyMdeEditor from '@/components/campus/EasyMdeEditor.vue';
  import type {
    CampusColumn,
    CampusField,
    CampusSearchField,
    CampusFieldOption
  } from '@/api/campus/model';

  const props = withDefaults(
    defineProps<{
      columns: CampusColumn[];
      searchFields?: CampusSearchField[];
      formFields?: CampusField[];
      fetchList: (
        params: Record<string, any>
      ) => Promise<{ list: any[]; count: number }>;
      createApi?: (data: Record<string, any>) => Promise<any>;
      updateApi?: (data: Record<string, any>) => Promise<any>;
      deleteApi?: (row: any) => Promise<any>;
      switchApi?: (row: any, value: number) => Promise<any>;
      rowKey?: string;
      pageSize?: number;
      addTitle?: string;
      editTitle?: string;
      addDialogTitle?: string;
      editDialogTitle?: string;
      dialogWidth?: string;
      /** 弹窗表单标签宽度，默认 150px 避免长标签换行 */
      dialogLabelWidth?: string;
      fixedParams?: Record<string, any>;
      selectable?: boolean;
      immediate?: boolean;
      /** 表格是否弹性铺满高度 */
      flexTable?: boolean;
    }>(),
    {
      searchFields: () => [],
      formFields: () => [],
      rowKey: 'id',
      pageSize: 20,
      addTitle: '新增',
      editTitle: '编辑',
      addDialogTitle: '新增',
      editDialogTitle: '编辑',
      dialogWidth: '560px',
      dialogLabelWidth: '150px',
      immediate: true,
      flexTable: false
    }
  );

  const emit = defineEmits<{
    (e: 'selection-change', rows: any[]): void;
    (e: 'loaded', payload: { list: any[]; count: number }): void;
  }>();

  const slots = useSlots();
  const { mobile } = useMobile();

  /** 搜索框宽度：移动端铺满，桌面端按配置宽度 */
  const fieldWidth = (width?: number) =>
    mobile.value ? '100%' : `${width || 180}px`;

  /** 日期/时间选择器类型辅助 */
  function timeFormat(field: CampusField) {
    return field.valueFormat || 'HH:mm:ss';
  }

  function searchTimeFormat(field: CampusSearchField) {
    return field.valueFormat || 'HH:mm:ss';
  }

  function isDateField(field: CampusField) {
    return ['date', 'datetime', 'daterange'].includes(field.type || '');
  }

  function isDateSearchField(field: CampusSearchField) {
    return ['date', 'datetime', 'daterange'].includes(field.type || '');
  }

  function datePickerType(field: CampusField) {
    return field.type === 'datetime'
      ? 'datetime'
      : field.type === 'daterange'
        ? 'daterange'
        : 'date';
  }

  function searchDatePickerType(field: CampusSearchField) {
    return field.type === 'datetime'
      ? 'datetime'
      : field.type === 'daterange'
        ? 'daterange'
        : 'date';
  }

  function dateValueFormat(field: CampusField) {
    return (
      field.valueFormat ||
      (field.type === 'datetime' ? 'YYYY-MM-DD HH:mm:ss' : 'YYYY-MM-DD')
    );
  }

  function searchDateValueFormat(field: CampusSearchField) {
    return (
      field.valueFormat ||
      (field.type === 'datetime' ? 'YYYY-MM-DD HH:mm:ss' : 'YYYY-MM-DD')
    );
  }

  /** 框架表格列配置：根据 CampusColumn 映射并注入插槽 */
  const tableColumns = computed(() => {
    const cols: any[] = [];
    if (props.selectable) {
      cols.push({
        type: 'selection',
        columnKey: 'selection',
        width: 50,
        align: 'center',
        fixed: 'left'
      });
    }
    cols.push({
      type: 'index',
      columnKey: 'index',
      label: '序号',
      width: 60,
      align: 'center'
    });
    props.columns.forEach((col) => {
      const special = ['switch', 'image', 'password', 'tag'].includes(
        col.type || ''
      );
      cols.push({
        prop: col.prop,
        label: col.label,
        width: col.width,
        minWidth: col.minWidth,
        align: col.align || 'left',
        showOverflowTooltip: col.showOverflowTooltip ?? true,
        ...(special
          ? { slot: 'campus-cell' }
          : col.formatter
            ? { formatter: (row: any) => col.formatter!(row) ?? '-' }
            : {})
      });
    });
    if (showEditButton.value || showDeleteButton.value || slots['row-extra']) {
      cols.push({
        columnKey: 'action',
        label: '操作',
        width: actionWidth.value,
        align: 'center',
        fixed: 'right',
        slot: 'action'
      });
    }
    return cols;
  });

  /** 根据 prop 找回原始列配置 */
  function getColumn(prop: string): CampusColumn | undefined {
    return props.columns.find((c) => c.prop === prop);
  }

  const selections = ref<any[]>([]);
  const query = reactive<Record<string, any>>({});

  const showAddButton = computed(
    () => !!(props.createApi && props.formFields.length)
  );
  const showEditButton = computed(
    () => !!(props.updateApi && props.formFields.length)
  );
  const showDeleteButton = computed(() => !!props.deleteApi);
  const actionWidth = computed(() => {
    let w = 40;
    if (showEditButton.value) w += 56;
    if (showDeleteButton.value) w += 56;
    return w;
  });

  const tableRef = ref<any>(null);

  /** 框架表格数据源 */
  const datasource = ({ page, limit }: any) => {
    return props
      .fetchList({
        page,
        limit,
        ...(props.fixedParams ?? {}),
        ...query
      })
      .then((res) => {
        emit('loaded', res);
        return res;
      });
  };

  /** 刷新表格（供外部及插槽使用） */
  function reload(where?: Record<string, any>) {
    if (where) {
      Object.keys(query).forEach((k) => delete query[k]);
      Object.assign(query, where);
    }
    tableRef.value?.reload?.({ page: 1 });
  }

  function handleSearch() {
    tableRef.value?.reload?.({ page: 1 });
  }

  function handleReset() {
    Object.keys(query).forEach((k) => {
      query[k] = '';
    });
    handleSearch();
  }

  function onSelectionChange(rows: any[]) {
    emit('selection-change', rows);
  }

  /** 选中行变化时对外派发事件 */
  watch(selections, (rows) => {
    onSelectionChange(rows);
  });

  /* 密码列可见切换 */
  const visiblePasswords = ref<Set<string>>(new Set());
  function togglePassword(row: any) {
    const key = String(row[props.rowKey]);
    if (visiblePasswords.value.has(key)) {
      visiblePasswords.value.delete(key);
    } else {
      visiblePasswords.value.add(key);
    }
    visiblePasswords.value = new Set(visiblePasswords.value);
  }

  /* 开关列 */
  async function handleSwitch(row: any, col: CampusColumn, val: any) {
    const value = val ? 1 : 0;
    try {
      if (props.switchApi) {
        await props.switchApi(row, value);
      }
      row[col.prop] = value;
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  /* 新增/编辑弹窗 */
  const dialogVisible = ref(false);
  const editing = ref(false);
  const saving = ref(false);
  const formRef = ref<FormInstance | null>(null);
  const formData = reactive<Record<string, any>>({});
  const resolvedOptions = reactive<Record<string, CampusFieldOption[]>>({});

  const rules = computed<FormRules>(() => {
    const r: FormRules = {};
    props.formFields?.forEach((f) => {
      if (f.required) {
        r[f.name] = [
          { required: true, message: `请输入${f.label}`, trigger: 'blur' }
        ];
      }
    });
    return r;
  });

  function setDefaults() {
    props.formFields?.forEach((f) => {
      formData[f.name] =
        f.type === 'switch' ? (f.defaultValue ?? 0) : (f.defaultValue ?? '');
    });
  }

  function openAdd() {
    editing.value = false;
    setDefaults();
    dialogVisible.value = true;
  }

  function openEdit(row: any) {
    editing.value = true;
    props.formFields?.forEach((f) => {
      const v = row[f.name];
      formData[f.name] =
        f.type === 'switch' ? (Number(v) === 1 ? 1 : 0) : (v ?? '');
    });
    formData[props.rowKey] = row[props.rowKey];
    dialogVisible.value = true;
  }

  function resetForm() {
    Object.keys(formData).forEach((k) => {
      delete formData[k];
    });
    formRef.value?.clearValidate?.();
  }

  async function handleSubmit() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    saving.value = true;
    try {
      const payload = { ...formData };
      if (editing.value) {
        await props.updateApi?.(payload);
      } else {
        await props.createApi?.(payload);
      }
      EleMessage.success({ message: '操作成功', plain: true });
      dialogVisible.value = false;
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  async function handleDelete(row: any) {
    try {
      await ElMessageBox.confirm('确定要删除这条记录吗？', '提示', {
        type: 'warning'
      });
    } catch {
      return;
    }
    try {
      await props.deleteApi?.(row);
      EleMessage.success({ message: '删除成功', plain: true });
      reload();
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    }
  }

  async function handleFieldUpload(
    opt: UploadRequestOptions,
    field: CampusField
  ) {
    try {
      const url = await field.uploadApi?.(opt.file as File);
      if (url) {
        formData[field.name] = url;
      }
      opt.onSuccess?.(url as any);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      opt.onError?.(e as any);
    }
  }

  async function loadOptions() {
    for (const field of props.formFields ?? []) {
      if (field.type === 'select' && typeof field.options === 'function') {
        try {
          resolvedOptions[field.name] = await field.options();
        } catch {
          resolvedOptions[field.name] = [];
        }
      } else if (field.type === 'select' && Array.isArray(field.options)) {
        resolvedOptions[field.name] = field.options;
      }
    }
  }

  onMounted(() => {
    loadOptions();
    // 表格由 ele-pro-table 自动加载，此处无需手动 reload
  });

  defineExpose({ reload });
</script>

<style lang="scss" scoped>
  .campus-password {
    display: inline-flex;
    align-items: center;
    gap: 2px;
  }

  .campus-image-field {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .campus-image-preview {
    width: 72px;
    height: 72px;
    border-radius: 6px;
    border: 1px solid var(--el-border-color-light);
  }

  .campus-field-tip {
    width: 100%;
    font-size: 12px;
    color: var(--el-text-color-secondary);
    margin-top: 4px;
  }
</style>
