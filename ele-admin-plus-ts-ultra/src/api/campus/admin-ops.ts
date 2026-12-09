import type { PageResult } from '@/api';
import {
  eleGet,
  legacyCall,
  legacyUpload,
  pageOf,
  unwrap
} from '@/api/campus/http';

/**
 * 管理员后台运营类接口（横幅 / 开屏广告 / 版本管理 / 订阅消息 / 功能开关）
 *
 * - 只读列表/配置走 ele/Api.php（admin_ops.php 注册，act 含斜杠）；
 * - 写操作复用 Adminq/Ajax.php 既有 act（经 legacyCall('admin', ...)），
 *   字段名已逐一对齐 Ajax.php 对应 case 的 $_POST 读取（见各函数注释，行号为 Ajax.php）。
 */

/* ================= 横幅 =================
 * banner_save：$_POST id/title/image/url/url_wx/url_app/url_web/sort/status
 *   （Ajax.php:1812-1841；id>0 更新、否则新增，image 必填）
 * banner_del：$_POST id（Ajax.php:1865-1871）
 * upload_banner_image：$_FILES['file']，返回 data:{url,displayUrl}
 *   （Ajax.php:1771-1802；保存字段需用相对 url，field.uploadApi 只回填 url）
 */

export interface CampusBanner {
  id: number;
  title?: string;
  image?: string;
  url?: string;
  url_wx?: string;
  url_app?: string;
  url_web?: string;
  sort?: number;
  status?: number;
  [key: string]: any;
}

export function listBanners(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('banner/page', params);
}

export function saveBanner(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'banner_save', {
      data: {
        id: data.id ?? 0,
        title: data.title ?? '',
        image: data.image ?? '',
        url: data.url ?? '',
        url_wx: data.url_wx ?? '',
        url_app: data.url_app ?? '',
        url_web: data.url_web ?? '',
        sort: data.sort ?? 0,
        status: Number(data.status ?? 1) === 1 ? 1 : 0
      }
    })
  );
}

export function deleteBanner(id: number | string) {
  return unwrap(legacyCall('admin', 'banner_del', { data: { id } }));
}

/** 上传轮播图，返回相对路径 url（Ajax data.url）；CampusField type=image 要求返回 URL 字符串 */
export async function uploadBannerImage(file: File): Promise<string> {
  const data = await legacyUpload<any>(
    'admin',
    'upload_banner_image',
    'file',
    file
  );
  return data?.url ?? data?.path ?? data?.displayUrl ?? '';
}

/* ================= 开屏广告 =================
 * splash_save：$_POST id/title/image/url/url_wx/url_app/duration/sort/status
 *   （Ajax.php:2040-2048；duration 后端钳制 1-15，见 Ajax.php:2053-2054）
 * splash_del：$_POST id（Ajax.php:2083-2089）
 * upload_splash_image：$_FILES['file']，返回 data:{url,displayUrl}（Ajax.php:2003-2029）
 */

export interface CampusSplash {
  id: number;
  title?: string;
  image?: string;
  url?: string;
  url_wx?: string;
  url_app?: string;
  duration?: number;
  sort?: number;
  status?: number;
  [key: string]: any;
}

export function listSplashes(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('splash/page', params);
}

export function saveSplash(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'splash_save', {
      data: {
        id: data.id ?? 0,
        title: data.title ?? '',
        image: data.image ?? '',
        url: data.url ?? '',
        url_wx: data.url_wx ?? '',
        url_app: data.url_app ?? '',
        duration: data.duration ?? 3,
        sort: data.sort ?? 0,
        status: Number(data.status ?? 1) === 1 ? 1 : 0
      }
    })
  );
}

export function deleteSplash(id: number | string) {
  return unwrap(legacyCall('admin', 'splash_del', { data: { id } }));
}

/** 上传开屏图，返回相对路径 url（Ajax data.url） */
export async function uploadSplashImage(file: File): Promise<string> {
  const data = await legacyUpload<any>(
    'admin',
    'upload_splash_image',
    'file',
    file
  );
  return data?.url ?? data?.path ?? data?.displayUrl ?? '';
}

/* ================= App 版本 =================
 * app_version_save：$_POST id/version/version_code/platform/force_update/download_url/changelog/status
 *   （Ajax.php:1882-1889）；注意 force_update 以 isset($_POST['force_update']) 判定
 *   （Ajax.php:1886），表单传 0 也会被判为已勾选，故为 0 时必须省略该字段。
 * app_version_del：$_POST id（Ajax.php:1911-1914）
 * app_version_test_lanzou：$_POST url，返回 data:{direct_url,name,filesize,pwd}（Ajax.php:1924-1951）
 */

