import type { PageResult } from '@/api';
import { eleGet, legacyCall, pageOf, unwrap } from '@/api/campus/http';

/**
 * 管理员后台核心接口
 *
 * - 只读列表/详情/统计走 ele/Api.php（admin_core.php 注册，act 含斜杠）；
 * - 写操作复用 Adminq/Ajax.php 既有 act（经 legacyCall('admin', ...)），
 *   字段名已逐一对齐 Ajax.php 对应 case 的 $_POST 读取（见各函数注释）。
 */

/* ================= 仪表盘 ================= */

export interface DashboardStats {
  /** 用户总数 */
  userCount: number;
  /** 管理员总数 */
  adminCount: number;
  /** 教务绑定数 */
  academicAccountCount: number;
  /** 宿舍绑定数（status=1） */
  dormitoryBindingCount: number;
  /** 已发布公告数 */
  announcementCount: number;
  /** 今日新增用户数 */
  todayNewUserCount: number;
  /** 今日操作日志数 */
  todayOperationLogCount: number;
  /** 待处理反馈数（handle_status=0） */
  pendingFeedbackCount: number;
  /** 未读反馈数（status=0） */
  unreadFeedbackCount: number;
}

export function getDashboardStats(): Promise<DashboardStats> {
  return unwrap<DashboardStats>(eleGet('dashboard/stats'));
}

/* ================= 用户管理 =================
 * Ajax.php case 'setUser'：type 取 $_GET['type']（legacyCall params），
 * - edit：id, qq, points, level, is_banned, email_verified
 * - add：username, password, email, qq, points, level, is_banned, email_verified
 * - ban/unban/del：id
 */

export interface CampusUser {
  id: number;
  username?: string;
  email?: string;
  qq?: string;
  points?: number;
  level?: number;
  is_banned?: number;
  email_verified?: number;
  is_cancelling?: number;
  register_time?: string;
  [key: string]: any;
}

export function listUsers(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('user/page', params);
}

/** 编辑用户（setUser&type=edit；username/email 不在可编辑范围内，后端不读取） */
export function updateUser(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'setUser', {
      params: { type: 'edit' },
      data: {
        id: data.id,
        qq: data.qq ?? '',
        points: data.points ?? 0,
        level: data.level ?? 0,
        is_banned: data.is_banned ?? 0,
        email_verified: data.email_verified ?? 0
      }
    })
  );
}

/** 新增用户（setUser&type=add；必填 username/password/email，后端校验用户名与邮箱唯一性） */
export function addUser(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'setUser', {
      params: { type: 'add' },
      data: {
        username: data.username ?? '',
        password: data.password ?? '',
        email: data.email ?? '',
        qq: data.qq ?? '',
        points: data.points ?? 0,
        level: data.level ?? 1,
        is_banned: data.is_banned ?? 0,
        email_verified: data.email_verified ?? 0
      }
    })
  );
}

/** 封禁用户（setUser&type=ban） */
export function banUser(id: number | string) {
  return unwrap(
    legacyCall('admin', 'setUser', { params: { type: 'ban' }, data: { id } })
  );
}

/** 解封用户（setUser&type=unban） */
export function unbanUser(id: number | string) {
  return unwrap(
    legacyCall('admin', 'setUser', { params: { type: 'unban' }, data: { id } })
  );
}

/** 删除用户（setUser&type=del，后端级联删除其个人数据） */
export function deleteUser(id: number | string) {
  return unwrap(
    legacyCall('admin', 'setUser', { params: { type: 'del' }, data: { id } })
  );
}

/* ================= 管理员管理 =================
 * AddAdmin：$_POST adminUser/adminPwd/adminQq/adminRank 均必填
 * EditAdmin：$_POST id/adminUser/adminQq/adminRank 必填，adminPwd 留空不修改
 * DelAdmin：$_POST id
 */

export interface CampusAdmin {
  id: number;
  adminUser?: string;
  adminQq?: string;
  adminRank?: number;
  [key: string]: any;
}

