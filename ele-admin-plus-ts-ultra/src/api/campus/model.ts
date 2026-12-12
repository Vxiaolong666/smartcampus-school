/**
 * 校园模块通用组件的类型定义（CampusCrud / CampusForm 共用）
 */

export type CampusColumnType =
  | 'text'
  | 'tag'
  | 'image'
  | 'password'
  | 'switch'
  | 'datetime';

export interface CampusColumn {
  /** 字段名（行数据 key） */
  prop: string;
  /** 列标题 */
  label: string;
  width?: number | string;
  minWidth?: number | string;
  align?: 'left' | 'center' | 'right';
  type?: CampusColumnType;
  /** type=tag 时的值映射：原始值 -> 展示标签与颜色 */
  tagMap?: Record<string, { label: string; type?: string }>;
  /** 自定义文本格式化（优先级高于 type 文本渲染，tag/image/password/switch 除外） */
  formatter?: (row: any) => string;
  showOverflowTooltip?: boolean;
}

export type CampusFieldType =
  | 'input'
  | 'password'
  | 'textarea'
  | 'markdown'
  | 'select'
  | 'switch'
  | 'number'
  | 'date'
  | 'datetime'
  | 'time'
  | 'daterange'
  | 'image';

export interface CampusFieldOption {
  label: string;
  value: any;
}

export interface CampusField {
  /** 字段名（提交给后端的 key） */
  name: string;
  label: string;
  type?: CampusFieldType;
  required?: boolean;
  placeholder?: string;
  /** 表单栅格（el-col span，默认 24；设置页常用 12） */
  span?: number;
  /** type=textarea 时行数 */
  rows?: number;
  /** type=select 选项（数组或异步加载函数） */
  options?: CampusFieldOption[] | (() => Promise<CampusFieldOption[]>);
  /** 默认值（新增/设置页加载不到时） */
  defaultValue?: any;
  tooltip?: string;
  /** 分组标题，在该字段前渲染分隔线（用于设置页分区） */
  sectionTitle?: string;
  /** type=image 时的上传实现（返回图片 URL 字符串） */
  uploadApi?: (file: File) => Promise<string>;
  /** type=date/datetime/time/daterange 的值格式（按类型取默认值） */
  valueFormat?: string;
}

export interface CampusSearchField {
  name: string;
  placeholder?: string;
  type?: 'input' | 'select' | 'date' | 'datetime' | 'daterange' | 'time';
  options?: CampusFieldOption[];
  width?: number;
  /** 日期/时间选择器的值格式（按类型取默认值） */
  valueFormat?: string;
}
