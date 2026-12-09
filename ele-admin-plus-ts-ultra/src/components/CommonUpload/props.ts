import type { PropType, CSSProperties } from 'vue';
import type {
  ElProgressProps,
  ElImageProps
} from 'ele-admin-plus/es/ele-app/el';
import type { EleImageViewerProps } from 'ele-admin-plus/es/ele-app/plus';
import type {
  ListType,
  BeforeUploadClick,
  BeforeItemEdit,
  BeforePreview,
  UploadLocale
} from 'ele-admin-plus/es/ele-upload-list/types';
import type { CommonUploadLocale } from './config';

export const commonUploadProps = {
  /** 文件大小限制, 单位MB */
  fileLimit: {
    type: Number,
    default: 100
  },
  /** 是否只读 */
  readonly: Boolean,
  /** 是否禁用 */
  disabled: Boolean,
  /** 是否支持点击预览 */
  preview: {
    type: Boolean,
    default: true
  },
  /** 最大上传数量 */
  limit: Number,
  /** 是否支持多选文件 */
  multiple: Boolean,
  /** 是否启用拖拽上传 */
  drag: {
    type: Boolean,
    default: true
  },
  /** 接受上传的文件类型 */
  accept: {
    type: String,
    default: ''
  },
  /** 自定义样式 */
  itemStyle: Object as PropType<CSSProperties>,
  /** 自定义上传按钮样式 */
  buttonStyle: Object as PropType<CSSProperties>,
  /** 是否开启拖拽排序 */
  sortable: {
    type: [Boolean, Object] as PropType<boolean | Record<keyof any, any>>,
    default: () => {
      return { forceFallback: true };
    }
  },
  /** 自定义图片属性 */
  imageProps: Object as PropType<ElImageProps>,
  /** 自定义进度条属性 */
  progressProps: Object as PropType<ElProgressProps>,
  /** 自定义图片预览属性 */
  previewProps: Object as PropType<EleImageViewerProps>,
  /** 是否开启底部预览和修改的操作按钮 */
  tools: {
    type: Boolean,
    default: true
  },
  /** 列表显示样式 */
  listType: String as PropType<ListType>,
  /** 上传按钮点击前的钩子 */
  beforeUploadClick: Function as PropType<BeforeUploadClick>,
  /** 修改按钮点击前的钩子 */
  beforeItemEdit: Function as PropType<BeforeItemEdit>,
  /** 预览按钮点击前的钩子 */
  beforePreview: Function as PropType<BeforePreview>,
  /** 国际化 */
  locale: Object as PropType<Partial<UploadLocale>>,
  /** 自定义文案 */
  componentLang: Object as PropType<CommonUploadLocale>,
  /** 更多上传请求参数 */
  uploadApiParams: Object as PropType<Record<string, any>>
};

export const commonUploadPropKeys = Object.keys(commonUploadProps) as Array<
  keyof typeof commonUploadProps
>;
