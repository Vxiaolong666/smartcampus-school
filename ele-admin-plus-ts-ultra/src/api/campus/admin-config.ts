import { eleGet, legacyCall, pageOf, unwrap } from './http';
import type { PageResult } from '@/api';

/**
 * 管理员后台「配置/设置」类接口
 *
 * - 读取：ele/Api.php 新接口（php/ele/modules/admin_config.php 注册，eleGet + unwrap）
 * - 保存：复用 Adminq/Ajax.php 既有 act（legacyCall('admin', act, { data })）
 *   字段名与旧页面表单 name 一字不差（见各保存函数的注释与来源文件）。
 */

function idOf(rowOrId: number | any): number {
  if (typeof rowOrId === 'number') {
    return rowOrId;
  }
  return Number(rowOrId?.id ?? 0);
}

function pick(data: Record<string, any>, keys: string[]) {
  const out: Record<string, any> = {};
  keys.forEach((k) => {
    if (data[k] !== undefined) {
      out[k] = data[k];
    }
  });
  return out;
}

/* ================= 读取（ele/Api.php） ================= */

/** 基本设置（set.php：网站信息 + 每日维护时段，含 maintColumnsReady） */
export function getBasicSettings() {
  return unwrap<any>(eleGet('settings/basic'));
}

/** 邮件设置（smtp.php 的 conf 键） */
export function getSmtpSettings() {
  return unwrap<any>(eleGet('settings/smtp'));
}

/** 微信小程序配置（wx_config.php：nteam_wx_config 最新一行 appid/secret/name） */
export function getWxSettings() {
  return unwrap<any>(eleGet('settings/wx'));
}

/** AI 配置（ai_config.php：AI_Token/AI_BaseURL/AI_Model） */
export function getAiSettings() {
  return unwrap<any>(eleGet('settings/ai'));
}

/** 注销配置（cancel_config.php 的 $cfg：enable/verify_mode/cooling 相关/mail 相关键） */
export function getCancelSettings() {
  return unwrap<any>(eleGet('settings/cancel'));
}

/** 注销记录分页（nteam_account_deletions，可传 status 筛选） */
export function getCancelRecordPage(params?: Record<string, any>) {
  return pageOf('cancel-record/page', params);
}

/** 聚合登录渠道配置（oauth_config.php：enable/appid/appkey/channels + channels_meta） */
export function getOauthSettings() {
  return unwrap<any>(eleGet('settings/oauth'));
}

/** OAuth 绑定记录分页（nteam_user_oauth LEFT JOIN nteam_users） */
export function getOauthBindingPage(params?: Record<string, any>) {
  return pageOf('oauth-binding/page', params);
}

/** 教务推送配置全量（config + semesters/modes 元数据 + 模板下拉 + stats） */
export function getAcademicPushConfig() {
  return unwrap<any>(eleGet('academic-push/config'));
}

/**
 * 教务推送日志分页（nteam_academic_push_logs，ele 新接口 academic-push/logs）。
 * 说明：Ajax.php 的 get_push_logs 实际查询电费日志表 nteam_push_logs
 * （Ajax.php:1187-1194），与本页日志/清空目标不一致，故教务推送日志走新接口；
 * getPushLogs 仍保留为对旧接口的封装（电费推送日志）。
 */
export function getAcademicPushLogs(params?: Record<string, any>) {
  return pageOf('academic-push/logs', params);
}

/** 电费配置全量（config + 微信模板下拉） */
export function getPowerConfig() {
  return unwrap<any>(eleGet('power/config'));
}

/** 官网配置全量（{ config, downloads, faqs, tablesReady }） */
export function getHomeConfig() {
  return unwrap<any>(eleGet('home/config'));
}

/** 定时任务说明（cron_config.php 展示内容：tasks/notes/baotaSteps） */
export function getCronInfo() {
  return unwrap<any>(eleGet('cron/info'));
}

/** 课程模式列表（list/count/tableReady/modeOptions/defaultPeriods） */
export function getScheduleModes() {
  return unwrap<any>(eleGet('schedule-time/modes'));
}

/** 单个课程模式节次详情（按 id） */
export function getScheduleTimeDetail(id: number) {
  return unwrap<any>(eleGet('schedule-time/detail', { id }));
}

/* ================= 保存（Adminq/Ajax.php 既有 act） ================= */

/**
 * 基本设置保存：Ajax act=set（set.php 的 saveSetting 表单，与 smtp.php 共用）
 * 字段：Name/SiteName/Url/Descriptison/index_fang/Jump/Keywords/ICP
 * （index_fang 为 set.php 表单小写 name；Ajax set 会遍历全部 POST 并 saveSetting）
 */
export function saveBasicSettings(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'set', {
      data: pick(data, [
        'Name',
        'SiteName',
        'Url',
        'Descriptison',
        'index_fang',
        'Jump',
        'Keywords',
        'ICP'
      ])
    })
  );
}

