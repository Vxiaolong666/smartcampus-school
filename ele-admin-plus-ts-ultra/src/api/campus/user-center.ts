import {
  eleGet,
  legacyCall,
  unwrap,
  pageOf,
  type NormalizedResult
} from '@/api/campus/http';

/**
 * 用户中心接口层
 *
 * - 只读教务/公告/协议/宿舍绑定列表：走新增适配接口 php/ele/Api.php（act=user/*）
 * - 写操作与既有查询：复用 php/user/ajax.php（legacyCall 'user'，表单编码）
 *   与 php/api.php（legacyCall 'api'，Session 登录态 authenticateUser 支持）
 * - 注意：DormitorySystem 系列旧接口成功码为 1、失败码为 0（与全局 code===0 约定相反），
 *   宿舍级联与电费查询用 dormUnwrap() 兼容处理。
 */

/* ================= 通用解包 ================= */

/** 旧接口原始结果成功（code===0）才返回整包，否则抛错 */
async function legacyRawOk(
  promise: Promise<NormalizedResult<any>>
): Promise<any> {
  const res: any = await promise;
  if (res.code === 0) {
    return res;
  }
  return Promise.reject(new Error(res.message || res.msg || '操作失败'));
}

/** DormitorySystem 约定：code===1 为成功（失败 code===0/-1 且带 msg、无 data） */
async function dormUnwrap(
  promise: Promise<NormalizedResult<any>>
): Promise<any> {
  const res: any = await promise;
  if (res.code === 1) {
    return res.data;
  }
  if (res.code === 0 && res.data !== undefined) {
    return res.data;
  }
  return Promise.reject(new Error(res.message || res.msg || '操作失败'));
}

/* ================= Ele 适配接口（php/ele/Api.php） ================= */

/** 首页：用户资料 + 教务绑定状态 + 宿舍绑定数 + 最近公告 */
export function getUserHome() {
  return unwrap(eleGet('user/home'));
}

/** 功能开关设置项（api.php get_feature_settings 按 feature_key 映射，公告已按总开关规则解析） */
export interface FeatureSetting {
  feature_name?: string;
  is_enabled: number;
  announcement?: string;
  announcement_type?: string;
  disabled_action?: string;
}

/**
 * 功能设置缓存（模块级，多个页面门控共用一次请求）
 *
 * 旧版为永久缓存：管理员在后台开启维护（weihu_open）或关闭某个功能后，
 * 已打开的 SPA 不重新加载就永远读不到新状态，页面不会自动隐藏。
 * 改为短 TTL 缓存：TTL 内复用，过后重新请求；门控的「重新检测」可强制刷新。
 */
const FEATURE_CACHE_TTL = 60 * 1000; // 60 秒
let featureSettingsCache: Promise<Record<string, FeatureSetting>> | null = null;
let featureSettingsCacheAt = 0;

/** 全量功能设置（模块级短缓存；force=true 时强制刷新，如维护状态重新检测） */
export function getFeatureSettings(force = false) {
  const stale = Date.now() - featureSettingsCacheAt >= FEATURE_CACHE_TTL;
  if (force || !featureSettingsCache || stale) {
    featureSettingsCache = unwrap<Record<string, FeatureSetting>>(
      legacyCall('api', 'get_feature_settings', { method: 'get' })
    )
      .then((data) => {
        featureSettingsCacheAt = Date.now();
        return data;
      })
      .catch((e) => {
        featureSettingsCache = null;
        featureSettingsCacheAt = 0;
        return Promise.reject(e);
      });
  }
  return featureSettingsCache;
}

/** 每日例行维护时段（api.php get_maintenance_config，后台未配置时后端已兜底 23:00~06:00） */
export interface MaintenanceWindow {
  start: string;
  end: string;
}

const MAINTENANCE_DEFAULT: MaintenanceWindow = { start: '23:00', end: '06:00' };
let maintenanceWindowCache: Promise<MaintenanceWindow> | null = null;
let maintenanceWindowCacheAt = 0;

