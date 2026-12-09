<?php
/**
 * Ele Admin Plus 菜单定义（扁平列表，含 menuId/parentId，由前端 toTree 组树）
 * component 与路径的对应关系见 ele-admin-plus-ts-ultra/src/views/campus/**，
 * 路由路径统一以 /admin（管理员后台）和 /user（用户中心）区分两端。
 * icon 使用平台注册的全局图标名（IconPro 前缀，见 IconSelect/util.ts 的 iconsInstaller）。
 */

function ele_admin_menus()
{
    // [menuId, parentId, 标题, 路径, 组件, 图标, 权限标识]
    $rows = [
        [1, 0, '仪表盘', '/admin/dashboard', '/campus/admin/dashboard', 'IconProHomeOutlined', 'dashboard'],

        [2, 0, '用户管理', '/admin/user-mgr', '', 'IconProUserOutlined', 'user-mgr'],
        [21, 2, '用户列表', '/admin/users', '/campus/admin/users', 'IconProTableOutlined', 'user:list'],
        [22, 2, '管理员管理', '/admin/admins', '/campus/admin/admins', 'IconProIdcardOutlined', 'admin:list'],
        [23, 2, '教务账号', '/admin/academic-accounts', '/campus/admin/academic-accounts', 'IconProBookOutlined', 'academic-account:list'],

        [3, 0, '内容管理', '/admin/content', '', 'IconProFolderOutlined', 'content'],
        [31, 3, '公告管理', '/admin/announcements', '/campus/admin/announcements', 'IconProMessageOutlined', 'announcement:list'],
        [32, 3, '协议管理', '/admin/agreements', '/campus/admin/agreements', 'IconProFormOutlined', 'agreement:list'],
        [33, 3, '横幅管理', '/admin/banners', '/campus/admin/banners', 'IconProDesktopOutlined', 'banner:list'],
        [34, 3, '开屏广告', '/admin/splashes', '/campus/admin/splashes', 'IconProMobileOutlined', 'splash:list'],
        [35, 3, '功能开关', '/admin/features', '/campus/admin/features', 'IconProControlOutlined', 'feature:list'],
        [36, 3, '首页配置', '/admin/home-config', '/campus/admin/home-config', 'IconProDashboardOutlined', 'home-config'],

        [4, 0, '教务与生活', '/admin/campus', '', 'IconProClusterOutlined', 'campus'],
        [41, 4, '课程时间', '/admin/schedule-time', '/campus/admin/schedule-time', 'IconProCalendarOutlined', 'schedule-time'],
        [42, 4, '教务推送配置', '/admin/academic-push', '/campus/admin/academic-push', 'IconProSendFilled', 'academic-push'],
        [43, 4, '宿舍绑定', '/admin/dormitory-bindings', '/campus/admin/dormitory-bindings', 'IconProEnvironmentOutlined', 'dormitory:list'],
        [44, 4, '电费配置', '/admin/power-config', '/campus/admin/power-config', 'IconProFundOutlined', 'power-config'],
        [45, 4, '订阅消息', '/admin/subscriptions', '/campus/admin/subscriptions', 'IconProBellOutlined', 'subscription:list'],

        [5, 0, '系统设置', '/admin/system', '', 'IconProSettingOutlined', 'system'],
        [51, 5, '基本设置', '/admin/settings', '/campus/admin/settings', 'IconProDatabaseOutlined', 'settings:basic'],
        [52, 5, '邮件设置', '/admin/smtp', '/campus/admin/smtp', 'IconProMailOutlined', 'settings:smtp'],
        [53, 5, '微信配置', '/admin/wx-config', '/campus/admin/wx-config', 'IconProMessageOutlined', 'settings:wx'],
        [54, 5, 'OAuth配置', '/admin/oauth-config', '/campus/admin/oauth-config', 'IconProLinkOutlined', 'settings:oauth'],
        [55, 5, 'AI配置', '/admin/ai-config', '/campus/admin/ai-config', 'IconProCpuOutlined', 'settings:ai'],
        [56, 5, '注销配置', '/admin/cancel-config', '/campus/admin/cancel-config', 'IconProWarningOutlined', 'settings:cancel'],
        [57, 5, '定时任务', '/admin/cron', '/campus/admin/cron', 'IconProTimerOutlined', 'settings:cron'],
        [58, 5, '版本管理', '/admin/versions', '/campus/admin/versions', 'IconProCloudUploadOutlined', 'version:list'],

        [7, 0, '个人中心', '/admin/profile', '/campus/admin/profile', 'IconProUserOutlined', 'profile'],

        [6, 0, '日志管理', '/admin/logs', '', 'IconProLogOutlined', 'logs'],
        [61, 6, '操作日志', '/admin/operation-logs', '/campus/admin/operation-logs', 'IconProFileOutlined', 'log:operation'],
        [62, 6, '邮件日志', '/admin/mail-logs', '/campus/admin/mail-logs', 'IconProMailOutlined', 'log:mail'],
        [63, 6, '用户反馈', '/admin/feedback', '/campus/admin/feedback', 'IconProMessageAddOutlined', 'feedback:list'],
    ];

    return array_map(function ($r) {
        return [
            'menuId'    => $r[0],
            'parentId'  => $r[1],
            'title'     => $r[2],
            'path'      => $r[3],
            'component' => $r[4],
            'icon'      => $r[5],
            'authority' => $r[6],
            'menuType'  => 0,
            'sortNumber' => $r[0],
        ];
    }, $rows);
}

