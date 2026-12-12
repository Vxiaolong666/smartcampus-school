<?php
/**
 * 管理员后台配置类读取接口（Ele 适配，复刻旧 Adminq 配置页的查询）
 *
 * 说明：
 * - 本模块只注册「读取」接口（配置键名与旧页面表单 name 一字不差）；写操作全部复用
 *   Adminq/Ajax.php 既有 act，由前端 admin-config.ts 通过 legacyCall 调用，旧页面并行可用。
 * - 每个 handler 先 ele_require_admin() 校验管理员登录态，配置读取以 ele_ok(对象) 返回。
 * - 课程节次保存已在 Ajax.php 的 save_schedule_mode 中实现（内部调用
 *   funsion/ScheduleTime.php 的 scheduleTimeSaveMode），故此处不再新增 save-periods 写接口。
 */

require_once __DIR__ . '/../../funsion/AccountCancellation.php';
require_once __DIR__ . '/../../funsion/OAuthHelper.php';
require_once __DIR__ . '/../../funsion/ScheduleTime.php';
require_once __DIR__ . '/../../funsion/AcademicSystem.php';
require_once __DIR__ . '/../../Common/home_config.php';

/** conf() 封装：列不存在时 conf() 会触发未定义索引告警，统一以空串回落 */
function ele_admin_config_conf($key)
{
    $v = @conf($key);
    return $v === null ? '' : $v;
}

/** 教务课程模式下拉（只读 AcademicSystem 文件缓存，不触发外部请求，口径同 schedule_time.php） */
function ele_admin_config_schedule_mode_options()
{
    $options = [];
    $modeList = AcademicSystem::getMeta('modes');
    if (is_array($modeList)) {
        foreach ($modeList as $mo) {
            $mid = isset($mo['kbjcmsid']) ? trim((string)$mo['kbjcmsid']) : '';
            if ($mid === '') {
                continue;
            }
            $options[] = [
                'kbjcmsid' => $mid,
                'kbjcmsmc' => isset($mo['kbjcmsmc']) ? trim((string)$mo['kbjcmsmc']) : '',
            ];
        }
    }
    return $options;
}

/** 基本设置（Adminq/set.php 网站信息 + 每日维护时段；表单 name 为准，Index_Fang 表单名为 index_fang） */
function ele_admin_config_settings_basic()
{
    global $DB;
    ele_require_admin();

    // 每日维护时段字段是否已升级（口径同 set.php：SHOW COLUMNS FROM nteam_config）
    $maintColumnsReady = false;
    try {
        $colChk = @$DB->query("SHOW COLUMNS FROM nteam_config LIKE 'Maintenance_Start'");
        if ($colChk && $colChk->fetch()) {
            $maintColumnsReady = true;
        }
    } catch (Exception $e) {
        $maintColumnsReady = false;
    }

    $maintStart = $maintColumnsReady ? trim((string)ele_admin_config_conf('Maintenance_Start')) : '';
    $maintEnd   = $maintColumnsReady ? trim((string)ele_admin_config_conf('Maintenance_End')) : '';
    $maintUsingDefault = (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $maintStart) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $maintEnd));
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $maintStart)) {
        $maintStart = '23:00';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $maintEnd)) {
        $maintEnd = '06:00';
    }

    // set.php 中该开关的表单 name 为小写 index_fang（conf 读取为 Index_Fang），键名以表单为准
    $indexFang = @conf('Index_Fang');
    if ($indexFang === null) {
        $indexFang = @conf('index_fang');
    }

    ele_ok([
        'Name'              => ele_admin_config_conf('Name'),
        'SiteName'          => ele_admin_config_conf('SiteName'),
        'Url'               => ele_admin_config_conf('Url'),
        'Descriptison'      => ele_admin_config_conf('Descriptison'),
        'index_fang'        => $indexFang === null ? '' : $indexFang,
        'Jump'              => ele_admin_config_conf('Jump'),
        'Keywords'          => ele_admin_config_conf('Keywords'),
        'ICP'               => ele_admin_config_conf('ICP'),
        'Maintenance_Start' => $maintStart,
        'Maintenance_End'   => $maintEnd,
        'maintColumnsReady' => $maintColumnsReady ? 1 : 0,
        'maintUsingDefault' => $maintUsingDefault ? 1 : 0,
    ]);
}