export interface CampusAppVersion {
  id: number;
  version?: string;
  version_code?: number;
  platform?: string;
  force_update?: number;
  download_url?: string;
  changelog?: string;
  status?: number;
  updated_at?: string;
  is_latest?: number;
  [key: string]: any;
}

export interface LanzouTestResult {
  direct_url?: string;
  name?: string;
  filesize?: string;
  pwd?: string;
  [key: string]: any;
}

export function listAppVersions(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('version/page', params);
}

export function saveAppVersion(data: Record<string, any>) {
  const payload: Record<string, any> = {
    id: data.id ?? 0,
    version: data.version ?? '',
    version_code: data.version_code ?? 0,
    platform: data.platform ?? 'all',
    download_url: data.download_url ?? '',
    changelog: data.changelog ?? '',
    status: data.status ?? 1
  };
  // 后端以 isset($_POST['force_update']) 判定，发送 0 也会被判为强制更新，必须省略
  if (Number(data.force_update) === 1) {
    payload.force_update = 1;
  }
  return unwrap(legacyCall('admin', 'app_version_save', { data: payload }));
}

export function deleteAppVersion(id: number | string) {
  return unwrap(legacyCall('admin', 'app_version_del', { data: { id } }));
}

/** 测试蓝奏云链接解析（行内按钮触发）；非蓝奏云链接后端返回错误文案，由 unwrap 抛出 */
export function testAppVersionLanzou(url: string) {
  return unwrap<LanzouTestResult>(
    legacyCall('admin', 'app_version_test_lanzou', { data: { url } })
  );
}

/* ================= 订阅消息 =================
 * save_wx_template：$_POST id/template_id/name/scene_type/description/fields/default_data/status
 *   （Ajax.php:1034-1041；id>0 更新、否则新增且 template_id 不可重复）
 * delete_wx_template：$_POST id（Ajax.php:1069-1073）
 * add_subscription_count：$_POST id/count/remark（Ajax.php:1280-1287，作用于用户订阅行 id）
 * reset_subscription_count：$_POST id（Ajax.php:1308-1313）
 * 列表读接口：subscription/templates、subscription/page、subscription/log/page（admin_ops.php）
 */

export interface CampusWxTemplate {
  id: number;
  template_id?: string;
  name?: string;
  scene_type?: string;
  description?: string;
  fields?: string;
  default_data?: string;
  status?: number;
  [key: string]: any;
}

export function listWxTemplates(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('subscription/templates', params);
}

/** 用户订阅列表（nteam_subscriptions JOIN 用户与模板名，支持 keyword/template 筛选） */
export function listSubscriptions(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('subscription/page', params);
}

/** 订阅操作日志（走 admin_ops.php 复刻接口，字段含 action_name；不直用旧 get_subscription_logs，见后端注释） */
export function listSubscriptionLogs(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('subscription/log/page', params);
}

export function saveWxTemplate(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_wx_template', {
      data: {
        id: data.id ?? 0,
        template_id: data.template_id ?? '',
        name: data.name ?? '',
        scene_type: data.scene_type ?? '',
        description: data.description ?? '',
        fields: data.fields ?? '',
        default_data: data.default_data ?? '',
        status: Number(data.status ?? 1) === 1 ? 1 : 0
      }
    })
  );
}

export function deleteWxTemplate(id: number | string) {
  return unwrap(legacyCall('admin', 'delete_wx_template', { data: { id } }));
}

/** 给某条用户订阅增加次数（旧页弹窗：count + remark，remark 仅记入参数、后端写入操作日志） */
export function addSubscriptionCount(
  id: number | string,
  count: number | string,
  remark = ''
) {
  return unwrap(
    legacyCall('admin', 'add_subscription_count', {
      data: { id, count, remark }
    })
  );
}

/** 重置某条用户订阅的剩余次数为 0 */
export function resetSubscriptionCount(id: number | string) {
  return unwrap(
    legacyCall('admin', 'reset_subscription_count', { data: { id } })
  );
}

