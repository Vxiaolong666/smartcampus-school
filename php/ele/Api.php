<?php
/**
 * Ele Admin Plus 前端适配接口（管理员后台 + 用户中心）
 *
 * 设计说明：
 * - 仅新增只读列表/详情与登录态接口；写操作（增删改）直接复用现有
 *   Adminq/Ajax.php、user/ajax.php、api.php 接口，旧页面保持并行可用。
 * - 鉴权复用现有 PHP Session：管理员看 $_SESSION['adminUser']（Core_brain 给出 $isLogin），
 *   用户看 $_SESSION['userId']。
 * - 请求路径：开发环境由 Vite 代理把 /api/* 重写为 /Api.php?act=*，
 *   前端通用校园接口直连 /php/ele/Api.php?act=*。
 * - 统一返回 Ele 格式：{code, message, data}，成功 code=0。
 */

$notLogin = true;
$mod = 'api';
include(__DIR__ . '/../Common/Core_brain.php');
require_once __DIR__ . '/menus.php';

/** @var \lib\PdoHelper $DB */
/** @var \lib\AdminClass $Admin */
/** @var array|null $adminData */
/** @var bool $isLogin */
/** @var string $ip */
/** @var array $dbconfig */

@header('Content-Type: application/json; charset=UTF-8');

/* ================= 基础工具 ================= */

/** 合并请求参数：表单/查询 + JSON 请求体（Ele 接口多为 JSON） */
function ele_params()
{
    static $params = null;
    if ($params !== null) {
        return $params;
    }
    $params = $_REQUEST;
    $raw = @file_get_contents('php://input');
    if (is_string($raw) && $raw !== '' && strpos($raw, '{') === 0) {
        $json = json_decode($raw, true);
        if (is_array($json)) {
            $params = array_merge($params, $json);
        }
    }
    return $params;
}

function ele_p($key, $default = '')
{
    $params = ele_params();
    return isset($params[$key]) ? $params[$key] : $default;
}

/** 文本参数清洗（与项目现有代码风格一致） */
function ele_str($key, $default = '')
{
    $v = ele_p($key, $default);
    return is_string($v) ? addslashes(trim($v)) : $default;
}

function ele_int($key, $default = 0)
{
    return intval(ele_p($key, $default));
}

function ele_ok($data = null, $message = 'ok')
{
    exit(json_encode(['code' => 0, 'message' => $message, 'data' => $data], JSON_UNESCAPED_UNICODE));
}

function ele_fail($message, $code = -1)
{
    exit(json_encode(['code' => $code, 'message' => $message, 'data' => null], JSON_UNESCAPED_UNICODE));
}

/** 校验管理员登录态并返回管理员数据行 */
function ele_require_admin()
{
    global $isLogin, $adminData;
    if (!$isLogin || empty($adminData)) {
        ele_fail('登录已过期，请重新登录', 401);
    }
    return $adminData;
}

/** 校验用户登录态并返回用户ID */
function ele_require_user()
{
    if (empty($_SESSION['userId'])) {
        ele_fail('请先登录', 401);
    }
    return intval($_SESSION['userId']);
}

/** 分页参数（Ele 约定 page/limit） */
function ele_page_params()
{
    $page = max(1, ele_int('page', 1));
    $limit = ele_int('limit', 20);
    if ($limit <= 0 || $limit > 200) {
        $limit = 20;
    }
    return [$page, $limit, ($page - 1) * $limit];
}

function ele_page_result($list, $count)
{
    return ['list' => $list ?: [], 'count' => intval($count)];
}

/** 管理员操作日志（与 Adminq/Ajax.php 既有约定一致） */
function ele_admin_log($type)
{
    global $DB, $ip;
    if (!empty($_SESSION['adminUser'])) {
        $DB->query("insert into `nteam_log` (`adminUser`,`type`,`data`,`ip`,`city`) values ('" . addslashes($_SESSION['adminUser']) . "','" . addslashes($type) . "', NOW(), '" . $ip . "', '')");
    }
}

/** 图形验证码校验（与旧登录一致：发码写 Session，校验后立即清除） */
function ele_check_captcha($code)
{
    $code = strtoupper(trim((string)$code));
    if ($code === '') {
        return false;
    }
    if (isset($_SESSION['captcha']) && strtoupper($_SESSION['captcha']) === $code) {
        nteam_session_unset('captcha');
        return true;
    }
    return false;
}

function ele_admin_menus_for($rank)
{
    $menus = ele_admin_menus();
    if (intval($rank) === 1) {
        return $menus;
    }
    // 普通管理员仅保留其原有可访问范围（旧 ulist/uset/set 等页面对 rank=2 拒绝访问）
    $allow = [1, 3, 31, 32, 6, 61, 62, 63, 7];
    return array_values(array_filter($menus, function ($m) use ($allow) {
        return in_array(intval($m['menuId']), $allow, true);
    }));
}