function ele_user_menus()
{
    // [menuId, parentId, 标题, 路径, 组件, 图标, 权限标识]
    $rows = [
        [101, 0, '我的首页', '/user/home', '/campus/user/home', 'IconProHomeOutlined', 'home'],
        [102, 0, 'AI助手', '/user/chat', '/campus/user/chat', 'IconProDeepThinkOutlined', 'chat'],

        [103, 0, '学业服务', '/user/study', '', 'IconProBookOutlined', 'study'],
        [1031, 103, '成绩查询', '/user/grade', '/campus/user/grade', 'IconProAnalysisOutlined', 'grade'],
        [1032, 103, '课程查询', '/user/schedule', '/campus/user/schedule', 'IconProCalendarOutlined', 'schedule'],
        [1033, 103, '今日课程', '/user/today-schedule', '/campus/user/today-schedule', 'IconProClockCircleOutlined', 'today-schedule'],
        [1034, 103, '学籍信息', '/user/student-info', '/campus/user/student-info', 'IconProIdcardOutlined', 'student-info'],
        [1035, 103, '教务绑定', '/user/academic-bind', '/campus/user/academic-bind', 'IconProLinkOutlined', 'academic-bind'],

        [104, 0, '生活服务', '/user/life', '', 'IconProClusterOutlined', 'life'],
        [1041, 104, '宿舍绑定', '/user/dormitory-bind', '/campus/user/dormitory-bind', 'IconProEnvironmentOutlined', 'dormitory-bind'],
        [1042, 104, '电费查询', '/user/power-fee', '/campus/user/power-fee', 'IconProFundOutlined', 'power-fee'],
        [1043, 104, '电费统计', '/user/power-statistics', '/campus/user/power-statistics', 'IconProPieChartOutlined', 'power-statistics'],

        [105, 0, '消息中心', '/user/message', '', 'IconProBellOutlined', 'message'],
        [1051, 105, '公告信息', '/user/announcements', '/campus/user/announcements', 'IconProMessageOutlined', 'announcements'],
        [1052, 105, '订阅消息', '/user/subscription', '/campus/user/subscription', 'IconProMailOutlined', 'subscription'],
        [1053, 105, '教务推送设置', '/user/academic-push-settings', '/campus/user/academic-push-settings', 'IconProSendFilled', 'academic-push-settings'],
        [1054, 105, '推送设置', '/user/push-settings', '/campus/user/push-settings', 'IconProSettingOutlined', 'push-settings'],

        [106, 0, '账号中心', '/user/account', '', 'IconProUserOutlined', 'account'],
        [1061, 106, '个人资料', '/user/profile', '/user/profile', 'IconProIdcardOutlined', 'profile'],
        [1062, 106, 'OAuth绑定', '/user/oauth-bind', '/campus/user/oauth-bind', 'IconProLinkOutlined', 'oauth-bind'],
        [1063, 106, '联系与反馈', '/user/contact', '/campus/user/contact', 'IconProMessageAddOutlined', 'contact'],
        [1064, 106, '用户协议', '/user/agreement', '/campus/user/agreement', 'IconProFileOutlined', 'agreement'],
        [1065, 106, '注销账号', '/user/cancel-account', '/campus/user/cancel-account', 'IconProWarningOutlined', 'cancel-account'],
    ];

    return array_map(function ($r) {
        return [
            'menuId'    => $r[0],
            'parentId'  => $r[1],
            'title'     => $r[2],
            'path'      => $r[3],
            'component' => $r[4],
            'icon'      => $r[5],
            'authority' => $r[6],
            'menuType'  => 0,
            'sortNumber' => $r[0],
        ];
    }, $rows);
}
