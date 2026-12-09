<?php
/**
 * 管理员后台运营类只读接口（Ele 前端适配）
 *
 * 覆盖旧页：banner_config.php（横幅）、splash_config.php（开屏广告）、
 * version_manage.php（App 版本）、subscription_manage.php（订阅消息/模板）、
 * feature_settings.php（功能开关 / AI 禁用行为 / 全局公告）。
 *
 * 仅注册只读列表/配置接口；写操作（增删改、上传、启停）复用
 * Adminq/Ajax.php 既有 act，前端经 legacyCall('admin', ...) 调用，旧页面保持并行可用。
 * 全部接口先校验管理员登录态（ele_require_admin）。
 */

$ELE_ROUTES['banner/page'] = 'ele_admin_ops_banner_page';
$ELE_ROUTES['splash/page'] = 'ele_admin_ops_splash_page';
$ELE_ROUTES['version/page'] = 'ele_admin_ops_version_page';
$ELE_ROUTES['subscription/templates'] = 'ele_admin_ops_subscription_templates';
$ELE_ROUTES['subscription/page'] = 'ele_admin_ops_subscription_page';
$ELE_ROUTES['subscription/log/page'] = 'ele_admin_ops_subscription_log_page';
$ELE_ROUTES['feature/page'] = 'ele_admin_ops_feature_page';
$ELE_ROUTES['feature/ai-actions'] = 'ele_admin_ops_feature_ai_actions';
$ELE_ROUTES['feature/global-announcement'] = 'ele_admin_ops_feature_global_announcement';
$ELE_ROUTES['splash/global'] = 'ele_admin_ops_splash_global';
$ELE_ROUTES['version/global'] = 'ele_admin_ops_version_global';

/** 开屏广告全局开关（nteam_config.splash_enabled；保存复用 Ajax act=set） */
function ele_admin_ops_splash_global()
{
    ele_require_admin();
    global $DB;
    $enabled = 0;
    try {
        $cfg = $DB->getRow("SELECT splash_enabled FROM nteam_config WHERE id=1");
        if ($cfg && isset($cfg['splash_enabled'])) {
            $enabled = intval($cfg['splash_enabled']) === 1 ? 1 : 0;
        }
    } catch (Exception $e) {
    }
    ele_ok(['splash_enabled' => $enabled]);
}

/** App 强更全局开关（nteam_config.app_update_enabled；保存复用 Ajax act=set） */
function ele_admin_ops_version_global()
{
    ele_require_admin();
    global $DB;
    $enabled = 0;
    try {
        $cfg = $DB->getRow("SELECT app_update_enabled FROM nteam_config WHERE id=1");
        if ($cfg && isset($cfg['app_update_enabled'])) {
            $enabled = intval($cfg['app_update_enabled']) === 1 ? 1 : 0;
        }
    } catch (Exception $e) {
    }
    ele_ok(['app_update_enabled' => $enabled]);
}

/** 是否携带了非空的同名参数（区分未传与传了 0 / ''，与 admin_core.php 同名做法一致） */
function ele_admin_ops_has_param($key)
{
    $v = ele_p($key, null);
    return $v !== null && $v !== '';
}

/** 标题类搜索值：优先 title，其次 keyword（前端搜索框参数名兼容） */
function ele_admin_ops_title_param()
{
    $v = ele_str('title');
    if ($v === '') {
        $v = ele_str('keyword');
    }
    return $v;
}

