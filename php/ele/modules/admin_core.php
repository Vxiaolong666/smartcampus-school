<?php
/**
 * 管理员后台核心只读接口（Ele 前端适配）
 *
 * 仅注册只读列表/详情/统计接口；写操作（增删改）复用 Adminq/Ajax.php 既有 act，
 * 前端经 legacyCall('admin', ...) 调用，旧页面保持并行可用。
 * 全部接口先校验管理员登录态（ele_require_admin）。
 */

$ELE_ROUTES['dashboard/stats'] = 'ele_admin_core_dashboard_stats';
$ELE_ROUTES['user/page'] = 'ele_admin_core_user_page';
$ELE_ROUTES['admin/page'] = 'ele_admin_core_admin_page';
$ELE_ROUTES['announcement/page'] = 'ele_admin_core_announcement_page';
$ELE_ROUTES['announcement/detail'] = 'ele_admin_core_announcement_detail';
$ELE_ROUTES['agreement/page'] = 'ele_admin_core_agreement_page';
$ELE_ROUTES['agreement/detail'] = 'ele_admin_core_agreement_detail';
$ELE_ROUTES['academic-account/page'] = 'ele_admin_core_academic_account_page';
$ELE_ROUTES['dormitory/page'] = 'ele_admin_core_dormitory_page';
$ELE_ROUTES['operation-log/page'] = 'ele_admin_core_operation_log_page';
$ELE_ROUTES['mail-log/page'] = 'ele_admin_core_mail_log_page';
$ELE_ROUTES['feedback/page'] = 'ele_admin_core_feedback_page';
$ELE_ROUTES['feedback/config'] = 'ele_admin_core_feedback_config';

/** 反馈提交配置（nteam_home_config：contact_form_open / contact_form_captcha，缺失默认启用，与旧页 fbCfgOn 口径一致） */
function ele_admin_core_feedback_config()
{
    ele_require_admin();
    global $DB;
    $open = 1;
    $captcha = 1;
    try {
        $row = $DB->getRow("SELECT contact_form_open, contact_form_captcha FROM nteam_home_config WHERE id=1");
        if ($row) {
            $open = intval($row['contact_form_open']) === 1 ? 1 : 0;
            $captcha = intval($row['contact_form_captcha']) === 1 ? 1 : 0;
        }
    } catch (Exception $e) {
        // 表/字段缺失时保持默认启用
    }
    ele_ok(['contact_form_open' => $open, 'contact_form_captcha' => $captcha]);
}

/** 安全计数：表/字段缺失时返回 0，避免统计接口整体失败 */
function ele_admin_core_count($sql)
{
    global $DB;
    try {
        return intval($DB->getColumn($sql));
    } catch (Exception $e) {
        return 0;
    }
}

/** 是否携带了非空的同名参数（区分未传与传了 0 / ''） */
function ele_admin_core_has_param($key)
{
    $v = ele_p($key, null);
    return $v !== null && $v !== '';
}

/**
 * 仪表盘统计（口径参考 Adminq/index.php 首页统计 + 今日操作日志/待处理反馈）
 * 返回字段：
 * - userCount 用户总数、adminCount 管理员总数、academicAccountCount 教务绑定数
 * - dormitoryBindingCount 宿舍绑定数（status=1）、announcementCount 已发布公告数
 * - todayNewUserCount 今日新增用户数、todayOperationLogCount 今日操作日志数
 * - pendingFeedbackCount 待处理反馈数（handle_status=0）、unreadFeedbackCount 未读反馈数（status=0）
 */
