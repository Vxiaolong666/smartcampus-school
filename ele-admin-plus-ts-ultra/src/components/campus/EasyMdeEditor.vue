<template>
  <div class="easymde-wrap">
    <textarea ref="textareaRef"></textarea>

    <!-- 插入图片弹窗：远程链接 / 本地上传（复刻旧编辑页逻辑） -->
    <el-dialog
      v-model="imgDialogVisible"
      title="插入图片"
      width="min(460px, 92vw)"
      append-to-body
    >
      <div class="ins-img-panel">
        <div class="ins-img-title">方式一：图片链接（远程 URL）</div>
        <el-input
          v-model="remoteUrl"
          placeholder="https://example.com/a.jpg 或 /uploads/xxx.jpg"
          clearable
          @keyup.enter="insertRemoteImage"
        />
        <el-input
          v-model="remoteAlt"
          placeholder="图片说明（可选，作为 alt）"
          clearable
          style="margin-top: 12px"
          @keyup.enter="insertRemoteImage"
        />
        <div class="ins-img-actions">
          <el-button type="primary" size="small" @click="insertRemoteImage">
            插入链接图片
          </el-button>
        </div>
        <el-divider />
        <div class="ins-img-title">方式二：上传本地图片</div>
        <div class="ins-img-desc">
          保存到本站，插入后为相对路径（与表单图片字段共用同一上传接口）。
        </div>
        <div class="ins-img-actions">
          <el-upload
            :show-file-list="false"
            accept="image/*"
            :http-request="handleLocalUpload"
          >
            <el-button size="small">选择本地图片上传</el-button>
          </el-upload>
        </div>
      </div>
    </el-dialog>
  </div>
</template>

<script lang="ts" setup>
  import { ref, onMounted, onBeforeUnmount, watch } from 'vue';
  import type { UploadRequestOptions } from 'element-plus';
  import { EleMessage } from 'ele-admin-plus';
  // @ts-ignore - easymde 无类型声明
  import EasyMDE from 'easymde';
  import 'easymde/dist/easymde.min.css';
  // 工具栏使用 FontAwesome 4 图标（本地字体，不依赖 CDN）
  import 'font-awesome/css/font-awesome.min.css';

  const props = withDefaults(
    defineProps<{
      modelValue?: string;
      /** 本地图片上传实现，返回图片 URL（相对路径） */
      uploadApi?: (file: File) => Promise<string>;
      placeholder?: string;
      minHeight?: string;
    }>(),
    {
      modelValue: '',
      placeholder: '在此使用 Markdown 编写内容…',
      minHeight: '380px'
    }
  );

  const emit = defineEmits<{
    (e: 'update:modelValue', value: string): void;
  }>();

  const textareaRef = ref<HTMLTextAreaElement | null>(null);
  const editor = ref<any>(null);

  const imgDialogVisible = ref(false);
  const remoteUrl = ref('');
  const remoteAlt = ref('');

  function insertAtCursor(text: string) {
    const cm = editor.value?.codemirror;
    if (!cm) {
      return;
    }
    cm.replaceSelection(text);
    cm.focus();
    imgDialogVisible.value = false;
    EleMessage.success({ message: '图片已插入', plain: true });
  }

  function openImageDialog() {
    remoteUrl.value = '';
    remoteAlt.value = '';
    imgDialogVisible.value = true;
  }

  function insertRemoteImage() {
    const url = remoteUrl.value.trim();
    if (!url) {
      EleMessage.warning({ message: '请输入图片链接', plain: true });
      return;
    }
    insertAtCursor(`![${remoteAlt.value.trim()}](${url})`);
  }

  async function handleLocalUpload(opt: UploadRequestOptions) {
    try {
      if (!props.uploadApi) {
        throw new Error('该编辑器未配置图片上传');
      }
      const url = await props.uploadApi(opt.file as File);
      if (!url) {
        throw new Error('上传失败');
      }
      const alt = ((opt.file as File).name || 'image').replace(/\.[^.]+$/, '');
      insertAtCursor(`![${alt}](${url})`);
      opt.onSuccess?.(url as any);
    } catch (e: any) {
      EleMessage.error({ message: e.message || '上传失败', plain: true });
      opt.onError?.(e as any);
    }
  }

  onMounted(() => {
    const el = textareaRef.value;
    if (!el) {
      return;
    }
    el.value = props.modelValue ?? '';
    editor.value = new EasyMDE({
      element: el,
      spellChecker: false,
      status: false,
      autoDownloadFontAwesome: false,
      minHeight: props.minHeight,
      placeholder: props.placeholder,
      toolbar: [
        'bold',
        'italic',
        'heading',
        '|',
        'quote',
        'unordered-list',
        'ordered-list',
        '|',
        'link',
        {
          name: 'insert-image',
          action: () => openImageDialog(),
          className: 'fa fa-image',
          title: '插入图片（支持远程链接或上传本地图片）'
        },
        'code',
        '|',
        'preview',
        'side-by-side',
        'fullscreen',
        '|',
        'guide'
      ]
    });
    editor.value.codemirror.on('change', () => {
      emit('update:modelValue', editor.value.value());
    });
  });

  watch(
    () => props.modelValue,
    (value) => {
      if (editor.value && editor.value.value() !== (value ?? '')) {
        editor.value.value(value ?? '');
      }
    }
  );

  onBeforeUnmount(() => {
    try {
      editor.value?.toTextArea?.();
    } catch {
      // 编辑器销毁失败不阻断页面卸载
    }
    editor.value = null;
  });
</script>

<style lang="scss" scoped>
  .easymde-wrap {
    width: 100%;

    :deep(.editor-toolbar) {
      border-color: var(--el-border-color);
      border-top-left-radius: 6px;
      border-top-right-radius: 6px;
    }

    :deep(.CodeMirror) {
      border-color: var(--el-border-color);
      border-bottom-left-radius: 6px;
      border-bottom-right-radius: 6px;
      font-size: 14px;
    }
  }

  .ins-img-title {
    font-weight: 600;
    margin-bottom: 8px;
  }

  .ins-img-desc {
    color: var(--el-text-color-secondary);
    font-size: 12px;
    margin-bottom: 12px;
  }

  .ins-img-actions {
    margin-top: 12px;

    .el-button {
      width: 100%;
    }
  }
</style>