/* ================= 功能开关 =================
 * add_feature_setting：$_POST feature_name/feature_key/is_enabled/announcement/announcement_type/follow_global
 *   （Ajax.php:833-839；feature_key 仅字母/数字/下划线/短横线且不可用保留标识 global_announcement）
 * update_feature_setting：$_POST id/is_enabled/announcement/announcement_type/follow_global
 *   （Ajax.php:776-781；feature_name/feature_key 不参与更新，旧编辑弹窗中为只读）
 * delete_feature_setting：$_POST id（Ajax.php:808-812）
 * toggle_feature_status：$_POST id/is_enabled（Ajax.php:879-880）
 * toggle_feature_follow：$_POST id/follow_global（Ajax.php:907-908）
 * save_ai_disabled_action：$_POST disabled_action（mask/redirect，Ajax.php:926-933；
 *   存 wx_ai_chat 行 disabled_action 列，旧页 feature_settings.php:18-19）
 * save_global_announcement：$_POST is_enabled/announcement/announcement_type
 *   （Ajax.php:961-967；存保留标识 global_announcement 一行）
 */

export interface CampusFeature {
  id: number;
  feature_name?: string;
  feature_key?: string;
  is_enabled?: number;
  announcement?: string;
  announcement_type?: string;
  follow_global?: number;
  disabled_action?: string;
  updated_at?: string;
  [key: string]: any;
}

export function listFeatures(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('feature/page', params);
}

export function addFeatureSetting(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'add_feature_setting', {
      data: {
        feature_name: data.feature_name ?? '',
        feature_key: data.feature_key ?? '',
        is_enabled: Number(data.is_enabled ?? 1) === 1 ? 1 : 0,
        announcement: data.announcement ?? '',
        announcement_type: data.announcement_type ?? 'info',
        follow_global: Number(data.follow_global ?? 1) === 1 ? 1 : 0
      }
    })
  );
}

export function updateFeatureSetting(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'update_feature_setting', {
      data: {
        id: data.id,
        is_enabled: Number(data.is_enabled ?? 0) === 1 ? 1 : 0,
        announcement: data.announcement ?? '',
        announcement_type: data.announcement_type ?? 'info',
        follow_global: Number(data.follow_global ?? 1) === 1 ? 1 : 0
      }
    })
  );
}

export function deleteFeatureSetting(id: number | string) {
  return unwrap(
    legacyCall('admin', 'delete_feature_setting', { data: { id } })
  );
}

export function toggleFeatureStatus(id: number | string, isEnabled: number) {
  return unwrap(
    legacyCall('admin', 'toggle_feature_status', {
      data: { id, is_enabled: Number(isEnabled) === 1 ? 1 : 0 }
    })
  );
}

export function toggleFeatureFollow(id: number | string, followGlobal: number) {
  return unwrap(
    legacyCall('admin', 'toggle_feature_follow', {
      data: { id, follow_global: Number(followGlobal) === 1 ? 1 : 0 }
    })
  );
}

/** 读取「AI 禁用行为」（wx_ai_chat.disabled_action：mask/redirect） */
export function getAiDisabledAction() {
  return unwrap<{ disabled_action: string }>(eleGet('feature/ai-actions'));
}

/** 保存「AI 禁用行为」：入参可传单值字符串或 { disabled_action } 对象 */
export function saveAiDisabledAction(
  data: string | { disabled_action: string }
) {
  const disabledAction =
    typeof data === 'string' ? data : (data?.disabled_action ?? '');
  return unwrap(
    legacyCall('admin', 'save_ai_disabled_action', {
      data: { disabled_action: disabledAction }
    })
  );
}

/** 读取全局公告配置（is_enabled/announcement/announcement_type） */
export function getGlobalAnnouncement() {
  return unwrap<{
    is_enabled: number;
    announcement: string;
    announcement_type: string;
  }>(eleGet('feature/global-announcement'));
}

export function saveGlobalAnnouncement(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_global_announcement', {
      data: {
        is_enabled: Number(data.is_enabled ?? 0) === 1 ? 1 : 0,
        announcement: data.announcement ?? '',
        announcement_type: data.announcement_type ?? 'info'
      }
    })
  );
}

/** 开屏广告全局开关读取（nteam_config.splash_enabled） */
export function getSplashGlobal() {
  return unwrap(eleGet('splash/global'));
}

/** 开屏广告全局开关保存（复用 Ajax act=set） */
export function setSplashGlobal(enabled: number) {
  return unwrap(
    legacyCall('admin', 'set', { data: { splash_enabled: enabled } })
  );
}

/** App 强更全局开关读取（nteam_config.app_update_enabled） */
export function getVersionGlobal() {
  return unwrap(eleGet('version/global'));
}

/** App 强更全局开关保存（复用 Ajax act=set） */
export function setVersionGlobal(enabled: number) {
  return unwrap(
    legacyCall('admin', 'set', { data: { app_update_enabled: enabled } })
  );
}