/** 每日维护时段保存：Ajax act=save_maintenance_config（set.php 第二个表单） */
export function saveMaintenanceConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_maintenance_config', {
      data: pick(data, ['Maintenance_Start', 'Maintenance_End'])
    })
  );
}

/** 邮件设置保存：Ajax act=set（smtp.php 的 saveSetting 表单） */
export function saveSmtpSettings(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'set', {
      data: pick(data, [
        'Mail_Site_Url',
        'Mail_Smtp',
        'Mail_Port',
        'Mail_Secure',
        'Mail_Name',
        'Mail_Pwd',
        'Mail_Admin_Emails',
        'Mail_Same_Email_Interval',
        'Mail_Platform_Per_Minute'
      ])
    })
  );
}

/** 发送测试邮件：Ajax act=testMail，参数 test_email（smtp.php 测试表单） */
export function testMail(testEmail: string) {
  return unwrap(
    legacyCall('admin', 'testMail', { data: { test_email: testEmail } })
  );
}

/** AI 配置保存：Ajax act=ai_config_save，仅写 AI_Token/AI_BaseURL/AI_Model */
export function saveAiConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'ai_config_save', {
      data: pick(data, ['AI_Token', 'AI_BaseURL', 'AI_Model'])
    })
  );
}

/** 微信小程序配置保存：Ajax act=save_wx_config（appid/secret/name） */
export function saveWxConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_wx_config', {
      data: pick(data, ['appid', 'secret', 'name'])
    })
  );
}

/**
 * 聚合登录配置保存：Ajax act=save_oauth_config
 * channels 为数组（旧页 channels[] 多选），表单编码时自动展开为 channels[]
 */
export function saveOauthConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_oauth_config', {
      data: {
        enable: data.enable ?? 0,
        appid: data.appid ?? '',
        appkey: data.appkey ?? '',
        channels: data.channels ?? []
      }
    })
  );
}

/** 解绑单条 OAuth 绑定：Ajax act=delete_oauth_binding（{id}） */
export function deleteOauthBinding(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'delete_oauth_binding', { data: { id: idOf(rowOrId) } })
  );
}

/** 清除无效 OAuth 绑定（关联用户不存在）：Ajax act=clear_invalid_oauth */
export function clearInvalidOauth() {
  return unwrap(legacyCall('admin', 'clear_invalid_oauth', { data: {} }));
}

/** 注销配置保存：Ajax act=save_cancel_config（enable/verify_mode/cooling 相关/mail 相关键） */
export function saveCancelConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_cancel_config', {
      data: pick(data, [
        'enable',
        'verify_mode',
        'cooling_enable',
        'cooling_days',
        'mail_submit',
        'mail_deleted',
        'mail_revoked'
      ])
    })
  );
}

/** 删除单条注销记录：Ajax act=delete_cancel_record（{id}，pending 冷静期记录会被后端拒绝） */
export function deleteCancelRecord(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'delete_cancel_record', { data: { id: idOf(rowOrId) } })
  );
}

/** 清空注销记录（保留 pending）：Ajax act=clear_cancel_records */
export function clearCancelRecords() {
  return unwrap(legacyCall('admin', 'clear_cancel_records', { data: {} }));
}

/** 教务推送配置保存：Ajax act=save_academic_push_config（academic_push_config.php 的 11 个字段） */
export function saveAcademicPushConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_academic_push_config', {
      data: pick(data, [
        'schedule_reminder_enabled',
        'grade_notify_enabled',
        'wechat_push_enabled',
        'email_push_enabled',
        'schedule_reminder_time',
        'quiet_hours_start',
        'quiet_hours_end',
        'grade_semester',
        'schedule_template_id',
        'grade_template_id',
        'default_schedule_mode'
      ])
    })
  );
}

/**
 * 旧推送日志列表读接口：Ajax act=get_push_logs（GET，参数 page/page_size/status/notify_type）
 * 注意：该接口在 Ajax.php 中查询的是电费日志表 nteam_push_logs，返回 {list,total}；
 * 本函数仅做分页结构适配（count=total），教务推送日志请用 getAcademicPushLogs。
 */
export async function getPushLogs(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  const data = await unwrap<any>(
    legacyCall('admin', 'get_push_logs', {
      method: 'get',
      data: {
        page: params?.page ?? 1,
        page_size: params?.limit ?? params?.page_size ?? 20,
        status: params?.status ?? -1,
        notify_type: params?.notify_type ?? ''
      }
    })
  );
  return { list: data?.list ?? [], count: data?.total ?? 0 };
}

