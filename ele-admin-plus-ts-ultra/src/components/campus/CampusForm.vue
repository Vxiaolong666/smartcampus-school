<template>
  <ele-page hide-footer>
    <ele-card :body-style="{ padding: '16px' }">
      <div v-loading="loading">
        <el-form
          ref="formRef"
          :model="model"
          :rules="rules"
          :label-position="mobile ? 'top' : 'right'"
          :label-width="mobile ? void 0 : '190px'"
          @submit.prevent=""
        >
          <el-row :gutter="16">
            <template v-for="field in fields" :key="field.name">
              <el-col v-if="field.sectionTitle" :xs="24" :sm="24" :md="24">
                <el-divider
                  content-position="left"
                  class="campus-section-divider"
                >
                  {{ field.sectionTitle }}
                </el-divider>
              </el-col>
              <el-col :xs="24" :sm="24" :md="field.span || 12">
                <el-form-item :prop="field.name">
                  <template #label>
                    <span>{{ field.label }}</span>
                    <el-tooltip
                      v-if="field.tooltip"
                      :content="field.tooltip"
                      placement="top"
                    >
                      <el-icon class="campus-field-help">
                        <QuestionFilled />
                      </el-icon>
                    </el-tooltip>
                  </template>
                  <el-input
                    v-if="!field.type || field.type === 'input'"
                    v-model="model[field.name]"
                    clearable
                    :placeholder="field.placeholder"
                  />
                  <el-input
                    v-else-if="field.type === 'password'"
                    v-model="model[field.name]"
                    show-password
                    clearable
                    :placeholder="field.placeholder"
                  />
                  <el-input
                    v-else-if="field.type === 'textarea'"
                    v-model="model[field.name]"
                    type="textarea"
                    :rows="field.rows || 4"
                    :placeholder="field.placeholder"
                  />
                  <EasyMdeEditor
                    v-else-if="field.type === 'markdown'"
                    v-model="model[field.name]"
                    :upload-api="field.uploadApi"
                    :placeholder="field.placeholder"
                  />
                  <el-input-number
                    v-else-if="field.type === 'number'"
                    v-model="model[field.name]"
                    controls-position="right"
                    style="width: 100%"
                  />
                  <el-select
                    v-else-if="field.type === 'select'"
                    v-model="model[field.name]"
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
                    v-model="model[field.name]"
                    :active-value="1"
                    :inactive-value="0"
                  />
                  <el-time-picker
                    v-else-if="field.type === 'time'"
                    v-model="model[field.name]"
                    :format="timeFormat(field)"
                    :value-format="timeFormat(field)"
                    :placeholder="field.placeholder || '请选择时间'"
                    clearable
                    style="width: 100%"
                  />
                  <el-date-picker
                    v-else-if="isDateField(field)"
                    v-model="model[field.name]"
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
                      v-if="model[field.name]"
                      :src="model[field.name]"
                      fit="cover"
                      class="campus-image-preview"
                    />
                    <el-upload
                      :show-file-list="false"
                      :http-request="(opt: any) => handleUpload(opt, field)"
                    >
                      <el-button size="small">选择图片</el-button>
                    </el-upload>
                    <el-button
                      v-if="model[field.name]"
                      size="small"
                      type="danger"
                      plain
                      @click="model[field.name] = ''"
                    >
                      清除
                    </el-button>
                  </div>
                </el-form-item>
              </el-col>
            </template>
          </el-row>
          <div class="campus-form-actions">
            <slot name="actions"></slot>
            <el-button
              :icon="RefreshLeft"
              class="ele-btn-icon"
              :loading="loading"
              @click="load"
            >
              重新加载
            </el-button>
            <el-button
              type="primary"
              :icon="Check"
              class="ele-btn-icon"
              :loading="saving"
              @click="handleSave"
            >
              保存
            </el-button>
          </div>
        </el-form>
      </div>
    </ele-card>
  </ele-page>
</template>

<script lang="ts" setup>
  import { ref, reactive, computed, onMounted } from 'vue';
  import type {
    FormInstance,
    FormRules,
    UploadRequestOptions
  } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  import { RefreshLeft, Check, QuestionFilled } from '@element-plus/icons-vue';
  import { useMobile } from '@/utils/use-mobile';
  import EasyMdeEditor from '@/components/campus/EasyMdeEditor.vue';
  import type { CampusField, CampusFieldOption } from '@/api/campus/model';

  const props = defineProps<{
    /** 表单字段配置 */
    fields: CampusField[];
    /** 加载配置（返回字段名->值的对象） */
    loadApi: () => Promise<Record<string, any>>;
    /** 保存配置 */
    saveApi: (data: Record<string, any>) => Promise<any>;
  }>();

  const { mobile } = useMobile();

  const formRef = ref<FormInstance | null>(null);
  const model = reactive<Record<string, any>>({});
  const loading = ref(false);
  const saving = ref(false);
  const resolvedOptions = reactive<Record<string, CampusFieldOption[]>>({});

  /** 日期/时间选择器类型辅助 */
  function timeFormat(field: CampusField) {
    return field.valueFormat || 'HH:mm:ss';
  }

  function isDateField(field: CampusField) {
    return ['date', 'datetime', 'daterange'].includes(field.type || '');
  }

  function datePickerType(field: CampusField) {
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

  const rules = computed<FormRules>(() => {
    const r: FormRules = {};
    props.fields.forEach((f) => {
      if (f.required) {
        r[f.name] = [
          { required: true, message: `请输入${f.label}`, trigger: 'blur' }
        ];
      }
    });
    return r;
  });

  async function loadOptions() {
    for (const field of props.fields) {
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

  async function load() {
    loading.value = true;
    try {
      props.fields.forEach((f) => {
        model[f.name] =
          f.type === 'switch' ? (f.defaultValue ?? 0) : (f.defaultValue ?? '');
      });
      const data = await props.loadApi();
      if (data) {
        props.fields.forEach((f) => {
          if (data[f.name] !== undefined && data[f.name] !== null) {
            model[f.name] =
              f.type === 'switch'
                ? Number(data[f.name]) === 1
                  ? 1
                  : 0
                : data[f.name];
          }
        });
      }
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      loading.value = false;
    }
  }

  async function handleSave() {
    const valid = await formRef.value?.validate?.().catch(() => false);
    if (!valid) {
      return;
    }
    saving.value = true;
    try {
      const result = await props.saveApi({ ...model });
      EleMessage.success({
        message: typeof result === 'string' ? result : '保存成功',
        plain: true
      });
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
    } finally {
      saving.value = false;
    }
  }

  async function handleUpload(opt: UploadRequestOptions, field: CampusField) {
    try {
      const url = await field.uploadApi?.(opt.file as File);
      if (url) {
        model[field.name] = url;
      }
      opt.onSuccess?.(url as any);
    } catch (e: any) {
      EleMessage.error({ message: e.message, plain: true });
      opt.onError?.(e as any);
    }
  }

  onMounted(() => {
    loadOptions();
    load();
  });

  defineExpose({ load, model });
</script>

<style lang="scss" scoped>
  .campus-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    padding-top: 8px;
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

  .campus-field-help {
    margin-left: 4px;
    color: var(--el-text-color-secondary);
    cursor: help;
    vertical-align: -2px;
  }

  .campus-section-divider {
    margin: 12px 0 4px;

    :deep(.el-divider__text) {
      font-weight: 600;
      color: var(--el-text-color-primary);
    }
  }
</style>