function ele_admin_userinfo($admin)
{
    return [
        'userId'   => intval($admin['id']),
        'username' => $admin['adminUser'],
        'nickname' => $admin['adminUser'],
        'avatar'   => '',
        'phone'    => $admin['adminQq'] ?? '',
        'email'    => '',
        'sex'      => '0',
        'roles'    => [['roleCode' => intval($admin['adminRank']) === 1 ? 'admin' : 'admin_normal']],
        'authorities' => ele_admin_menus_for($admin['adminRank']),
    ];
}

function ele_user_userinfo($user)
{
    return [
        'userId'   => intval($user['id']),
        'username' => $user['username'] ?? '',
        'nickname' => $user['nickname'] ?? ($user['username'] ?? ''),
        'avatar'   => $user['avatar'] ?? '',
        'phone'    => $user['qq'] ?? '',
        'email'    => $user['email'] ?? '',
        'sex'      => '0',
        'roles'    => [['roleCode' => 'user']],
        'authorities' => ele_user_menus(),
    ];
}

/* ================= 核心接口（Ele 框架约定） ================= */

function ele_act_captcha()
{
    // 与 server-submit/captcha.php 相同的生成逻辑，仅返回 base64 供 Ele 登录页展示
    $width = 100;
    $height = 40;
    $length = 4;
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $charCount = strlen($chars) - 1;
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $charCount)];
    }
    nteam_session_set('captcha', $code);

    $img = imagecreate($width, $height);
    $bgColor = imagecolorallocate($img, 245, 245, 245);
    $noiseColor = imagecolorallocate($img, 180, 180, 180);
    for ($i = 0; $i < 220; $i++) {
        imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $noiseColor);
    }
    for ($i = 0; $i < 3; $i++) {
        imageline($img, random_int(0, $width), random_int(0, $height), random_int(0, $width), random_int(0, $height), $noiseColor);
    }
    $step = intval($width / $length);
    for ($i = 0; $i < $length; $i++) {
        $x = $step * $i + intval(($step - 10) / 2);
        $y = random_int(2, 14);
        $c = imagecolorallocate($img, random_int(0, 120), random_int(0, 120), random_int(0, 120));
        imagechar($img, 5, $x, $y, $code[$i], $c);
    }
    ob_start();
    imagepng($img);
    imagedestroy($img);
    $base64 = 'data:image/png;base64,' . base64_encode(ob_get_clean());

    ele_ok(['base64' => $base64, 'captchaKey' => 'session', 'text' => '']);
}

function ele_act_admin_login()
{
    global $Admin, $DB, $ip;
    $adminUser = ele_str('username') !== '' ? ele_str('username') : ele_str('adminUser');
    $password = (string)ele_p('password', ele_p('adminPwd', ''));
    $code = ele_p('code', ele_p('captcha', ''));

    if ($adminUser === '' || $password === '') {
        ele_fail('请确保每项都不为空');
    }
    if (!ele_check_captcha($code)) {
        ele_fail('非法请求，图片验证码错误或超时');
    }

    $adminData = $Admin->getAdmin($adminUser);
    if (empty($adminData)) {
        ele_fail('管理员不存在');
    }
    if (md5($password) != $adminData['adminPwd']) {
        ele_fail('密码错误');
    }

    $Admin->loginAdmin($adminUser);
    nteam_session_set([
        'adminUser' => $adminUser,
        'adminId'   => $adminData['id'],
        'adminQq'   => $adminData['adminQq'],
    ]);
    $DB->query("insert into `nteam_log` (`adminUser`,`type`,`data`,`ip`,`city`) values ('$adminUser','登录后台中心', NOW(), '$ip', '')");

    ele_ok(['access_token' => session_id() ? session_id() : 'admin-session'], '登录成功');
}

function ele_act_logout()
{
    nteam_session_unset(['adminUser', 'adminId', 'adminQq', 'userId', 'userName', 'userEmail', 'userQq']);
    ele_ok(null, '退出登录成功');
}

