import type {
  ConversationItem,
  MessageItem,
  FileItem
} from 'ele-admin-plus/es/ele-chat/types';

/**
 * 对话
 */
export interface AiConversationItem extends Omit<ConversationItem, 'children'> {
  /** 对话 id */
  conversationId?: string | number;
  /** 是否是置顶状态 */
  isPinned?: boolean;
  /** 置顶时间 */
  pinTime?: number;
  /** 子级数据 */
  children?: Omit<AiConversationItem, 'children'>[];
}

/**
 * 消息
 */
export interface AiMessageItem extends MessageItem {
  /** 语音朗读状态 */
  speakStatus?: 'loading' | 'playing' | 'stop';
  /** 消息角色 */
  role?: 'user' | 'assistant' | 'system';
  /** 消息 id */
  messageId?: string | number;
  /** 上级消息 id */
  parentMessageId?: string | number;
  /** 对话 id */
  conversationId?: string | number;
  /** 多个合并消息时是否是选中状态 */
  active?: boolean;
  /** 多个合并消息时总数量 */
  messageCount?: number;
  /** 多个合并消息时索引 */
  messageIndex?: number;
  /** 用于处理数据时的子级数据 */
  children?: AiMessageItem[];
}

/**
 * 附件
 */
export interface AiFileItem extends FileItem {
  /** 上传后的地址 */
  url?: string;
  /** 上传接口返回的原始数据 */
  response?: any;
}

/**
 * 模型
 */
export interface AiModelItem {
  /** 模型 id */
  id: string;
  /** 模型名称 */
  name: string;
}

/**
 * 欢迎页提示语
 */
export interface AiPromptItem {
  /** key */
  key?: string | number;
  /** 提示语 */
  label?: string;
}

/**
 * 组件文案
 */
export interface AiChatLocale {
  name: string;
  speech: string;
  stopSpeech: string;
  selectModel: string;
  deepThink: string;
  regenerate: string;
  copy: string;
  copySuccess: string;
  copyError: string;
  edit: string;
  speak: string;
  stopSpeak: string;
  deleteChat: string;
  deleteChatConfirm: string;
  renameChat: string;
  renameChatPlaceholder: string;
  pinChat: string;
  unpinChat: string;
  limitError: string;
  maximumError: string;
  emptySendError: string;
  stopReceiving: string;
  speechNotAllowed: string;
  groupPin: string;
  groupUnpin: string;
  welcomeTitle: string;
  welcomeText: string;
  welcomeTip: string;
}

/**
 * 对话补全接口返回的消息流
 */
export interface AiChatCompletionChunk {
  /** 消息角色 */
  role?: 'user' | 'assistant' | 'system';
  /** 拼接上之前的完整消息内容 */
  content?: string;
  /** 拼接上之前的完整思考内容 */
  reasoning?: string | null;
  /** 接收接口返回的思考内容块 */
  reasoning_content?: string;
  /** 是否是思考中 */
  is_reasoning?: boolean;
  /** 消息 id */
  message_id?: string | number;
  /** 上一个消息 id */
  parent_message_id?: string | number;
  /** 对话 id */
  conversation_id?: string | number;
  /** 流式返回的消息内容块 */
  chunk_content?: string;
  /** 流式返回的思考内容块 */
  chunk_reasoning?: string | null;
}

/**
 * 对话补全接口上下文消息
 */
export interface AiChatCompletionMessage {
  /** 消息角色 */
  role?: 'user' | 'assistant' | 'system';
  /** 消息内容 */
  content?: string | Array<Record<string, any>>;
  /** 消息 id */
  message_id?: string | number;
  /** 上一个消息 id */
  parent_message_id?: string | number;
}

/**
 * 对话补全接口请求参数
 */
export interface AiChatCompletionParam {
  /** 模型 */
  model?: string | number;
  /** 上下文消息 */
  messages: AiChatCompletionMessage[];
  /** 是否流式返回 */
  stream?: boolean;
  /** 温度 */
  temperature?: number;
  /** 多样性 */
  top_p?: number;
  /** 生成文本最大长度 */
  max_tokens?: number;
  /** 是否深度思考 */
  enable_thinking?: boolean;
  /** 是否联网搜索 */
  enable_search?: boolean;
  /** 调用工具 */
  tools?: Array<Record<string, any>>;
  /** 对话 id */
  conversation_id?: string | number;
  /** 上一个消息 id */
  parent_message_id?: string | number;
  /** 是否是重新生成 */
  regenerate?: boolean;
  /** 重新生成时的原消息 id */
  regenerate_message_id?: string | number;
}

/**
 * useAiSdk 参数
 */
export interface UseAiSdkOption {
  /** 接口地址 */
  baseURL?: string | (() => string);
  /** 请求头 */
  headers?: Record<string, string> | (() => Record<string, string>);
  /** 更多请求参数 */
  params?: Pick<
    AiChatCompletionParam,
    'temperature' | 'top_p' | 'max_tokens' | 'enable_search' | 'tools'
  >;
  /** 系统提示消息 */
  systemMessages?:
    | AiChatCompletionMessage[]
    | (() => AiChatCompletionMessage[]);
}

/**
 * 对话补全回调
 */
export interface AiChatCompletionCallback {
  /** 接收到回复回调 */
  onChunk?: (message: AiChatCompletionChunk) => void;
  /** 回复完成回调 */
  onComplete?: () => void;
  /** 失败回调 */
  onError?: (e: Error) => void;
}

/**
 * useAiChat 参数
 */
export interface UseAiChatOption {
  /** 用户头像 */
  userAvatar?: string;
  /** 用户名称 */
  userName?: string;
  /** ai 头像 */
  aiAvatar?: string;
  /** ai 名称 */
  aiName?: string;
  /** ai 接口参数 */
  aiSdkOption?: UseAiSdkOption;
  /** 滚动内容区域方法 */
  scrollContent?: (position?: 'top' | 'bottom') => void;
}

/**
 * 发送消息参数
 */
export interface AiSendMessageParam extends Omit<
  AiChatCompletionParam,
  | 'messages'
  | 'conversation_id'
  | 'parent_message_id'
  | 'regenerate'
  | 'regenerate_message_id'
> {
  /** 消息内容 */
  content?: string;
  /** 附件 */
  files?: AiFileItem[];
  /** 重新生成或重新编辑时的原始消息 */
  message?: AiMessageItem;
}