export function listAdmins(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('admin/page', params);
}

export function addAdmin(data: Record<string, any>) {
  // 后端以 md5(明文) 判空，空密码会得到 md5('') 而非空值，前端先行拦截（复刻旧弹窗 required）
  if (!data.adminPwd) {
    return Promise.reject(new Error('密码不能为空'));
  }
  return unwrap(
    legacyCall('admin', 'AddAdmin', {
      data: {
        adminUser: data.adminUser ?? '',
        adminPwd: data.adminPwd ?? '',
        adminQq: data.adminQq ?? '',
        adminRank: data.adminRank ?? 2
      }
    })
  );
}

export function updateAdmin(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'EditAdmin', {
      data: {
        id: data.id,
        adminUser: data.adminUser ?? '',
        adminPwd: data.adminPwd ?? '',
        adminQq: data.adminQq ?? '',
        adminRank: data.adminRank ?? 2
      }
    })
  );
}

export function deleteAdmin(id: number | string) {
  return unwrap(legacyCall('admin', 'DelAdmin', { data: { id } }));
}

/* ================= 公告管理 =================
 * save_announcement：$_POST id/title/content/thumbnail/image/author 必传（可空字符串），
 *                   is_top/is_published 以 isset 判定，未传即 0 —— 故为 0 时不发送该字段；
 * delete_announcement：$_POST id
 */

export interface CampusAnnouncement {
  id: number;
  title?: string;
  content?: string;
  thumbnail?: string;
  image?: string;
  author?: string;
  is_top?: number;
  is_published?: number;
  view_count?: number;
  create_time?: string;
  [key: string]: any;
}

export function listAnnouncements(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('announcement/page', params);
}

export function getAnnouncementDetail(
  id: number | string
): Promise<CampusAnnouncement> {
  return unwrap<CampusAnnouncement>(eleGet('announcement/detail', { id }));
}

export function saveAnnouncement(data: Record<string, any>) {
  const payload: Record<string, any> = {
    id: data.id ?? 0,
    title: data.title ?? '',
    content: data.content ?? '',
    thumbnail: data.thumbnail ?? '',
    image: data.image ?? '',
    author: data.author ?? ''
  };
  // 后端以 isset($_POST['is_top']) 判定，发送 0 也会被判为已勾选，必须省略
  if (Number(data.is_top) === 1) {
    payload.is_top = 1;
  }
  if (Number(data.is_published) === 1) {
    payload.is_published = 1;
  }
  return unwrap(legacyCall('admin', 'save_announcement', { data: payload }));
}

export function deleteAnnouncement(id: number | string) {
  return unwrap(legacyCall('admin', 'delete_announcement', { data: { id } }));
}

/* ================= 协议管理 =================
 * agreement_save：$_POST id/akey/title/content/sort_order/status
 * agreement_del：$_POST id；agreement_status：$_POST id/status
 */

export interface CampusAgreement {
  id: number;
  akey?: string;
  title?: string;
  content?: string;
  sort_order?: number;
  status?: number;
  is_system?: number;
  updated_at?: string;
  [key: string]: any;
}

export function listAgreements(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('agreement/page', params);
}

export function getAgreementDetail(
  id: number | string
): Promise<CampusAgreement> {
  return unwrap<CampusAgreement>(eleGet('agreement/detail', { id }));
}

export function saveAgreement(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'agreement_save', {
      data: {
        id: data.id ?? 0,
        akey: data.akey ?? '',
        title: data.title ?? '',
        content: data.content ?? '',
        sort_order: data.sort_order ?? 0,
        status: data.status ?? 1
      }
    })
  );
}

export function deleteAgreement(id: number | string) {
  return unwrap(legacyCall('admin', 'agreement_del', { data: { id } }));
}

export function setAgreementStatus(id: number | string, status: number) {
  return unwrap(
    legacyCall('admin', 'agreement_status', { data: { id, status } })
  );
}