function ele_act_auth_user()
{
    global $DB, $isLogin, $adminData;
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    // 同一浏览器先管理员登录、再切换用户登录时，前端用户 Token 带 user- 前缀，
    // 据此优先按普通用户处理（退出登录仍会同时清除两类 Session）。
    $authHeader = '';
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
    } elseif (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    } elseif (function_exists('getallheaders')) {
        $allHeaders = getallheaders();
        if (is_array($allHeaders)) {
            foreach ($allHeaders as $hk => $hv) {
                if (strtolower($hk) === 'authorization') {
                    $authHeader = $hv;
                    break;
                }
            }
        }
    }
    $preferUser = strpos($authHeader, 'Bearer user-') === 0;

    if ($method === 'PUT' || $method === 'POST') {
        // 修改个人信息：管理员更新 QQ；普通用户更新昵称/头像（与 user/ajax.php update_profile 一致）
        if (!$preferUser && $isLogin && !empty($adminData)) {
            $qq = ele_str('phone') !== '' ? ele_str('phone') : ele_str('adminQq');
            if ($qq !== '') {
                $id = intval($adminData['id']);
                $DB->exec("UPDATE `nteam_admin` SET `adminQq`='$qq' WHERE `id`='$id'");
                $adminData['adminQq'] = stripslashes($qq);
            }
            ele_ok(ele_admin_userinfo($adminData), '修改成功');
        }
        $userId = ele_require_user();
        $nickname = ele_str('nickname');
        $avatar = ele_str('avatar');
        $updates = [];
        if ($nickname !== '') {
            if (mb_strlen(stripslashes($nickname)) > 20) {
                ele_fail('昵称不能超过20个字符');
            }
            $updates[] = "nickname='$nickname'";
        }
        if ($avatar !== '') {
            $updates[] = "avatar='$avatar'";
        }
        if ($updates) {
            $DB->exec("UPDATE nteam_users SET " . implode(', ', $updates) . " WHERE id='$userId'");
        }
        $user = $DB->getRow("SELECT * FROM nteam_users WHERE id='$userId'");
        ele_ok($user ? ele_user_userinfo($user) : null, '修改成功');
    }

    // GET：优先管理员，其次普通用户（同一 Session 内两类登录态互不冲突）
    if (!$preferUser && $isLogin && !empty($adminData)) {
        ele_ok(ele_admin_userinfo($adminData), 'ok');
    }
    if (!$preferUser && !empty($_SESSION['adminUser'])) {
        ele_fail('登录已过期，请重新登录', 401);
    }
    if (!empty($_SESSION['userId'])) {
        $userId = intval($_SESSION['userId']);
        $user = $DB->getRow("SELECT * FROM nteam_users WHERE id='$userId'");
        if ($user && intval($user['is_banned'] ?? 0) !== 1) {
            ele_ok(ele_user_userinfo($user), 'ok');
        }
        ele_fail('登录已过期，请重新登录', 401);
    }
    ele_fail('登录已过期，请重新登录', 401);
}

function ele_act_auth_password()
{
    global $DB, $isLogin, $adminData;
    $oldPassword = (string)ele_p('oldPassword', ele_p('old_password', ''));
    $newPassword = (string)ele_p('newPassword', ele_p('new_password', ''));

    if ($oldPassword === '' || $newPassword === '') {
        ele_fail('请确保每项都不为空');
    }
    if (strlen($newPassword) < 6) {
        ele_fail('新密码长度不能少于6位');
    }
    if ($oldPassword === $newPassword) {
        ele_fail('新密码不能与旧密码相同');
    }

    if ($isLogin && !empty($adminData)) {
        if (md5($oldPassword) != $adminData['adminPwd']) {
            ele_fail('旧密码错误');
        }
        $id = intval($adminData['id']);
        $newMd5 = md5($newPassword);
        $DB->exec("UPDATE `nteam_admin` SET `adminPwd`='$newMd5' WHERE `id`='$id'");
        ele_admin_log('修改管理员密码');
        ele_ok(null, '密码修改成功');
    }

    $userId = ele_require_user();
    $user = $DB->getRow("SELECT * FROM nteam_users WHERE id='$userId'");
    if (!$user || md5($oldPassword) != $user['password']) {
        ele_fail('旧密码错误');
    }
    $newMd5 = md5($newPassword);
    $DB->exec("UPDATE nteam_users SET password='$newMd5' WHERE id='$userId'");
    ele_ok(null, '密码修改成功');
}

/* ================= 路由分发 ================= */

$act = isset($_REQUEST['act']) ? daddslashes($_REQUEST['act']) : '';

$coreActs = [
    'captcha'       => 'ele_act_captcha',
    'login'         => 'ele_act_admin_login',
    'logout'        => 'ele_act_logout',
    'auth/user'     => 'ele_act_auth_user',
    'auth/password' => 'ele_act_auth_password',
];

if (isset($coreActs[$act])) {
    call_user_func($coreActs[$act]);
    exit;
}

// 业务模块路由表：各模块文件通过 $ELE_ROUTES['act'] = '回调函数名' 注册
$ELE_ROUTES = [];
foreach (glob(__DIR__ . '/modules/*.php') as $moduleFile) {
    include_once $moduleFile;
}

if (isset($ELE_ROUTES[$act])) {
    call_user_func($ELE_ROUTES[$act]);
    exit;
}

ele_fail('No Act: ' . $act, 404);
