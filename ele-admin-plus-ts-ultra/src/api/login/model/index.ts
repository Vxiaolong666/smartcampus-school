import type { User } from '../../system/user/model';

/**
 * 登录参数
 */
export interface LoginParam {
  /** 账号 */
  username?: string;
  /** 密码 */
  password?: string;
  /** 租户id */
  tenantId?: number;
  /** 是否记住密码 */
  remember?: boolean;
}

/**
 * 登录返回结果
 */
export interface LoginResult {
  /** token */
  access_token?: string;
  /** 用户信息 */
  user?: User;
}

/**
 * 图形验证码返回结果
 */
export interface CaptchaResult {
  /** 图形验证码 base64 数据 */
  base64: string;
  /** 图形验证码 key */
  captchaKey: string;
  /** 接口在开发环境时会返回验证码文本免输入方便测试 */
  text: string;
}