/**
 * 每日维护时段（模块级短缓存）
 * 请求失败时返回内置默认时段（与 PHP maintenanceWindow() 兜底一致），不抛错，
 * 避免门控因网络异常整体失效；force=true 时强制刷新。
 */
export function getMaintenanceWindow(force = false) {
  const stale = Date.now() - maintenanceWindowCacheAt >= FEATURE_CACHE_TTL;
  if (force || !maintenanceWindowCache || stale) {
    maintenanceWindowCache = unwrap<MaintenanceWindow>(
      legacyCall('api', 'get_maintenance_config', { method: 'get' })
    )
      .then((data) => {
        maintenanceWindowCacheAt = Date.now();
        return {
          start: data?.start || MAINTENANCE_DEFAULT.start,
          end: data?.end || MAINTENANCE_DEFAULT.end
        };
      })
      .catch(() => {
        maintenanceWindowCache = null;
        maintenanceWindowCacheAt = 0;
        return { ...MAINTENANCE_DEFAULT };
      });
  }
  return maintenanceWindowCache;
}

/** 官网配置联系方式（api.php get_contact_info，免登录，供维护提示页展示） */
export interface ContactInfo {
  email?: string;
  phone?: string;
  qq?: string;
  address?: string;
  worktime?: string;
  desc?: string;
}

/** 联系方式（失败返回 null，维护提示页不展示联系方式即可，不阻断页面） */
export async function getContactInfo(): Promise<ContactInfo | null> {
  try {
    return await unwrap<ContactInfo>(
      legacyCall('api', 'get_contact_info', { method: 'get' })
    );
  } catch {
    return null;
  }
}

/** 成绩：{ semesters, semester(实际使用), type, grades }；未绑教务时后端 ele_fail('未绑定教务账号') */
export function getGrades(params?: { semester?: string; type?: string }) {
  return unwrap(eleGet('user/grade', params));
}

/** 课表：{ modes, schedule, currentWeek } */
export function getSchedule(params?: { week?: string; kbjcmsid?: string }) {
  return unwrap(eleGet('user/schedule', params));
}

/** 今日课程：{ schedule, currentWeek, weekday, date, todayCourses, groups } */
export function getTodaySchedule(day?: number) {
  return unwrap(
    eleGet('user/today-schedule', day === undefined ? {} : { day })
  );
}

/** 学籍信息：data[0] 或空对象 {} */
export function getStudentInfo() {
  return unwrap(eleGet('user/student-info'));
}

/** 公告分页（仅已发布） */
export function getAnnouncementPage(params?: Record<string, any>) {
  return pageOf('user/announcement/page', params);
}

/** 公告详情（仅已发布，服务端会累计浏览量） */
export function getAnnouncementDetail(id: number | string) {
  return unwrap(eleGet('user/announcement/detail', { id }));
}

/** 协议清单（仅启用项，字段以 Agreements.php agreementList 为准） */
export async function getAgreementList(): Promise<any[]> {
  const data: any = await unwrap(eleGet('user/agreement/list'));
  return Array.isArray(data) ? data : (data?.list ?? []);
}

/** 协议详情：按 akey 或 id */
export function getAgreementDetail(params: {
  akey?: string;
  id?: number | string;
}) {
  return unwrap(eleGet('user/agreement/detail', params));
}

/** 当前用户宿舍绑定列表（nteam_dormitory_bindings，status=1） */
export async function getDormitoryList(): Promise<any[]> {
  const data: any = await unwrap(eleGet('user/dormitory/list'));
  return Array.isArray(data) ? data : (data?.list ?? []);
}

/* ================= 教务绑定（user/ajax.php） ================= */

/** 读取已绑教务信息；未绑定时旧接口返回 code=-1，这里统一返回 null */
export async function getAcademic(): Promise<any | null> {
  const res: any = await legacyCall('user', 'get_academic', { method: 'get' });
  if (res.code === 0) {
    return res.data ?? null;
  }
  return null;
}

