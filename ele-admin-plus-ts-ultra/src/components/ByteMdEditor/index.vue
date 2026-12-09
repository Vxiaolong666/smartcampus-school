<!-- markdown 编辑器 -->
<template>
  <div
    ref="rootRef"
    class="ele-md-editor"
    :style="{ height }"
    @click="handleClick"
  ></div>
</template>

<script lang="ts" setup>
  import type { PropType } from 'vue';
  import { ref, watch, onMounted, onBeforeUnmount } from 'vue';
  import { useModal } from 'ele-admin-plus';
  import type { EleImageViewerProps } from 'ele-admin-plus/es/ele-app/plus';
  import { Editor } from 'bytemd';
  import type { BytemdPlugin, BytemdLocale, ViewerProps } from 'bytemd';
  /** 链接/删除线/复选框/表格等插件 */
  import gfm from '@bytemd/plugin-gfm';
  /** 代码高亮插件 */
  import highlightSsr from '@bytemd/plugin-highlight-ssr';
  /** 数学公式插件 */
  import mathSsr from '@bytemd/plugin-math-ssr';
  /** 主题 */
  import './style/index';
  /** 自定义插件 */
  import { eleMdProcessEditor, handleAction, defaultEditorLangs } from './util';
  import type { EleMdProcessEditorLocale } from './util';
  import { useComponentLang } from '@/utils/use-component-lang';

  defineOptions({ name: 'ByteMdEditor' });

  interface EditorConfig {
    plugins?: BytemdPlugin[];
    sanitize?: (schema: any) => any;
    remarkRehype?: Record<any, any>;
    mode?: 'split' | 'tab' | 'auto';
    previewDebounce?: number;
    placeholder?: string;
    editorConfig?: Record<any, any>;
    locale?: Partial<BytemdLocale>;
    uploadImages?: (
      files: File[]
    ) => Promise<Pick<any, 'url' | 'alt' | 'title'>[]>;
    overridePreview?: (el: HTMLElement, props: ViewerProps) => void;
    maxLength?: number;
  }

  const props = defineProps({
    /** 绑定值 */
    modelValue: String,
    /** 编辑器配置 */
    config: Object as PropType<EditorConfig>,
    /** 高度 */
    height: String,
    /** 全屏时的层级 */
    fullIndex: Number,
    /** 自定义文案 */
    componentLang: Object as PropType<Partial<EleMdProcessEditorLocale>>
  });

  const emit = defineEmits({
    'update:modelValue': (_value?: string) => true,
    change: (_value?: string) => true
  });

  const { lang } = useComponentLang<EleMdProcessEditorLocale>(
    defaultEditorLangs,
    props
  );
  const { imageViewer } = useModal();

  /** 编辑器实例 */
  let editor: InstanceType<typeof Editor> | null = null;

  /** 根节点 */
  const rootRef = ref<HTMLElement | null>(null);

  /** 获取默认插件 */
  const getDefaultPlugins = () => {
    return [
      gfm({ locale: lang.value.bytemdGfm }),
      mathSsr({ locale: lang.value.bytemdMath }),
      eleMdProcessEditor({ locale: lang.value }),
      highlightSsr()
    ];
  };

  /** 渲染编辑器 */
  const renderEditor = () => {
    const config = props.config || {};
    // @ts-ignore
    const ins = new Editor({
      target: rootRef.value as HTMLElement,
      props: {
        locale: lang.value.bytemd,
        ...config,
        editorConfig: { lineNumbers: true, ...(config.editorConfig || {}) },
        plugins: [...getDefaultPlugins(), ...(config.plugins || [])],
        value: props.modelValue
      }
    });
    // @ts-ignore
    ins.$on('change', (e: any) => {
      emit('update:modelValue', e.detail.value);
      emit('change', e.detail.value);
    });
    editor = ins;
  };

  /** 销毁编辑器 */
  const destroyEditor = () => {
    // @ts-ignore
    editor?.$destroy?.();
  };

  onMounted(() => {
    renderEditor();
  });

  onBeforeUnmount(() => {
    destroyEditor();
  });

  /** 同步国际化切换 */
  watch(lang, () => {
    // @ts-ignore
    editor?.$set?.({
      locale: lang.value.bytemd,
      plugins: [...getDefaultPlugins(), ...(props.config?.plugins || [])]
    });
  });

  /** 更新配置 */
  watch(
    () => props.config,
    (config) => {
      const option = Object.assign({}, config);
      if (!option.plugins?.length) {
        delete option.plugins;
      } else {
        option.plugins = [...getDefaultPlugins(), ...option.plugins];
      }
      if (!option.editorConfig || !Object.keys(option.editorConfig).length) {
        delete option.editorConfig;
      } else {
        option.editorConfig = {
          lineNumbers: true,
          ...(option.editorConfig || {})
        };
      }
      Object.keys(option).forEach((key) => {
        if (key === 'plugins' || typeof option[key] === 'undefined') {
          delete option[key];
        }
      });
      // @ts-ignore
      editor?.$set?.(option);
    },
    { deep: true }
  );

  watch(
    () => props.modelValue,
    (value) => {
      // @ts-ignore
      editor?.$set?.({ value });
    }
  );

  /** 打开预览图片弹窗 */
  const openImagePreview = (viewerProps: EleImageViewerProps) => {
    imageViewer && imageViewer.opemImageViewer(viewerProps);
  };

  /** 处理点击事件 */
  const handleClick = (e: MouseEvent) => {
    const $el = e.target as HTMLElement;
    const tagName = $el.tagName;
    // 图片预览
    if (tagName === 'IMG') {
      const src = $el.getAttribute('src');
      if (src) {
        openImagePreview({ urlList: [src], initialIndex: 0 });
      }
      return;
    }
    // 处理工具按钮点击操作
    handleAction($el, openImagePreview);
  };

  defineExpose({ editor });
</script>
