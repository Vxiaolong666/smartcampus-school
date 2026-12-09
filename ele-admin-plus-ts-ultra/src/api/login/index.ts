import request from '@/utils/request';
import type { ApiResult } from '@/api';
import type { LoginParam, LoginResult, CaptchaResult } from './model';

/**
 * 登录（管理员，复用 PHP Session，见 php/ele/Api.php 的 login 接口）
 * 表单额外字段 code/captchaKey 由登录页传入：code 为图形验证码值
 */
export async function login(
  data: LoginParam & { code?: string; captchaKey?: string }
) {
  const res = await request.post<ApiResult<LoginResult>>('/login', data);
  if (res.data.code === 0) {
    return res.data;
  }
  return Promise.reject(new Error(res.data.message));
}

/**
 * 获取图形验证码（base64 图片，校验值存 PHP Session）
 */
export async function getCaptcha() {
  const res = await request.get<ApiResult<CaptchaResult>>('/captcha');
  if (res.data.code === 0 && res.data.data) {
    return res.data.data;
  }
  return Promise.reject(new Error(res.data.message));
}

/**
 * 退出登录（清除服务端 Session 登录态）
 */
export async function logout() {
  try {
    await request.post('/logout');
  } catch {
    // 即使服务端会话清理失败也继续本地退出
  }
  return '退出登录成功';
}