export function bindAcademic(data: {
  student_id: string;
  password: string;
  real_name?: string;
}) {
  return unwrap(legacyCall('user', 'bind_academic', { data: { ...data } }));
}

export function updateAcademic(data: {
  student_id: string;
  password: string;
  real_name?: string;
}) {
  return unwrap(legacyCall('user', 'update_academic', { data: { ...data } }));
}

export function unbindAcademic() {
  return unwrap(legacyCall('user', 'unbind_academic', { data: {} }));
}

/* ================= 宿舍级联与绑定（user/ajax.php + DormitorySystem） ================= */

/** 校区列表：字符串数组 */
export function getDormAreas(): Promise<string[]> {
  return dormUnwrap(legacyCall('user', 'get_dorm_areas', { method: 'get' }));
}

/** 楼栋列表（按校区）：[{ building_no, building, ... }] */
export function getDormBuildings(area: string): Promise<any[]> {
  return dormUnwrap(
    legacyCall('user', 'get_dorm_buildings', { method: 'get', data: { area } })
  );
}

/** 房间列表（按校区+楼栋）：dorm_room 行（含 room_num） */
export function getDormRooms(area: string, buildingNo: string): Promise<any[]> {
  return dormUnwrap(
    legacyCall('user', 'get_dorm_rooms', {
      method: 'get',
      data: { area, buildingNo }
    })
  );
}

/** 按关键词搜索房间（房号/校区/楼栋/房间名，上限 50 条） */
export function searchDormRooms(keyword: string): Promise<any[]> {
  return dormUnwrap(
    legacyCall('user', 'search_dorm_rooms', {
      method: 'get',
      data: { keyword }
    })
  );
}

export function bindDormitory(data: { room_num: string; alias?: string }) {
  return dormUnwrap(
    legacyCall('user', 'bind_dormitory', { data: { ...data } })
  );
}

export function unbindDormitory(id: number | string) {
  return dormUnwrap(legacyCall('user', 'unbind_dormitory', { data: { id } }));
}

export function setDefaultDormitory(id: number | string) {
  return dormUnwrap(
    legacyCall('user', 'set_default_dormitory', { data: { id } })
  );
}

export function updateDormitoryAlias(id: number | string, alias: string) {
  return dormUnwrap(
    legacyCall('user', 'update_dormitory_alias', { data: { id, alias } })
  );
}

/* ================= 电费 ================= */

/**
 * 电费查询（user/ajax.php query_power_fee → DormitorySystem::getPowerFee，成功码 1）
 * 返回 data：{ balance, unit, status, msg, remaining_kwh, price_per_kwh, estimated_days, ... }
 */
export function queryPowerFee(data: {
  room_num: string;
  school_area_no?: string;
  building_no?: string;
}) {
  return dormUnwrap(
    legacyCall('user', 'query_power_fee', { data: { ...data } })
  );
}

/**
 * 电费统计（api.php get_power_statistics，Session 登录态可用，GET 参数均可选）
 * data 含 total_usage_kwh / total_cost / daily_avg / today / yesterday / health 等统计字段
 * recent_trend/daily_trend/records/latest_balance/estimated_days/price_per_kwh
 */
export function getPowerStatistics(params?: {
  room_num?: string;
  start?: string;
  end?: string;
  record_filter?: string;
  record_sort?: string;
}) {
  return unwrap(
    legacyCall('api', 'get_power_statistics', {
      method: 'get',
      data: { ...(params ?? {}) }
    })
  );
}

/* ================= 推送设置（user/ajax.php） ================= */

/** 宿舍推送设置：data.bindings[]（每绑定一条设置行）+ data.config */
export function getPushSettings() {
  return unwrap(legacyCall('user', 'get_push_settings', { method: 'get' }));
}

