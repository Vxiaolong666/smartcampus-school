import axios from 'axios';
import type { AxiosRequestConfig } from 'axios';
import type { PageResult } from '@/api';

/**
 * 校园业务接口请求封装
 *
 * 三类后端入口（均在开发环境经 vite 代理同源转发，携带 PHP Session Cookie）：
 * - eleActs：新增适配接口 php/ele/Api.php，返回 Ele 格式 {code, message, data}
 * - legacy ：复用既有接口 Adminq/Ajax.php、user/ajax.php、api.php，返回 {code, msg, data}
 *
 * 约定：code===0 为成功；其余在 unwrap() 时抛 Error(message) 供页面统一提示。
 */
export interface NormalizedResult<T = any> {
  code: number;
  message: string;
  data?: T;
}

const phpService = axios.create({
  baseURL: '/php',
  withCredentials: true,
  timeout: 30000
});

phpService.interceptors.response.use(
  (res) => {
    if (res.data && typeof res.data === 'object') {
      res.data.message = res.data.message ?? res.data.msg ?? '';
    }
    return res;
  },
  (error) => {
    const msg = error?.message ?? '';
    if (msg.includes('timeout')) {
      return Promise.reject(new Error('系统接口请求超时'));
    }
    if (msg === 'Network Error') {
      return Promise.reject(new Error('后端接口连接异常'));
    }
    return Promise.reject(new Error(`系统接口${msg.slice(-3)}异常`));
  }
);

function toFormData(data?: Record<string, any>) {
  const form = new URLSearchParams();
  if (data) {
    Object.entries(data).forEach(([k, v]) => {
      if (v === undefined || v === null) {
        return;
      }
      if (Array.isArray(v)) {
        v.forEach((item) => form.append(`${k}[]`, String(item)));
        return;
      }
      form.append(k, typeof v === 'boolean' ? (v ? '1' : '0') : String(v));
    });
  }
  return form;
}

/** ele/Api.php 接口（GET） */
export async function eleGet<T = any>(
  act: string,
  params?: Record<string, any>
): Promise<NormalizedResult<T>> {
  const res = await phpService.get('/ele/Api.php', {
    params: { act, ...(params ?? {}) }
  });
  return res.data;
}

/** ele/Api.php 接口（POST，JSON 体） */
export async function elePost<T = any>(
  act: string,
  data?: Record<string, any>
): Promise<NormalizedResult<T>> {
  const res = await phpService.post('/ele/Api.php', data ?? {}, {
    params: { act }
  });
  return res.data;
}

export type LegacyWhich = 'admin' | 'user' | 'api';

const LEGACY_URLS: Record<LegacyWhich, string> = {
  admin: '/Adminq/Ajax.php',
  user: '/user/ajax.php',
  api: '/api.php'
};

/**
 * 复用既有 PHP 接口
 * @param encoding form=表单编码（旧接口读 $_POST）；json=JSON 体（api.php 部分接口）
 */
export async function legacyCall<T = any>(
  which: LegacyWhich,
  act: string,
  options?: {
    data?: Record<string, any>;
    method?: 'get' | 'post';
    encoding?: 'form' | 'json';
    params?: Record<string, any>;
  }
): Promise<NormalizedResult<T>> {
  const config: AxiosRequestConfig = {
    params: { act, ...(options?.params ?? {}) }
  };
  let res;
  if ((options?.method ?? 'post') === 'get') {
    config.params = { ...(config.params ?? {}), ...(options?.data ?? {}) };
    res = await phpService.get(LEGACY_URLS[which], config);
  } else if (options?.encoding === 'json') {
    res = await phpService.post(LEGACY_URLS[which], options.data ?? {}, config);
  } else {
    res = await phpService.post(
      LEGACY_URLS[which],
      toFormData(options?.data),
      config
    );
  }
  return res.data;
}

/** 解包：成功返回 data，失败抛 Error(message) */
export async function unwrap<T = any>(
  promise: Promise<NormalizedResult<T>>
): Promise<T> {
  const res = await promise;
  if (res.code === 0) {
    return res.data as T;
  }
  return Promise.reject(new Error(res.message || '操作失败'));
}

/** 分页列表（eleActs） */
export async function pageOf(
  act: string,
  params?: Record<string, any>
): Promise<PageResult<any>> {
  const data = await unwrap<PageResult<any>>(eleGet(act, params));
  return { list: data?.list ?? [], count: data?.count ?? 0 };
}

/** 上传文件到既有接口（multipart），返回解包后的 data */
export async function legacyUpload<T = any>(
  which: LegacyWhich,
  act: string,
  fileField: string,
  file: File,
  extraData?: Record<string, any>
): Promise<T> {
  const formData = new FormData();
  formData.append(fileField, file);
  Object.entries(extraData ?? {}).forEach(([k, v]) => {
    if (v !== undefined && v !== null) {
      formData.append(k, String(v));
    }
  });
  const res = await phpService.post(LEGACY_URLS[which], formData, {
    params: { act },
    headers: { 'Content-Type': 'multipart/form-data' }
  });
  const data = res.data as NormalizedResult<T>;
  if (data.code === 0) {
    return data.data as T;
  }
  return Promise.reject(new Error(data.message || '上传失败'));
}