/* ================= 教务账号 =================
 * search_users：$_POST keyword（用户ID/用户名/邮箱/QQ，返回 id/username/email/qq）
 * add_academic_account：$_POST user_id/student_id/password/real_name（后端会登录教务系统验证）
 * update_academic_account：$_POST id/student_id/password/real_name
 * delete_academic_account：$_POST id
 */

export interface SearchedUser {
  id: number;
  username?: string;
  email?: string;
  qq?: string;
}

export function listAcademicAccounts(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('academic-account/page', params);
}

export function searchUsers(keyword: string): Promise<SearchedUser[]> {
  return unwrap<SearchedUser[]>(
    legacyCall('admin', 'search_users', { data: { keyword } })
  );
}

export function addAcademicAccount(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'add_academic_account', {
      data: {
        user_id: data.user_id ?? 0,
        student_id: data.student_id ?? '',
        password: data.password ?? '',
        real_name: data.real_name ?? ''
      }
    })
  );
}

export function updateAcademicAccount(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'update_academic_account', {
      data: {
        id: data.id,
        student_id: data.student_id ?? '',
        password: data.password ?? '',
        real_name: data.real_name ?? ''
      }
    })
  );
}

export function deleteAcademicAccount(id: number | string) {
  return unwrap(
    legacyCall('admin', 'delete_academic_account', { data: { id } })
  );
}

/* ================= 宿舍绑定 =================
 * update_dormitory_binding：$_POST id/school_area/building/room/alias/is_default（room_num 不可改）
 * delete_dormitory_binding：$_POST id（后端软删除 status=0）
 */

export function listDormitoryBindings(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('dormitory/page', params);
}

export function updateDormitoryBinding(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'update_dormitory_binding', {
      data: {
        id: data.id,
        school_area: data.school_area ?? '',
        building: data.building ?? '',
        room: data.room ?? '',
        alias: data.alias ?? '',
        is_default: Number(data.is_default) === 1 ? 1 : 0
      }
    })
  );
}

export function deleteDormitoryBinding(id: number | string) {
  return unwrap(
    legacyCall('admin', 'delete_dormitory_binding', { data: { id } })
  );
}

/* ================= 日志 ================= */

export function listOperationLogs(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('operation-log/page', params);
}

export function listMailLogs(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('mail-log/page', params);
}

/** 清空邮件日志（Ajax.php case 'clearMailLogs'，无 $_POST 字段） */
export function clearMailLogs() {
  return unwrap(legacyCall('admin', 'clearMailLogs', { data: {} }));
}

/* ================= 用户反馈 =================
 * contact_msg_read：$_POST id
 * contact_msg_status：$_POST id/handle_status（0待处理 1处理中 2已解决 3已驳回 4已忽略）/remark
 * contact_msg_del：$_POST id
 */

export function listFeedback(
  params?: Record<string, any>
): Promise<PageResult<any>> {
  return pageOf('feedback/page', params);
}

export function markFeedbackRead(id: number | string) {
  return unwrap(legacyCall('admin', 'contact_msg_read', { data: { id } }));
}

export function setFeedbackStatus(
  id: number | string,
  handleStatus: number,
  remark = ''
) {
  return unwrap(
    legacyCall('admin', 'contact_msg_status', {
      data: { id, handle_status: handleStatus, remark }
    })
  );
}

export function deleteFeedback(id: number | string) {
  return unwrap(legacyCall('admin', 'contact_msg_del', { data: { id } }));
}

/** 反馈提交配置读取（留言开关 / 人机验证开关） */
export function getFeedbackConfig() {
  return unwrap(eleGet('feedback/config'));
}

/** 反馈提交配置保存（feedback_config_save：contact_form_open / contact_form_captcha） */
export function saveFeedbackConfig(data: Record<string, any>) {
  return unwrap(
    legacyCall('admin', 'feedback_config_save', {
      data: {
        contact_form_open: Number(data.contact_form_open ?? 0) === 1 ? 1 : 0,
        contact_form_captcha:
          Number(data.contact_form_captcha ?? 0) === 1 ? 1 : 0
      }
    })
  );
}