export function savePushSettings(data: Record<string, any>) {
  return unwrap(legacyCall('user', 'save_push_settings', { data }));
}

/** 删除推送日志：{id} 单条，或 {scope:'expired'} 清理 5 天前记录 */
export function deletePushLogs(data: { id?: number | string; scope?: string }) {
  return unwrap(legacyCall('user', 'delete_push_logs', { data: { ...data } }));
}

/** 删除订阅记录：{id} 单条，或 {scope:'expired'} 清理 5 天前记录 */
export function deleteSubscriptionLogs(data: {
  id?: number | string;
  scope?: string;
}) {
  return unwrap(
    legacyCall('user', 'delete_subscription_logs', { data: { ...data } })
  );
}

/** 推送日志列表（api.php get_user_push_logs，GET 分页：page/pageSize/push_type/status/sort） */
export function getUserPushLogs(params?: Record<string, any>) {
  return unwrap(
    legacyCall('api', 'get_user_push_logs', {
      method: 'get',
      data: { ...(params ?? {}) }
    })
  );
}

/* ================= 教务推送设置（user/ajax.php） ================= */

/** data：{ settings, student_id, has_academic_account } */
export function getAcademicPushSettings() {
  return unwrap(
    legacyCall('user', 'get_academic_push_settings', { method: 'get' })
  );
}

export function saveAcademicPushSettings(data: Record<string, any>) {
  return unwrap(legacyCall('user', 'save_academic_push_settings', { data }));
}

/* ================= 订阅消息（api.php，Session 登录态） ================= */

/** 订阅模板与次数：data.list[{ template_id, name, description, scene_type, subscribe_count, subscribe_time }] */
export function getUserSubscriptions() {
  return unwrap(legacyCall('api', 'get_user_subscriptions', { method: 'get' }));
}

/** 订阅日志分页：data { total, page, pageSize, list }（参数 page/pageSize/action/sort） */
export function getUserSubscriptionLogs(params?: Record<string, any>) {
  return unwrap(
    legacyCall('api', 'get_user_subscription_logs', {
      method: 'get',
      data: { ...(params ?? {}) }
    })
  );
}

/**
 * 增加一次订阅（api.php save_subscription，POST template_id）
 * 注意：后端要求用户已有 wx_openid，网页端通常会提示「请先获取OpenID」，仅作能力封装
 */
export function saveSubscription(templateId: string) {
  return unwrap(
    legacyCall('api', 'save_subscription', {
      data: { template_id: templateId }
    })
  );
}

/* ================= OAuth 绑定（user/ajax.php） ================= */

/** 渠道列表：整包 { enabled, channels: { type: {name, icon, color, svg} } } */
export function getOAuthChannels() {
  return legacyRawOk(
    legacyCall('user', 'get_oauth_channels', { method: 'get' })
  );
}

/** 已绑定列表：整包 { binds:[{type,name,nickname,avatar,create_time}], enabled, channels } */
export function getOAuthBinds() {
  return legacyRawOk(legacyCall('user', 'get_oauth_binds', { method: 'get' }));
}

/** 获取第三方授权 URL（绑定场景 state=bind）；成功返回 url 字符串 */
export async function getOAuthUrl(
  type: string,
  state = 'bind'
): Promise<string> {
  const res: any = await legacyCall('user', 'get_oauth_url', {
    data: { type, state }
  });
  if (res.code === 0 && res.url) {
    return res.url;
  }
  return Promise.reject(
    new Error(res.message || res.msg || '获取授权地址失败')
  );
}

export function unbindOAuth(type: string) {
  return unwrap(legacyCall('user', 'unbind_oauth', { data: { type } }));
}

/* ================= 意见反馈（api.php） ================= */

/**
 * 提交反馈（POST api.php submit_feedback，表单字段 name/phone/email/subject/content/captcha?）
 * 后台开启人机验证时需附图片验证码 captcha（与登录同一 Session 验证码）
 */
