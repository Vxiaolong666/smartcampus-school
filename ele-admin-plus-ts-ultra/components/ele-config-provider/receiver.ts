import type { Ref, InjectionKey } from 'vue';
import { inject, computed } from 'vue';
import defaultLocale from '../lang/zh_CN';
import { modalItemContextKey as injectContext } from '../utils/hook';
import type {
  GlobalProvide,
  UseLocaleResult,
  LocaleProps,
  EleLocale
} from './types';
export { injectContext };

/**
 * 全局配置键名
 */
export const CONFIG_KEY = Symbol('config') as InjectionKey<GlobalProvide>;

/**
 * 获取全局配置
 */
export function useReceiver(): GlobalProvide {
  return inject<GlobalProvide>(CONFIG_KEY, {});
}

/**
 * 获取全局属性
 */
export function useGlobalProps<T>(name: string): Ref<T> {
  const globalConfig = useReceiver();
  return computed<T>(() => globalConfig[name] ?? {});
}

/**
 * 获取国际化
 */
export function useLocale<K extends keyof EleLocale>(
  name?: K,
  props?: LocaleProps<EleLocale[K]>
): UseLocaleResult<EleLocale[K]> {
  const globalConfig = useReceiver();
  const lang = computed<EleLocale[K]>(() => {
    const temp = globalConfig.locale ?? defaultLocale;
    try {
      if (name) {
        return Object.assign(
          {},
          temp[name] ?? {},
          props?.locale
        ) as unknown as EleLocale[K];
      }
    } catch (e) {
      console.error(injectContext, e);
    }
    return temp as unknown as EleLocale[K];
  });
  return { lang, globalConfig };
}
export const configValues = '' as any;