/** 邮件设置（Adminq/smtp.php）；Mail_Site_Url 为空时回落到 Url（同旧页口径） */
function ele_admin_config_settings_smtp()
{
    ele_require_admin();

    $mailSiteUrl = ele_admin_config_conf('Mail_Site_Url');
    if ($mailSiteUrl === '') {
        $mailSiteUrl = ele_admin_config_conf('Url');
    }

    ele_ok([
        'Mail_Site_Url'             => $mailSiteUrl,
        'Mail_Smtp'                 => ele_admin_config_conf('Mail_Smtp'),
        'Mail_Port'                 => ele_admin_config_conf('Mail_Port'),
        'Mail_Secure'               => ele_admin_config_conf('Mail_Secure'),
        'Mail_Name'                 => ele_admin_config_conf('Mail_Name'),
        'Mail_Pwd'                  => ele_admin_config_conf('Mail_Pwd'),
        'Mail_Admin_Emails'         => ele_admin_config_conf('Mail_Admin_Emails'),
        'Mail_Same_Email_Interval'  => ele_admin_config_conf('Mail_Same_Email_Interval'),
        'Mail_Platform_Per_Minute'  => ele_admin_config_conf('Mail_Platform_Per_Minute'),
    ]);
}

/** 微信小程序配置（Adminq/wx_config.php：nteam_wx_config 最新一行） */
function ele_admin_config_settings_wx()
{
    global $DB;
    ele_require_admin();

    $config = null;
    try {
        $config = $DB->getRow("SELECT * FROM nteam_wx_config ORDER BY id DESC LIMIT 1");
    } catch (Exception $e) {
        $config = null;
    }

    ele_ok([
        'appid'  => $config['appid'] ?? '',
        'secret' => $config['secret'] ?? '',
        'name'   => $config['name'] ?? '',
    ]);
}

/** AI 配置（Adminq/ai_config.php：conf 键 AI_Token / AI_BaseURL / AI_Model；只读不播种默认值） */
function ele_admin_config_settings_ai()
{
    ele_require_admin();

    ele_ok([
        'AI_Token'   => ele_admin_config_conf('AI_Token'),
        'AI_BaseURL' => ele_admin_config_conf('AI_BaseURL'),
        'AI_Model'   => ele_admin_config_conf('AI_Model'),
    ]);
}

/** 注销配置（Adminq/cancel_config.php 的 $cfg，表单 name 与 cancelGetConfig() 返回键一致） */
function ele_admin_config_settings_cancel()
{
    ele_require_admin();

    $cfg = cancelGetConfig();

    ele_ok([
        'enable'         => $cfg['enable'],
        'verify_mode'    => $cfg['verify_mode'],
        'cooling_enable' => $cfg['cooling_enable'],
        'cooling_days'   => $cfg['cooling_days'],
        'mail_submit'    => $cfg['mail_submit'],
        'mail_deleted'   => $cfg['mail_deleted'],
        'mail_revoked'   => $cfg['mail_revoked'],
    ]);
}