function ele_admin_core_dashboard_stats()
{
    ele_require_admin();
    global $DB;

    $stats = $DB->getRow("
        SELECT
            (SELECT COUNT(*) FROM nteam_admin) as adminCount,
            (SELECT COUNT(*) FROM nteam_users) as userCount,
            (SELECT COUNT(*) FROM nteam_academic_accounts) as academicAccountCount,
            (SELECT COUNT(*) FROM nteam_dormitory_bindings WHERE status=1) as dormitoryBindingCount,
            (SELECT COUNT(*) FROM nteam_announcements WHERE is_published=1) as announcementCount,
            (SELECT COUNT(*) FROM nteam_users WHERE DATE(register_time) = CURDATE()) as todayNewUserCount,
            (SELECT COUNT(*) FROM nteam_log WHERE DATE(data) = CURDATE()) as todayOperationLogCount
    ");
    if (!is_array($stats)) {
        $stats = [];
    }
    foreach ($stats as $k => $v) {
        $stats[$k] = intval($v);
    }

    // 待处理反馈：handle_status 为反馈升级后的字段，缺失时回退到已读标记 status=0
    $pending = ele_admin_core_count("SELECT COUNT(*) FROM nteam_contact_msgs WHERE handle_status=0");
    $stats['pendingFeedbackCount'] = $pending;
    $stats['unreadFeedbackCount'] = ele_admin_core_count("SELECT COUNT(*) FROM nteam_contact_msgs WHERE status=0");

    ele_ok($stats);
}

/** 用户列表（nteam_users，剔除 password 字段；支持 username/email/qq/keyword 搜索） */
function ele_admin_core_user_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    foreach (array('username', 'email', 'qq') as $field) {
        $v = ele_str($field);
        if ($v !== '') {
            $where .= " AND `$field` LIKE '%$v%'";
        }
    }
    $keyword = ele_str('keyword');
    if ($keyword !== '') {
        $where .= " AND (username LIKE '%$keyword%' OR email LIKE '%$keyword%' OR qq LIKE '%$keyword%')";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_users WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_users WHERE $where ORDER BY id DESC LIMIT $offset, $limit") ?: [];
    foreach ($rows as &$row) {
        unset($row['password']);
    }
    unset($row);

    ele_ok(ele_page_result($rows, $count));
}

/** 管理员列表（nteam_admin，剔除 adminPwd 字段） */
function ele_admin_core_admin_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $adminUser = ele_str('adminUser');
    if ($adminUser !== '') {
        $where .= " AND `adminUser` LIKE '%$adminUser%'";
    }
    $adminQq = ele_str('adminQq');
    if ($adminQq !== '') {
        $where .= " AND `adminQq` LIKE '%$adminQq%'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_admin WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_admin WHERE $where ORDER BY id ASC LIMIT $offset, $limit") ?: [];
    foreach ($rows as &$row) {
        unset($row['adminPwd']);
    }
    unset($row);

    ele_ok(ele_page_result($rows, $count));
}