export function submitFeedback(data: Record<string, any>) {
  return unwrap(legacyCall('api', 'submit_feedback', { data }));
}

/**
 * 我的反馈（GET api.php get_my_feedbacks，参数 page/size）
 * data：{ list, total, page, size, has_more, form_open, form_captcha }
 */
export function getMyFeedbacks(params?: { page?: number; size?: number }) {
  return unwrap(
    legacyCall('api', 'get_my_feedbacks', {
      method: 'get',
      data: { ...(params ?? {}) }
    })
  );
}

/* ================= 账号注销（user/ajax.php） ================= */

/** 注销状态：整包字段在顶层 { enable, verify_mode, cooling_enable, cooling_days, is_cancelling, cancel_time, expire_time, remain_days } */
export function getCancellationStatus() {
  return legacyRawOk(
    legacyCall('user', 'cancellation_status', { method: 'get' })
  );
}

/** 发送注销邮箱验证码（verify_mode 含 email 时可用，60 秒频控） */
export function sendCancelCode() {
  return unwrap(legacyCall('user', 'send_cancel_code', { data: {} }));
}

/**
 * 身份核验（第三步）：需附人机验证 captcha（或 tc_ticket/tc_randstr），
 * 并按 verify_mode 附 password 和/或 email_code；通过后服务端签发一次性核验凭据
 */
export function verifyCancelIdentity(data: Record<string, any>) {
  return unwrap(legacyCall('user', 'verify_cancel_identity', { data }));
}

/**
 * 确认注销：必传 agree=1 与 confirm_text='我已确认注销后用户数据无法找回并确认注销'。
 * 返回整包（含 immediate 或 expire_time 顶层字段）
 */
export function cancelAccount(data: Record<string, any>) {
  return legacyRawOk(legacyCall('user', 'cancel_account', { data }));
}

/* ================= AI 对话（api.php ai_models / ai_chat） ================= */

/** 模型列表：data { models: string[], default: string, fallback?: boolean } */
export function getAiModels() {
  return unwrap(legacyCall('api', 'ai_models', { method: 'get' }));
}

export interface AiChatMessage {
  role: 'user' | 'assistant' | 'system';
  content: string;
}

/**
 * AI 对话流式调用（与旧 php/user/chat.php 相同协议）：
 * POST /php/api.php?act=ai_chat（表单 messages=JSON字符串 & model=），
 * 服务端以 NDJSON 逐行返回 JSON：{content:增量} / {error} / {done:true}。
 * 用 fetch(credentials:'include') 流式读取实现打字机输出，返回累计全文。
 */
export async function aiChatStream(
  messages: AiChatMessage[],
  model: string,
  onChunk: (fullText: string) => void
): Promise<string> {
  const body = new URLSearchParams();
  body.append('messages', JSON.stringify(messages));
  if (model) {
    body.append('model', model);
  }

  const res = await fetch('/php/api.php?act=ai_chat', {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: body.toString()
  });
  if (!res.ok || !res.body) {
    throw new Error(`请求失败（HTTP ${res.status}）`);
  }

  const reader = res.body.getReader();
  const decoder = new TextDecoder('utf-8');
  let buf = '';
  let full = '';

  const handleLine = (line: string) => {
    const text = line.trim();
    if (!text) {
      return;
    }
    let obj: any;
    try {
      obj = JSON.parse(text);
    } catch {
      return;
    }
    if (obj.error) {
      throw new Error(obj.error);
    }
    if (typeof obj.content === 'string') {
      full += obj.content;
      onChunk(full);
    }
  };

  for (;;) {
    const { done, value } = await reader.read();
    if (done) {
      break;
    }
    buf += decoder.decode(value, { stream: true });
    const parts = buf.split('\n');
    buf = parts.pop() ?? '';
    for (const part of parts) {
      handleLine(part);
    }
  }
  if (buf.trim()) {
    handleLine(buf);
  }
  return full;
}