/** 注销记录分页（nteam_account_deletions；状态筛选参数 status，兼容旧页 rstatus） */
function ele_admin_config_cancel_record_page()
{
    global $DB;
    ele_require_admin();

    list($page, $limit, $offset) = ele_page_params();

    $status = ele_str('status') !== '' ? ele_str('status') : ele_str('rstatus');
    if (!in_array($status, ['pending', 'cancelled', 'deleted', 'failed'], true)) {
        $status = '';
    }

    // 数据表不存在（未执行更新脚本）时返回空列表，口径同 cancel_config.php
    $auditTableExists = false;
    try {
        $auditTableExists = (bool)$DB->getColumn("SHOW TABLES LIKE 'nteam_account_deletions'");
    } catch (Exception $e) {
        $auditTableExists = false;
    }
    if (!$auditTableExists) {
        ele_ok(ele_page_result([], 0));
    }

    $where = $status !== '' ? " WHERE status='$status'" : '';
    $count = (int)$DB->getColumn("SELECT COUNT(*) FROM nteam_account_deletions" . $where);
    $list  = $DB->getAll("SELECT * FROM nteam_account_deletions" . $where . " ORDER BY id DESC LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($list, $count));
}

/** 聚合登录（OAuth）渠道配置（Adminq/oauth_config.php：OAuthHelper::getConfig，nteam_oauth_config 单行） */
function ele_admin_config_settings_oauth()
{
    global $DB;
    ele_require_admin();

    $config = OAuthHelper::getConfig($DB);

    $channelsMeta = [];
    foreach (OAuthHelper::CHANNELS as $type => $meta) {
        $channelsMeta[] = [
            'type'  => $type,
            'name'  => $meta['name'],
            'color' => $meta['color'],
            'svg'   => OAuthHelper::getChannelIcon($type),
        ];
    }

    ele_ok([
        'enable'        => $config ? intval($config['enable']) : 0,
        'appid'         => $config['appid'] ?? '',
        'appkey'        => $config['appkey'] ?? '',
        'channels'      => $config['channels_arr'] ?? [],
        'channels_meta' => $channelsMeta,
        'callback_url'  => OAuthHelper::buildCallbackUrl(),
    ]);
}

/** OAuth 绑定记录分页（nteam_user_oauth LEFT JOIN nteam_users，口径同 oauth_config.php） */
function ele_admin_config_oauth_binding_page()
{
    global $DB;
    ele_require_admin();

    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $oauthType = ele_str('oauth_type');
    if ($oauthType !== '') {
        $where .= " AND o.oauth_type='$oauthType'";
    }

    $count = (int)$DB->getColumn("SELECT COUNT(*) FROM nteam_user_oauth o LEFT JOIN nteam_users u ON o.user_id = u.id WHERE $where");
    $list  = $DB->getAll("SELECT o.*, u.username, u.email FROM nteam_user_oauth o LEFT JOIN nteam_users u ON o.user_id = u.id WHERE $where ORDER BY o.id DESC LIMIT $offset, $limit") ?: [];

    foreach ($list as &$row) {
        $meta = OAuthHelper::CHANNELS[$row['oauth_type']] ?? null;
        $row['channel_name'] = $meta ? $meta['name'] : ($row['oauth_type'] ?? '');
        $row['user_exists']  = !empty($row['username']) ? 1 : 0;
    }
    unset($row);

    ele_ok(ele_page_result($list, $count));
}

/** 教务推送配置（Adminq/academic_push_config.php：nteam_academic_push_config id=1 + 模板/学期/模式元数据） */
function ele_admin_config_academic_push_config()
{
    global $DB;
    ele_require_admin();

    $config = $DB->getRow("SELECT * FROM nteam_academic_push_config WHERE id = 1");
    if (!$config) {
        $config = [
            'schedule_reminder_enabled' => 1,
            'grade_notify_enabled'      => 1,
            'wechat_push_enabled'       => 1,
            'email_push_enabled'        => 1,
            'schedule_reminder_time'    => '20:00:00',
            'quiet_hours_start'         => '22:00:00',
            'quiet_hours_end'           => '08:00:00',
            'grade_semester'            => '',
            'schedule_template_id'      => null,
            'grade_template_id'         => null,
            'default_schedule_mode'     => '',
        ];
    }

    $scheduleTemplates = $DB->getAll("SELECT id, template_id, name FROM nteam_wx_templates WHERE scene_type = 'schedule_reminder' AND status = 1 ORDER BY id DESC") ?: [];
    $gradeTemplates    = $DB->getAll("SELECT id, template_id, name FROM nteam_wx_templates WHERE scene_type = 'grade_notify' AND status = 1 ORDER BY id DESC") ?: [];

    $checkColumn = $DB->getRow("SHOW COLUMNS FROM nteam_academic_push_config LIKE 'schedule_template_id'");
    $hasTemplateColumns = $checkColumn ? 1 : 0;

    // 学期/模式只读文件缓存（AcademicSystem::getMeta），不触发教务外部请求；缺失时前端可异步调 academic_meta_refresh 回填
    $semesterList  = AcademicSystem::getMeta('semesters');
    $scheduleModes = AcademicSystem::getMeta('modes');

    $stats = [
        'total_users'    => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_settings WHERE is_enabled = 1") ?: 0,
        'schedule_users' => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_settings WHERE is_enabled = 1 AND schedule_reminder_enabled = 1") ?: 0,
        'grade_users'    => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_settings WHERE is_enabled = 1 AND grade_notify_enabled = 1") ?: 0,
        'today_logs'     => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_logs WHERE DATE(created_at) = CURDATE()") ?: 0,
        'success_logs'   => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_logs WHERE status = 1") ?: 0,
        'failed_logs'    => $DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_logs WHERE status = 2") ?: 0,
    ];

    ele_ok([
        'config'             => $config,
        'semesters'          => is_array($semesterList) ? $semesterList : [],
        'modes'              => is_array($scheduleModes) ? $scheduleModes : [],
        'scheduleTemplates'  => $scheduleTemplates,
        'gradeTemplates'     => $gradeTemplates,
        'hasTemplateColumns' => $hasTemplateColumns,
        'stats'              => $stats,
    ]);
}

/**
 * 教务推送日志分页（nteam_academic_push_logs，口径同 academic_push_config.php 内联查询）
 *
 * 注意：Ajax.php 的 get_push_logs 查询的是电费日志表 nteam_push_logs（与 clear_push_logs
 * 清空的 nteam_academic_push_logs 不是同一张表），故教务推送日志列表单独注册本接口。
 */
function ele_admin_config_academic_push_logs()
{
    global $DB;
    ele_require_admin();

    list($page, $limit, $offset) = ele_page_params();

    $where = '1=1';
    $filter = ele_str('filter');
    $notifyType = ele_str('notify_type');
    if ($notifyType !== '') {
        $where .= " AND pl.notify_type = '$notifyType'";
    } elseif ($filter === 'schedule') {
        $where .= " AND pl.notify_type = 'schedule_reminder'";
    } elseif ($filter === 'grade') {
        $where .= " AND pl.notify_type = 'grade_notify'";
    }

    $count = (int)($DB->getColumn("SELECT COUNT(*) FROM nteam_academic_push_logs pl WHERE $where") ?: 0);
    $list  = $DB->getAll("SELECT pl.*, u.username, aa.student_id
        FROM nteam_academic_push_logs pl
        LEFT JOIN nteam_users u ON pl.user_id = u.id
        LEFT JOIN nteam_academic_accounts aa ON pl.user_id = aa.user_id
        WHERE $where
        ORDER BY pl.id DESC
        LIMIT $offset, $limit") ?: [];

    ele_ok(ele_page_result($list, $count));
}

/** 电费配置（Adminq/power_config.php：nteam_power_config id=1 + 微信模板下拉） */
function ele_admin_config_power_config()
{
    global $DB;
    ele_require_admin();

    $config = $DB->getRow("SELECT * FROM nteam_power_config WHERE id = 1");
    if (!$config) {
        $config = [
            'price_per_kwh'               => 0.61,
            'low_balance_threshold'       => 30,
            'critical_balance_threshold'  => 10,
            'daily_summary_enabled'       => 1,
            'low_balance_enabled'         => 1,
            'critical_balance_enabled'    => 1,
            'arrears_enabled'             => 1,
            'email_push_enabled'          => 1,
            'wechat_push_enabled'         => 1,
            'daily_summary_frequency'     => 'daily',
            'low_balance_frequency'       => 'daily',
            'critical_balance_frequency'  => 'always',
            'arrears_frequency'           => 'always',
            'threshold_amount'            => 5,
            'usage_saving_threshold'      => 0.5,
            'usage_normal_threshold'      => 1.0,
            'quiet_hours_start'           => '22:00:00',
            'quiet_hours_end'             => '08:00:00',
            'power_fee_template_id'       => null,
            'power_report_template_id'    => null,
        ];
    } else {
        // 健康度阈值在旧页表单以 ?? 0.5 / ?? 1.0 回落（power_config.php），行内无值时补默认供前端回显
        if (!isset($config['usage_saving_threshold']) || $config['usage_saving_threshold'] === null) {
            $config['usage_saving_threshold'] = 0.5;
        }
        if (!isset($config['usage_normal_threshold']) || $config['usage_normal_threshold'] === null) {
            $config['usage_normal_threshold'] = 1.0;
        }
    }

    $powerFeeTemplates    = $DB->getAll("SELECT id, template_id, name FROM nteam_wx_templates WHERE scene_type = 'power_fee' AND status = 1 ORDER BY id DESC") ?: [];
    $powerReportTemplates = $DB->getAll("SELECT id, template_id, name FROM nteam_wx_templates WHERE scene_type = 'power_report' AND status = 1 ORDER BY id DESC") ?: [];

    $checkColumn = $DB->getRow("SHOW COLUMNS FROM nteam_power_config LIKE 'power_fee_template_id'");
    $hasTemplateColumns = $checkColumn ? 1 : 0;

    // 推送日志统计（口径同 Adminq/power_config.php 推送日志 Tab）
    $successCount  = (int)($DB->getColumn("SELECT COUNT(*) FROM nteam_push_logs WHERE status = 1") ?: 0);
    $failedCount   = (int)($DB->getColumn("SELECT COUNT(*) FROM nteam_push_logs WHERE status = 2") ?: 0);
    $dailyCount    = (int)($DB->getColumn("SELECT COUNT(*) FROM nteam_push_logs WHERE notify_type = 'daily_summary'") ?: 0);
    $balanceCount  = (int)($DB->getColumn("SELECT COUNT(*) FROM nteam_push_logs WHERE notify_type IN ('balance_low', 'balance_critical', 'arrears')") ?: 0);
    $totalCount    = $successCount + $failedCount;
    $logStats = [
        'success'     => $successCount,
        'failed'      => $failedCount,
        'daily'       => $dailyCount,
        'balance'     => $balanceCount,
        'total'       => $totalCount,
        'successRate' => $totalCount > 0 ? round($successCount / $totalCount * 100, 1) : 0,
    ];

    ele_ok([
        'config'               => $config,
        'powerFeeTemplates'    => $powerFeeTemplates,
        'powerReportTemplates' => $powerReportTemplates,
        'hasTemplateColumns'   => $hasTemplateColumns,
        'logStats'             => $logStats,
    ]);
}

/** 官网配置（Adminq/home_config.php：homeConfig() + 下载列表 + FAQ 列表，结构 {config, downloads, faqs}） */
function ele_admin_config_home_config()
{
    ele_require_admin();

    // 官网配置相关表是否已导入（口径同 home_config.php 页首检测）
    $tablesReady = false;
    try {
        global $DB;
        $chk = @$DB->query("SELECT 1 FROM nteam_home_config LIMIT 1");
        if ($chk) {
            $tablesReady = true;
        }
    } catch (Exception $e) {
        $tablesReady = false;
    }

    $config    = $tablesReady ? homeConfig() : [];
    $downloads = $tablesReady ? (homeDownloadList(false) ?: []) : [];
    $faqs      = $tablesReady ? (homeFaqList(false) ?: []) : [];

    ele_ok([
        'config'      => (object)$config,
        'downloads'   => $downloads,
        'faqs'        => $faqs,
        'tablesReady' => $tablesReady ? 1 : 0,
    ]);
}

/** 定时任务说明（Adminq/cron_config.php 展示内容）；脚本实际位于 php/ 根目录而非 Adminq/，cli 路径按真实位置给出 */
function ele_admin_config_cron_info()
{
    ele_require_admin();

    $phpDir = dirname(__DIR__);

    $tasks = [
        [
            'key'       => 'power_check',
            'title'     => '电费检查推送',
            'group'     => '电费推送定时任务',
            'frequency' => '每30分钟执行一次（同时记录用电数据）',
            'cli'       => "php {$phpDir}/cron_power_push.php check",
            'url'       => '/php/cron_power_push.php?act=check',
        ],
        [
            'key'       => 'power_daily',
            'title'     => '每日用电汇总推送',
            'group'     => '电费推送定时任务',
            'frequency' => '每天早上8点执行',
            'cli'       => "php {$phpDir}/cron_power_push.php daily",
            'url'       => '/php/cron_power_push.php?act=daily',
        ],
        [
            'key'       => 'power_all',
            'title'     => '全部执行（电费）',
            'group'     => '电费推送定时任务',
            'frequency' => '依次执行所有电费任务',
            'cli'       => "php {$phpDir}/cron_power_push.php all",
            'url'       => '/php/cron_power_push.php?act=all',
        ],
        [
            'key'       => 'academic_schedule',
            'title'     => '明日课程提醒',
            'group'     => '教务推送定时任务',
            'frequency' => '每天晚上20:00执行',
            'cli'       => "php {$phpDir}/cron_academic_push.php schedule",
            'url'       => '/php/cron_academic_push.php?mode=schedule',
        ],
        [
            'key'       => 'academic_grade',
            'title'     => '成绩发布通知',
            'group'     => '教务推送定时任务',
            'frequency' => '每30分钟执行一次',
            'cli'       => "php {$phpDir}/cron_academic_push.php grade",
            'url'       => '/php/cron_academic_push.php?mode=grade',
        ],
        [
            'key'       => 'academic_all',
            'title'     => '全部执行（教务）',
            'group'     => '教务推送定时任务',
            'frequency' => '依次执行所有教务任务',
            'cli'       => "php {$phpDir}/cron_academic_push.php all",
            'url'       => '/php/cron_academic_push.php?mode=all',
        ],
        [
            'key'       => 'subscription_alert',
            'title'     => '订阅额度提醒',
            'group'     => '订阅提醒定时任务',
            'frequency' => '每天执行一次，提醒订阅次数不足2次的用户',
            'cli'       => "php {$phpDir}/cron_subscription_alert.php",
            'url'       => '/php/cron_subscription_alert.php',
        ],
        [
            'key'       => 'account_cancel',
            'title'     => '注销到期处理',
            'group'     => '账号注销定时任务',
            'frequency' => '建议每小时执行一次，处理冷静期结束的账号',
            'cli'       => "php {$phpDir}/cron_account_cancel.php",
            'url'       => '/php/cron_account_cancel.php',
        ],
    ];

    $notes = [
        'URL测试方式仅用于调试，生产环境请使用宝塔定时任务的CLI方式执行',
        '电费检查建议每30分钟执行一次，及时发现余额不足',
        '每日用电汇总建议在每天早上8点执行',
        '课程提醒建议在每天晚上固定时间执行，如20:00',
        '成绩通知建议每30分钟执行一次，及时发现新成绩',
        '订阅额度提醒建议每天执行一次，如每天早上9点',
        '账号注销到期处理建议每小时执行一次，及时清理冷静期结束的账号（后台「注销管理」启用冷静期后生效）',
        '首次使用前请确保已在微信公众平台申请相关订阅消息模板',
    ];

    $baotaSteps = [
        '登录宝塔面板',
        '点击左侧菜单"计划任务"',
        '点击"添加任务"',
        '选择任务类型为"Shell脚本"',
        '设置执行周期（根据任务需求选择）',
        '将上述命令粘贴到脚本内容中',
        '点击"添加"保存任务',
    ];

    ele_ok([
        'tasks'      => $tasks,
        'notes'      => $notes,
        'baotaSteps' => $baotaSteps,
    ]);
}

/** 课程模式列表（Adminq/schedule_time.php：scheduleTimeListModes + 节次统计；模式下拉只读文件缓存） */
function ele_admin_config_schedule_modes()
{
    global $DB;
    ele_require_admin();

    $tableReady = scheduleTimeTableReady($DB);
    $rows = $tableReady ? scheduleTimeListModes($DB) : [];

    $list = [];
    foreach ($rows as $m) {
        $periods = scheduleTimeNormalizePeriods(isset($m['periods']) ? $m['periods'] : '');
        $count = count($periods);
        $list[] = [
            'id'           => intval($m['id']),
            'mode_id'      => isset($m['mode_id']) ? (string)$m['mode_id'] : '',
            'mode_name'    => isset($m['mode_name']) ? (string)$m['mode_name'] : '',
            'is_default'   => isset($m['is_default']) ? intval($m['is_default']) : 0,
            'sort_order'   => isset($m['sort_order']) ? intval($m['sort_order']) : 0,
            'updated_at'   => isset($m['updated_at']) ? (string)$m['updated_at'] : '',
            'periods'      => $periods,
            'period_count' => $count,
            'period_range' => $count > 0 ? $periods[0]['start'] . ' ~ ' . $periods[$count - 1]['end'] : '',
        ];
    }

    ele_ok([
        'list'           => $list,
        'count'          => count($list),
        'tableReady'     => $tableReady ? 1 : 0,
        'modeOptions'    => ele_admin_config_schedule_mode_options(),
        'defaultPeriods' => scheduleTimeDefaultPeriods(),
    ]);
}

/** 单个课程模式节次配置详情（按 id 取行，periods 归一化输出） */
function ele_admin_config_schedule_detail()
{
    global $DB;
    ele_require_admin();

    $tableReady = scheduleTimeTableReady($DB);
    if (!$tableReady) {
        ele_ok([
            'tableReady'     => 0,
            'mode'           => null,
            'modeOptions'    => ele_admin_config_schedule_mode_options(),
            'defaultPeriods' => scheduleTimeDefaultPeriods(),
        ]);
    }

    $id = ele_int('id');
    $row = $id > 0 ? scheduleTimeGetModeRow($DB, $id) : null;
    if (!$row) {
        ele_fail('课程模式不存在');
    }

    $periods = scheduleTimeNormalizePeriods(isset($row['periods']) ? $row['periods'] : '');

    ele_ok([
        'tableReady' => 1,
        'mode'       => [
            'id'         => intval($row['id']),
            'mode_id'    => isset($row['mode_id']) ? (string)$row['mode_id'] : '',
            'mode_name'  => isset($row['mode_name']) ? (string)$row['mode_name'] : '',
            'is_default' => isset($row['is_default']) ? intval($row['is_default']) : 0,
            'sort_order' => isset($row['sort_order']) ? intval($row['sort_order']) : 0,
            'updated_at' => isset($row['updated_at']) ? (string)$row['updated_at'] : '',
            'periods'    => $periods,
        ],
        'modeOptions'    => ele_admin_config_schedule_mode_options(),
        'defaultPeriods' => scheduleTimeDefaultPeriods(),
    ]);
}

$ELE_ROUTES['settings/basic']          = 'ele_admin_config_settings_basic';
$ELE_ROUTES['settings/smtp']           = 'ele_admin_config_settings_smtp';
$ELE_ROUTES['settings/wx']             = 'ele_admin_config_settings_wx';
$ELE_ROUTES['settings/ai']             = 'ele_admin_config_settings_ai';
$ELE_ROUTES['settings/cancel']         = 'ele_admin_config_settings_cancel';
$ELE_ROUTES['cancel-record/page']      = 'ele_admin_config_cancel_record_page';
$ELE_ROUTES['settings/oauth']          = 'ele_admin_config_settings_oauth';
$ELE_ROUTES['oauth-binding/page']      = 'ele_admin_config_oauth_binding_page';
$ELE_ROUTES['academic-push/config']    = 'ele_admin_config_academic_push_config';
$ELE_ROUTES['academic-push/logs']      = 'ele_admin_config_academic_push_logs';
$ELE_ROUTES['power/config']            = 'ele_admin_config_power_config';
$ELE_ROUTES['home/config']             = 'ele_admin_config_home_config';
$ELE_ROUTES['cron/info']               = 'ele_admin_config_cron_info';
$ELE_ROUTES['schedule-time/modes']     = 'ele_admin_config_schedule_modes';
$ELE_ROUTES['schedule-time/detail']    = 'ele_admin_config_schedule_detail';