/** 公告列表（nteam_announcements，搜索标题/状态，置顶优先） */
function ele_admin_core_announcement_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $title = ele_str('title');
    if ($title !== '') {
        $where .= " AND `title` LIKE '%$title%'";
    }
    if (ele_admin_core_has_param('status')) {
        $where .= " AND `is_published`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_announcements WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_announcements WHERE $where ORDER BY is_top DESC, create_time DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 公告详情（按 id） */
function ele_admin_core_announcement_detail()
{
    ele_require_admin();
    global $DB;

    $id = ele_int('id');
    if ($id <= 0) {
        ele_fail('参数错误');
    }
    $row = $DB->getRow("SELECT * FROM nteam_announcements WHERE id='$id'");
    if (!$row) {
        ele_fail('公告不存在');
    }

    ele_ok($row);
}

/** 协议列表（nteam_agreements，按排序升序；新前端列表包含 content 以便编辑弹窗直接填充） */
function ele_admin_core_agreement_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $title = ele_str('title');
    if ($title !== '') {
        $where .= " AND `title` LIKE '%$title%'";
    }
    $akey = ele_str('akey');
    if ($akey !== '') {
        $where .= " AND `akey` LIKE '%$akey%'";
    }
    if (ele_admin_core_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_agreements WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_agreements WHERE $where ORDER BY `sort_order` ASC, `id` ASC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 协议详情（按 id） */
function ele_admin_core_agreement_detail()
{
    ele_require_admin();
    global $DB;

    $id = ele_int('id');
    if ($id <= 0) {
        ele_fail('参数错误');
    }
    $row = $DB->getRow("SELECT * FROM nteam_agreements WHERE `id`='$id' LIMIT 1");
    if (!$row) {
        ele_fail('协议不存在');
    }

    ele_ok($row);
}

/** 教务账号列表（复刻 academic_accounts.php 顶部 JOIN 查询，支持 student_id/username 搜索） */
function ele_admin_core_academic_account_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $studentId = ele_str('student_id');
    if ($studentId !== '') {
        $where .= " AND a.student_id LIKE '%$studentId%'";
    }
    $username = ele_str('username');
    if ($username !== '') {
        $where .= " AND u.username LIKE '%$username%'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_accounts a LEFT JOIN nteam_users u ON a.user_id = u.id WHERE $where");
    $rows = $DB->getAll("SELECT a.*, u.username, u.email, u.qq as user_qq
        FROM nteam_academic_accounts a
        LEFT JOIN nteam_users u ON a.user_id = u.id
        WHERE $where
        ORDER BY a.bind_time DESC
        LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 宿舍绑定列表（复刻 dormitory_bindings.php 查询：d.status=1，支持用户名/邮箱、房间搜索） */
function ele_admin_core_dormitory_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = 'd.status=1';
    $user = ele_str('user');
    if ($user !== '') {
        $where .= " AND (u.username LIKE '%$user%' OR u.email LIKE '%$user%')";
    }
    $room = ele_str('room');
    if ($room !== '') {
        $where .= " AND (d.room_num LIKE '%$room%' OR d.room LIKE '%$room%' OR d.building LIKE '%$room%')";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_dormitory_bindings d LEFT JOIN nteam_users u ON d.user_id = u.id WHERE $where");
    $rows = $DB->getAll("SELECT d.*, u.username, u.email, u.qq as user_qq
        FROM nteam_dormitory_bindings d
        LEFT JOIN nteam_users u ON d.user_id = u.id
        WHERE $where
        ORDER BY d.bind_time DESC
        LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 操作日志列表（nteam_log，支持 adminUser/type 及旧页 filter 组合搜索） */
function ele_admin_core_operation_log_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $adminUser = ele_str('adminUser');
    if ($adminUser !== '') {
        $where .= " AND `adminUser` LIKE '%$adminUser%'";
    }
    $type = ele_str('type');
    if ($type !== '') {
        $where .= " AND `type` LIKE '%$type%'";
    }
    $filter = ele_str('filter');
    if ($filter !== '') {
        $where .= " AND (adminUser LIKE '%$filter%' OR type LIKE '%$filter%' OR ip LIKE '%$filter%')";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_log WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_log WHERE $where ORDER BY id DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 邮件日志列表（nteam_mail_log，支持接收邮箱/主题/状态搜索） */
function ele_admin_core_mail_log_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $toEmail = ele_str('to_email');
    if ($toEmail !== '') {
        $where .= " AND `to_email` LIKE '%$toEmail%'";
    }
    $subject = ele_str('subject');
    if ($subject !== '') {
        $where .= " AND `subject` LIKE '%$subject%'";
    }
    if (ele_admin_core_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_mail_log WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_mail_log WHERE $where ORDER BY id DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 用户反馈列表（nteam_contact_msgs，关联提交人；支持来源 source、处理状态 handle_status/mstatus、已读状态 status 筛选） */
function ele_admin_core_feedback_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $conditions = [];
    $source = ele_str('source');
    if ($source !== '') {
        $conditions[] = "m.`source`='$source'";
    }
    // 处理状态：优先 handle_status，其次旧页参数名 mstatus
    if (ele_admin_core_has_param('handle_status')) {
        $conditions[] = "m.`handle_status`='" . ele_int('handle_status') . "'";
    } elseif (ele_admin_core_has_param('mstatus')) {
        $conditions[] = "m.`handle_status`='" . ele_int('mstatus') . "'";
    }
    if (ele_admin_core_has_param('status')) {
        $conditions[] = "m.`status`='" . ele_int('status') . "'";
    }
    $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_contact_msgs m$where");
    $rows = $DB->getAll("SELECT m.*, u.username, u.nickname, u.email AS user_email, u.qq AS user_qq
        FROM nteam_contact_msgs m LEFT JOIN nteam_users u ON u.id = m.user_id$where
        ORDER BY m.`id` DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}