/** 清空教务推送日志：Ajax act=clear_push_logs（截断 nteam_academic_push_logs） */
export function clearPushLogs() {
  return unwrap(legacyCall('admin', 'clear_push_logs', { data: {} }));
}

/** 清空成绩推送记录：Ajax act=clear_grade_records（截断 nteam_grade_push_records） */
export function clearGradeRecords() {
  return unwrap(legacyCall('admin', 'clear_grade_records', { data: {} }));
}

/** 异步刷新学期/课程模式缓存：Ajax act=academic_meta_refresh（GET，足迹页 foot.php 同款） */
export function refreshAcademicMeta() {
  return unwrap(
    legacyCall('admin', 'academic_meta_refresh', { method: 'get' })
  );
}

/** 电费配置保存：Ajax act=save_power_config（power_config.php 的 21 个字段） */
export function savePowerConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_power_config', {
      data: pick(data, [
        'price_per_kwh',
        'low_balance_threshold',
        'critical_balance_threshold',
        'daily_summary_enabled',
        'low_balance_enabled',
        'critical_balance_enabled',
        'arrears_enabled',
        'email_push_enabled',
        'wechat_push_enabled',
        'daily_summary_frequency',
        'low_balance_frequency',
        'critical_balance_frequency',
        'arrears_frequency',
        'threshold_amount',
        'usage_saving_threshold',
        'usage_normal_threshold',
        'quiet_hours_start',
        'quiet_hours_end',
        'power_fee_template_id',
        'power_report_template_id'
      ])
    })
  );
}

/** 清空电费推送日志：Ajax act=clear_power_push_logs（截断 nteam_push_logs） */
export function clearPowerPushLogs() {
  return unwrap(legacyCall('admin', 'clear_power_push_logs', { data: {} }));
}

/**
 * 官网基础配置保存：Ajax act=home_config_save
 * 字段含 download_intro/faq_intro（Ajax 必填循环，未提交会被写空，见 Ajax.php home_config_save）
 */
export function saveHomeConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'home_config_save', {
      data: pick(data, [
        'site_url',
        'contact_email',
        'contact_phone',
        'contact_qq',
        'contact_address',
        'contact_worktime',
        'contact_desc',
        'download_intro',
        'faq_intro'
      ])
    })
  );
}

/** 反馈配置保存：Ajax act=feedback_config_save（contact_form_open/contact_form_captcha） */
export function saveFeedbackConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'feedback_config_save', {
      data: pick(data, ['contact_form_open', 'contact_form_captcha'])
    })
  );
}

/** 官网下载方式保存（新增/编辑，id=0 为新增）：Ajax act=home_download_save */
export function saveHomeDownload(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'home_download_save', {
      data: {
        id: data.id ?? 0,
        title: data.title ?? '',
        url: data.url ?? '',
        icon: data.icon ?? '',
        description: data.description ?? '',
        sort: data.sort ?? 0,
        status: data.status ?? 1
      }
    })
  );
}

/** 删除官网下载方式：Ajax act=home_download_del（{id}） */
export function deleteHomeDownload(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'home_download_del', { data: { id: idOf(rowOrId) } })
  );
}

/** 官网 FAQ 保存（新增/编辑，id=0 为新增）：Ajax act=home_faq_save */
export function saveHomeFaq(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'home_faq_save', {
      data: {
        id: data.id ?? 0,
        category: data.category ?? '常见问题',
        question: data.question ?? '',
        answer: data.answer ?? '',
        sort: data.sort ?? 0,
        status: data.status ?? 1
      }
    })
  );
}

/** 删除官网 FAQ：Ajax act=home_faq_del（{id}） */
export function deleteHomeFaq(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'home_faq_del', { data: { id: idOf(rowOrId) } })
  );
}

/**
 * 课程模式（含节次）保存：Ajax act=save_schedule_mode
 * periods 传 JSON 字符串（旧页 JSON.stringify(periods)，元素 {name,start,end} HH:MM）
 */
export function saveScheduleMode(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'save_schedule_mode', {
      data: {
        id: data.id ?? 0,
        mode_name: data.mode_name ?? '',
        mode_id: data.mode_id ?? '',
        is_default: data.is_default ?? 0,
        sort_order: data.sort_order ?? 0,
        periods:
          typeof data.periods === 'string'
            ? data.periods
            : JSON.stringify(data.periods ?? [])
      }
    })
  );
}

/** 设为默认课程模式：Ajax act=set_default_schedule_mode（{id}） */
export function setDefaultScheduleMode(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'set_default_schedule_mode', {
      data: { id: idOf(rowOrId) }
    })
  );
}

/** 删除课程模式：Ajax act=delete_schedule_mode（{id}） */
export function deleteScheduleMode(rowOrId: number | any) {
  return unwrap(
    legacyCall('admin', 'delete_schedule_mode', { data: { id: idOf(rowOrId) } })
  );
}
