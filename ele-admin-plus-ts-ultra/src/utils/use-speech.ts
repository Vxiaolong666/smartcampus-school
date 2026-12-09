import { watch } from 'vue';
import { useSpeechRecognition } from '@vueuse/core';
import type { UseSpeechRecognitionOptions } from '@vueuse/core';

export interface UseSpeechOption {
  /**
   * 识别到内容回调
   * @param content 拼接之前的识别内容
   * @param chunk 当前识别到的内容块
   * @param positive 当前识别到的内容块是否是确定状态
   */
  onSpeech?: (content: string, chunk: string, positive: boolean) => void;
  /**
   * 失败回调
   * @param e 错误信息
   */
  onError?: (e: Error) => void;
  /** 更多参数 */
  options?: UseSpeechRecognitionOptions;
}

/**
 * 语音识别操作
 * @param option 参数
 */
export function useSpeech(option?: UseSpeechOption) {
  const { isSupported, isListening, isFinal, result, error, start, stop } =
    useSpeechRecognition({
      lang: 'zh-CN',
      continuous: true,
      interimResults: true,
      ...(option?.options || {})
    });

  /** 拼接完整的内容 */
  let lastContent: string | null = null;

  /** 开始 */
  const startSpeech = (content?: string) => {
    if (isListening.value) {
      return;
    }
    stop();
    if (!isSupported.value) {
      option?.onError && option?.onError(new Error('not-supported'));
      return;
    }
    lastContent = content ?? '';
    start();
  };

  /** 停止 */
  const stopSpeech = () => {
    lastContent = null;
    stop();
  };

  /** 监听识别到结果 */
  watch(result, (text) => {
    if (lastContent != null) {
      const content = `${lastContent}${text}`;
      if (isFinal.value) {
        lastContent = content;
      }
      option?.onSpeech && option.onSpeech(content, text, isFinal.value);
    }
  });

  /** 监听失败 */
  watch(error, (e) => {
    const errorMsg = e?.message;
    option?.onError && option?.onError(new Error(errorMsg));
  });

  return { startSpeech, stopSpeech, isListening };
}