/** 横幅列表（nteam_banners，复刻 banner_config.php:41 查询：ORDER BY sort ASC, id ASC；支持 title 搜索） */
function ele_admin_ops_banner_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $title = ele_admin_ops_title_param();
    if ($title !== '') {
        $where .= " AND `title` LIKE '%$title%'";
    }
    if (ele_admin_ops_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_banners WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_banners WHERE $where ORDER BY `sort` ASC, `id` ASC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/** 开屏广告列表（nteam_splash_ads，复刻 splash_config.php:35 查询：ORDER BY sort ASC, id ASC；支持 title 搜索） */
function ele_admin_ops_splash_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $title = ele_admin_ops_title_param();
    if ($title !== '') {
        $where .= " AND `title` LIKE '%$title%'";
    }
    if (ele_admin_ops_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_splash_ads WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_splash_ads WHERE $where ORDER BY `sort` ASC, `id` ASC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/**
 * App 版本列表（nteam_app_versions，复刻 version_manage.php:37 查询：ORDER BY version_code DESC, id DESC）
 * 额外派生 is_latest：status=1 的最大 version_code（口径同 version_manage.php:41-43 的「最新」徽标），供前端标注。
 */
function ele_admin_ops_version_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $version = ele_str('version');
    if ($version !== '') {
        $where .= " AND `version` LIKE '%$version%'";
    }
    $platform = ele_str('platform');
    if ($platform !== '') {
        $where .= " AND `platform`='$platform'";
    }
    if (ele_admin_ops_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $latestCode = 0;
    try {
        $latestCode = intval($DB->getColumn("SELECT MAX(version_code) FROM nteam_app_versions WHERE status=1"));
    } catch (Exception $e) {
        $latestCode = 0;
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_app_versions WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_app_versions WHERE $where ORDER BY version_code DESC, id DESC LIMIT $offset, $limit") ?: [];
    foreach ($rows as &$row) {
        $row['is_latest'] = (intval($row['status'] ?? 0) === 1 && $latestCode > 0 && intval($row['version_code'] ?? 0) === $latestCode) ? 1 : 0;
    }
    unset($row);

    ele_ok(ele_page_result($rows, $count));
}

/** 消息模板列表（nteam_wx_templates，复刻 subscription_manage.php:27 查询：ORDER BY id DESC；字段原样返回） */
function ele_admin_ops_subscription_templates()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $name = ele_str('name');
    if ($name !== '') {
        $where .= " AND `name` LIKE '%$name%'";
    }
    $templateId = ele_str('template_id');
    if ($templateId !== '') {
        $where .= " AND `template_id` LIKE '%$templateId%'";
    }
    $sceneType = ele_str('scene_type');
    if ($sceneType !== '') {
        $where .= " AND `scene_type`='$sceneType'";
    }
    if (ele_admin_ops_has_param('status')) {
        $where .= " AND `status`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_wx_templates WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_wx_templates WHERE $where ORDER BY id DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/**
 * 用户订阅列表（nteam_subscriptions，复刻 subscription_manage.php:43-49 的 JOIN 查询与筛选：
 * keyword 匹配用户名/昵称/OpenID，template 按 template_id 精确匹配；ORDER BY s.id DESC）。
 * 旧页用 LIMIT 200 一次取回，Vue 端改为 ele_page_params() 分页。
 */
function ele_admin_ops_subscription_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $keyword = ele_str('keyword');
    if ($keyword !== '') {
        $where .= " AND (u.username LIKE '%$keyword%' OR u.nickname LIKE '%$keyword%' OR s.openid LIKE '%$keyword%')";
    }
    $template = ele_str('template');
    if ($template !== '') {
        $where .= " AND s.template_id='$template'";
    }

    $join = "FROM nteam_subscriptions s LEFT JOIN nteam_users u ON s.user_id = u.id LEFT JOIN nteam_wx_templates t ON s.template_id = t.template_id WHERE $where";
    $count = $DB->getColumn("SELECT COUNT(*) $join");
    $rows = $DB->getAll("SELECT s.*, u.username, u.nickname, t.name as template_name $join ORDER BY s.id DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($rows, $count));
}

/**
 * 订阅操作日志分页（nteam_subscription_logs，复刻 Ajax.php get_subscription_logs 的查询与字段拼装：
 * LEFT JOIN 用户/模板，action_name 中文映射，username/template_name 兜底文案）。
 * 不直接复用旧 act 的原因：旧 act 返回 {code,data:[...],total}（Ajax.php:1368），
 * data 为纯数组、无 list/count 结构，unwrap 后拿不到 total，无法对齐 CampusCrud 的 {list,count} 约定，
 * 故在此按 ele_page_result 重新注册（字段与旧 act 逐一对应）。
 */
function ele_admin_ops_subscription_log_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $actionNames = [
        'subscribe' => '用户订阅',
        'send' => '发送消息',
        'admin_add' => '管理员增加',
    ];

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_subscription_logs");
    $logs = $DB->getAll("SELECT l.id, l.user_id, l.template_id, l.action, l.count_change, l.created_at,
            u.username, u.nickname, t.name as template_name
            FROM nteam_subscription_logs l
            LEFT JOIN nteam_users u ON l.user_id = u.id
            LEFT JOIN nteam_wx_templates t ON l.template_id = t.template_id
            ORDER BY l.id DESC
            LIMIT $offset, $limit") ?: [];

    $result = [];
    foreach ($logs as $log) {
        $result[] = [
            'id' => $log['id'],
            'user_id' => $log['user_id'],
            'username' => ($log['username'] ?? '') ?: '未知',
            'nickname' => $log['nickname'] ?? '',
            'template_id' => $log['template_id'],
            'template_name' => ($log['template_name'] ?? '') ?: $log['template_id'],
            'action' => $log['action'],
            'action_name' => isset($actionNames[$log['action']]) ? $actionNames[$log['action']] : $log['action'],
            'count_change' => $log['count_change'],
            'created_at' => $log['created_at'],
        ];
    }

    ele_ok(ele_page_result($result, $count));
}

/**
 * 功能开关列表（nteam_feature_settings，复刻 feature_settings.php:24 查询：
 * 排除全局公告保留标识 global_announcement，ORDER BY id ASC）。
 * follow_global 归一化与旧页一致（feature_settings.php:207 / funsion/feature_settings.php:88）：
 * 字段缺失/为 NULL 时按「跟随」(1) 处理。
 */
function ele_admin_ops_feature_page()
{
    ele_require_admin();
    global $DB;
    list($page, $limit, $offset) = ele_page_params();

    $where = "`feature_key` <> 'global_announcement'";
    $keyword = ele_str('keyword');
    if ($keyword !== '') {
        $where .= " AND (`feature_name` LIKE '%$keyword%' OR `feature_key` LIKE '%$keyword%')";
    }
    $featureName = ele_str('feature_name');
    if ($featureName !== '') {
        $where .= " AND `feature_name` LIKE '%$featureName%'";
    }
    $featureKey = ele_str('feature_key');
    if ($featureKey !== '') {
        $where .= " AND `feature_key` LIKE '%$featureKey%'";
    }
    if (ele_admin_ops_has_param('is_enabled')) {
        $where .= " AND `is_enabled`='" . ele_int('is_enabled') . "'";
    } elseif (ele_admin_ops_has_param('status')) {
        $where .= " AND `is_enabled`='" . ele_int('status') . "'";
    }

    $count = $DB->getColumn("SELECT COUNT(*) FROM nteam_feature_settings WHERE $where");
    $rows = $DB->getAll("SELECT * FROM nteam_feature_settings WHERE $where ORDER BY id ASC LIMIT $offset, $limit") ?: [];
    foreach ($rows as &$row) {
        $row['is_enabled'] = intval($row['is_enabled'] ?? 0);
        $row['follow_global'] = !isset($row['follow_global']) ? 1 : (intval($row['follow_global']) === 1 ? 1 : 0);
    }
    unset($row);

    ele_ok(ele_page_result($rows, $count));
}

/**
 * 「AI 禁用行为」读取（微信小程序端 wx_ai_chat 未启用时的处理方式，单值 mask/redirect）：
 * 存储在 wx_ai_chat 行的 disabled_action 列，与 Ajax.php save_ai_disabled_action 写入口径一致
 * （读取逻辑复刻 feature_settings.php:18-19：仅 mask 视为遮罩，其余按 redirect）。
 */
function ele_admin_ops_feature_ai_actions()
{
    ele_require_admin();
    global $DB;

    $row = $DB->getRow("SELECT * FROM nteam_feature_settings WHERE feature_key='wx_ai_chat' LIMIT 1");
    $action = ($row && isset($row['disabled_action']) && $row['disabled_action'] === 'mask') ? 'mask' : 'redirect';

    ele_ok(['disabled_action' => $action]);
}

/**
 * 全局公告读取（总公告，保留标识 global_announcement 一行）：
 * is_enabled 为总开关，announcement/announcement_type 为统一公告内容，
 * 与 Ajax.php save_global_announcement 写入键、feature_settings.php:22-23 读取口径一致。
 */
function ele_admin_ops_feature_global_announcement()
{
    ele_require_admin();
    global $DB;

    $row = $DB->getRow("SELECT * FROM nteam_feature_settings WHERE feature_key='global_announcement' LIMIT 1");
    if (!$row) {
        ele_ok([
            'is_enabled' => 0,
            'announcement' => '',
            'announcement_type' => 'info',
        ]);
    }

    ele_ok([
        'is_enabled' => intval($row['is_enabled'] ?? 0) === 1 ? 1 : 0,
        'announcement' => $row['announcement'] ?? '',
        'announcement_type' => !empty($row['announcement_type']) ? $row['announcement_type'] : 'info',
    ]);
}
