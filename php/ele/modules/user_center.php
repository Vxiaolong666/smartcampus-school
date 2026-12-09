<?php
/**
 * 用户中心（/user/*）适配接口
 *
 * 复刻旧页 php/user/{index,grade,schedule,today_schedule,student_info,
 * announcements,announcement,agreement*}.php 的取数与整理逻辑，仅返回 JSON。
 * 教务请求统一走 AcademicSystem（内部已有缓存/熔断），此处不直接发 curl。
 * 写操作（绑定、推送设置等）由前端直接复用 user/ajax.php、api.php 旧接口。
 */

if (!isset($ELE_ROUTES) || !is_array($ELE_ROUTES)) {
    $ELE_ROUTES = [];
}

function uc_require_academic($userId)
{
    global $DB;
    $account = $DB->getRow("SELECT * FROM nteam_academic_accounts WHERE user_id='$userId'");
    if (!$account) {
        ele_fail('未绑定教务账号');
    }
    return $account;
}

function uc_token_or_fail($userId, $account)
{
    $res = AcademicSystem::getValidToken($GLOBALS['DB'], $userId, $account['student_id'], $account['password']);
    if (empty($res['success'])) {
        ele_fail(isset($res['msg']) && $res['msg'] !== '' ? $res['msg'] : '登录失败，请检查学工号和密码是否正确');
    }
    return $res['token'];
}

/* ---------- 首页 ---------- */
function uc_home()
{
    global $DB;
    $userId = ele_require_user();
    $user = $DB->getRow("SELECT * FROM nteam_users WHERE id='$userId'");
    if (!$user) {
        ele_fail('请先登录', 401);
    }
    unset($user['password']);

    $academicAccount = $DB->getRow("SELECT * FROM nteam_academic_accounts WHERE user_id='$userId'");
    $academic = null;
    if ($academicAccount) {
        $academic = [
            'bound'       => true,
            'student_id'  => $academicAccount['student_id'] ?? '',
            'real_name'   => $academicAccount['real_name'] ?? '',
            'bind_time'   => $academicAccount['bind_time'] ?? '',
        ];
    }

    $countRow = $DB->getRow("SELECT COUNT(*) as cnt FROM nteam_dormitory_bindings WHERE user_id='$userId' AND status=1");
    $dormitoryCount = $countRow ? intval($countRow['cnt']) : 0;

    // 最近公告（条件以 php/user/announcements.php 为准：is_published=1）
    $announcements = $DB->getAll(
        "SELECT id, title, is_top, view_count, create_time FROM nteam_announcements
         WHERE is_published=1 ORDER BY is_top DESC, create_time DESC LIMIT 5"
    );

    ele_ok([
        'user'            => $user,
        'academic'        => $academic,
        'academic_bound'  => $academic !== null,
        'dormitory_count' => $dormitoryCount,
        'announcements'   => $announcements ?: [],
    ]);
}

/* ---------- 成绩 ---------- */
function uc_grade()
{
    global $DB;
    $userId = ele_require_user();
    $account = uc_require_academic($userId);

    require_once __DIR__ . '/../../funsion/AcademicSystem.php';

    $semester = ele_str('semester');
    $type = ele_str('type');
    // ele_str 对数字字符串保持原样；这里的类型仅允许 '' / '0' / '1'
    if (!in_array($type, ['', '0', '1'], true)) {
        $type = '';
    }

    $token = uc_token_or_fail($userId, $account);

    // 后台「成绩推送」配置的默认学期（复刻 grade.php）
    $configSemester = '';
    try {
        $cfgRow = $DB->getRow("SELECT grade_semester FROM nteam_academic_push_config WHERE id = 1");
        $configSemester = ($cfgRow && !empty($cfgRow['grade_semester'])) ? $cfgRow['grade_semester'] : '';
    } catch (Exception $e) {
        $configSemester = '';
    }

    $semesters = [];
    $semesterResult = AcademicSystem::getSemesterList($token);
    if (isset($semesterResult['code']) && $semesterResult['code'] == 1 && isset($semesterResult['data']) && is_array($semesterResult['data'])) {
        $semesters = $semesterResult['data'];

        // 默认学期解析顺序：后台推送学期配置 → isdqxq=1 → 第一项（照抄 grade.php）
        $semester = stripslashes($semester);
        if ($semester === '' && $configSemester !== '') {
            $semester = $configSemester;
        }
        if ($semester !== '' && !empty($semesters)) {
            $semesterExists = false;
            foreach ($semesters as $s) {
                if (isset($s['semesterId']) && $s['semesterId'] == $semester) {
                    $semesterExists = true;
                    break;
                }
            }
            if (!$semesterExists) {
                $semester = '';
            }
        }
        if ($semester === '') {
            foreach ($semesters as $s) {
                if (isset($s['isdqxq']) && $s['isdqxq'] == '1') {
                    $semester = $s['semesterId'];
                    break;
                }
            }
            if ($semester === '' && !empty($semesters)) {
                $semester = $semesters[0]['semesterId'];
            }
        }
    }

    $grades = null;
    if ($semester !== '' && $semester !== null) {
        $gradeResult = AcademicSystem::getGrades($token, $semester, stripslashes($type));
        if (isset($gradeResult['code']) && $gradeResult['code'] == 1) {
            if (isset($gradeResult['data']) && is_array($gradeResult['data']) && !empty($gradeResult['data'])) {
                $grades = $gradeResult['data'][0];

                // GPA 计算复刻 grade.php（后端计算后随数据返回，前端直接展示 gpa/pjxfjd）
                if (isset($grades['achievement']) && is_array($grades['achievement'])) {
                    $totalGpaPoints = 0;
                    $totalCredits = 0;
                    foreach ($grades['achievement'] as &$course) {
                        $score = isset($course['fraction']) ? floatval($course['fraction']) : 0;
                        $credit = isset($course['credit']) ? floatval($course['credit']) : 0;
                        $gpa = 0;
                        if ($score >= 90) $gpa = 4.0;
                        elseif ($score >= 85) $gpa = 3.7;
                        elseif ($score >= 82) $gpa = 3.3;
                        elseif ($score >= 78) $gpa = 3.0;
                        elseif ($score >= 75) $gpa = 2.7;
                        elseif ($score >= 72) $gpa = 2.3;
                        elseif ($score >= 68) $gpa = 2.0;
                        elseif ($score >= 64) $gpa = 1.5;
                        elseif ($score >= 60) $gpa = 1.0;
                        $course['gpa'] = $gpa;
                        if ($score >= 60 && $credit > 0) {
                            $totalGpaPoints += $gpa * $credit;
                            $totalCredits += $credit;
                        }
                    }
                    unset($course);
                    $avgGpa = $totalCredits > 0 ? round($totalGpaPoints / $totalCredits, 2) : 0;
                    if (empty($grades['pjxfjd']) || floatval($grades['pjxfjd']) == 0) {
                        $grades['pjxfjd'] = $avgGpa;
                    }
                }
            }
        } else {
            ele_fail(isset($gradeResult['msg']) && $gradeResult['msg'] !== '' ? $gradeResult['msg']
                : (isset($gradeResult['Msg']) ? $gradeResult['Msg'] : '获取成绩失败'));
        }
    }

    ele_ok([
        'semesters' => $semesters,
        'semester'  => $semester,
        'type'      => $type,
        'grades'    => $grades,
    ]);
}

/* ---------- 课程表 ---------- */
function uc_schedule()
{
    $userId = ele_require_user();
    $account = uc_require_academic($userId);

    require_once __DIR__ . '/../../funsion/AcademicSystem.php';

    $week = ele_str('week');
    $kbjcmsid = ele_str('kbjcmsid');

    $token = uc_token_or_fail($userId, $account);

    $modes = [];
    $modeResult = AcademicSystem::getScheduleMode($token);
    if (isset($modeResult['code']) && $modeResult['code'] == 1 && isset($modeResult['data']) && is_array($modeResult['data'])) {
        $modes = $modeResult['data'];
    }

    $scheduleResult = AcademicSystem::getSchedule($token, stripslashes($week), stripslashes($kbjcmsid));
    $schedule = null;
    $currentWeek = 0;
    if (isset($scheduleResult['code']) && $scheduleResult['code'] == 1) {
        if (isset($scheduleResult['data']) && is_array($scheduleResult['data']) && !empty($scheduleResult['data'])) {
            $schedule = $scheduleResult['data'][0];
            if (!empty($schedule['date'])) {
                $firstDate = $schedule['date'][0] ?? [];
                $currentWeek = intval($firstDate['zc'] ?? 0);
            }
        }
    } else {
        ele_fail(isset($scheduleResult['msg']) && $scheduleResult['msg'] !== '' ? $scheduleResult['msg']
            : (isset($scheduleResult['Msg']) ? $scheduleResult['Msg'] : '获取课程失败'));
    }

    ele_ok([
        'modes'        => $modes,
        'schedule'     => $schedule,
        'currentWeek'  => $currentWeek,
        'week'         => $week,
        'kbjcmsid'     => $kbjcmsid,
    ]);
}

/* ---------- 今日课程（复刻 today_schedule.php 的筛选/合并/分段逻辑） ---------- */

/** 解析课程节次（1 基数组），复刻 today_schedule.php getCourseTimeSlots */
function uc_ts_slots($classTime, $weekNoteDetail = '', $maxSection = 20)
{
    $slots = [];
    $classTime = (string) $classTime;

    if (!empty($weekNoteDetail)) {
        $parts = explode(',', $weekNoteDetail);
        foreach ($parts as $part) {
            $part = trim($part);
            if (strlen($part) >= 2) {
                $num = intval(substr($part, -2));
                if ($num >= 1 && $num <= $maxSection) {
                    $slots[] = $num;
                }
            }
        }
        if (!empty($slots)) {
            return array_values(array_unique($slots));
        }
    }

    if ($classTime !== '' && ctype_digit($classTime) && strlen($classTime) % 3 === 0) {
        $tmp = [];
        $valid = true;
        for ($i = 0; $i < strlen($classTime); $i += 3) {
            $group = substr($classTime, $i, 3);
            if ($group[0] !== '1') {
                $valid = false;
                break;
            }
            $num = intval(substr($group, 1));
            if ($num < 1 || $num > $maxSection) {
                $valid = false;
                break;
            }
            $tmp[] = $num;
        }
        if ($valid && !empty($tmp)) {
            return array_values(array_unique($tmp));
        }
    }

    for ($i = 1; $i <= $maxSection; $i++) {
        $code = '1' . sprintf('%02d', $i);
        if (strpos($classTime, $code) !== false) {
            $slots[] = $i;
        }
    }
    return array_values(array_unique($slots));
}

/** 按节次开始时间判定上午/下午/晚上，复刻 today_schedule.php courseSessionBySlots */
function uc_ts_session($slots, $timeSlots)
{
    $section = !empty($slots) ? min($slots) : 0;
    $code = '1' . sprintf('%02d', $section);
    $time = isset($timeSlots[$code]['time']) ? $timeSlots[$code]['time'] : '';
    if ($time !== '' && strpos($time, '-') !== false) {
        $start = explode('-', $time)[0];
        $parts = explode(':', $start);
        if (count($parts) == 2) {
            $minutes = intval($parts[0]) * 60 + intval($parts[1]);
            if ($minutes < 12 * 60) return 'morning';
            if ($minutes < 18 * 60) return 'afternoon';
            return 'evening';
        }
    }
    if ($section <= 4) return 'morning';
    if ($section <= 7) return 'afternoon';
    return 'evening';
}

/** 合并同一门课的连续节次记录，复刻 today_schedule.php mergeSameCourseSections */
function uc_ts_merge($courses, $maxSection = 20)
{
    if (!is_array($courses) || count($courses) < 2) {
        return $courses ?: [];
    }
    $groups = [];
    $pending = [];
    foreach ($courses as $course) {
        $slots = uc_ts_slots($course['classTime'] ?? '', $course['weekNoteDetail'] ?? '', $maxSection);
        if (empty($slots)) {
            $pending[] = $course;
            continue;
        }
        sort($slots);
        $key = md5(implode('|', [
            trim((string) ($course['courseName'] ?? '')),
            trim((string) ($course['location'] ?? $course['classroomName'] ?? '')),
            trim((string) ($course['teacherName'] ?? $course['teacher'] ?? '')),
            trim((string) ($course['classWeek'] ?? $course['weeks'] ?? '')),
        ]));
        $groups[$key][] = ['course' => $course, 'slots' => array_values(array_unique($slots))];
    }

    $merged = [];
    foreach ($groups as $items) {
        usort($items, function ($a, $b) {
            return min($a['slots']) - min($b['slots']);
        });
        $bucket = [];
        foreach ($items as $item) {
            $min = min($item['slots']);
            $max = max($item['slots']);
            $last = count($bucket) - 1;
            if ($last >= 0 && $min <= $bucket[$last]['max'] + 1) {
                $bucket[$last]['slots'] = array_values(array_unique(array_merge($bucket[$last]['slots'], $item['slots'])));
                sort($bucket[$last]['slots']);
                if ($max > $bucket[$last]['max']) {
                    $bucket[$last]['max'] = $max;
                }
                continue;
            }
            $bucket[] = ['course' => $item['course'], 'slots' => $item['slots'], 'max' => $max];
        }
        foreach ($bucket as $item) {
            $course = $item['course'];
            $slots = $item['slots'];
            sort($slots);
            $codes = '';
            foreach ($slots as $s) {
                $codes .= '1' . sprintf('%02d', $s);
            }
            $course['classTime'] = $codes;
            $course['weekNoteDetail'] = '';
            $merged[] = $course;
        }
    }

    usort($merged, function ($a, $b) use ($maxSection) {
        $sa = uc_ts_slots($a['classTime'] ?? '', '', $maxSection);
        $sb = uc_ts_slots($b['classTime'] ?? '', '', $maxSection);
        $minA = !empty($sa) ? min($sa) : 99;
        $minB = !empty($sb) ? min($sb) : 99;
        return $minA - $minB;
    });

    return array_merge($merged, $pending);
}

function uc_today_schedule()
{
    global $DB;
    $userId = ele_require_user();
    $account = uc_require_academic($userId);

    require_once __DIR__ . '/../../funsion/AcademicSystem.php';
    if (!function_exists('scheduleTimeMaxPeriods')) {
        @include_once __DIR__ . '/../../funsion/ScheduleTime.php';
    }
    $maxSection = function_exists('scheduleTimeMaxPeriods') ? scheduleTimeMaxPeriods() : 20;

    // day：0=周日 … 6=周六（与旧页 today_schedule.php 的 ?day= 口径一致），缺省今天
    $selectDay = ele_int('day', -1);
    $todayDayOfWeek = intval(date('w'));
    if ($selectDay < 0 || $selectDay > 6) {
        $selectDay = $todayDayOfWeek;
    }
    $isToday = ($selectDay === $todayDayOfWeek);

    $weekStart = new DateTime('this week');
    $weekDates = [];
    for ($i = 0; $i < 7; $i++) {
        $d = clone $weekStart;
        $d->modify("+$i day");
        $weekDates[$i] = $d->format('Y-m-d');
    }

    $token = uc_token_or_fail($userId, $account);
    $scheduleResult = AcademicSystem::getSchedule($token, '', '');
    $schedule = null;
    $currentWeek = 1;
    $dayCourses = [];
    if (isset($scheduleResult['code']) && $scheduleResult['code'] == 1) {
        if (isset($scheduleResult['data']) && is_array($scheduleResult['data']) && !empty($scheduleResult['data'])) {
            $schedule = $scheduleResult['data'][0];
            $courses = $schedule['courses'] ?? [];

            if (!empty($schedule['date'])) {
                $firstDate = $schedule['date'][0] ?? [];
                $apiWeek = intval($firstDate['zc'] ?? 0);
                if ($apiWeek > 0) {
                    $currentWeek = $apiWeek;
                }
            }

            $targetDay = $selectDay == 0 ? 7 : $selectDay;
            foreach ($courses as $course) {
                $courseDay = intval($course['weekDay'] ?? 0);
                $classWeekDetails = $course['classWeekDetails'] ?? '';
                $weeks = $course['classWeek'] ?? $course['weeks'] ?? '';
                if ($courseDay == $targetDay) {
                    $inWeek = false;
                    if (!empty($classWeekDetails)) {
                        $inWeek = strpos($classWeekDetails, ',' . $currentWeek . ',') !== false;
                    } elseif (!empty($weeks)) {
                        if (preg_match('/^(\d+)-(\d+)$/', $weeks, $matches)) {
                            $inWeek = ($currentWeek >= intval($matches[1]) && $currentWeek <= intval($matches[2]));
                        } else {
                            $inWeek = strpos($weeks, (string) $currentWeek) !== false;
                        }
                    } else {
                        $inWeek = true;
                    }
                    if ($inWeek) {
                        $dayCourses[] = $course;
                    }
                }
            }

            usort($dayCourses, function ($a, $b) {
                return strcmp($a['classTime'] ?? '999', $b['classTime'] ?? '999');
            });
        }
    } else {
        ele_fail(isset($scheduleResult['msg']) && $scheduleResult['msg'] !== '' ? $scheduleResult['msg']
            : (isset($scheduleResult['Msg']) ? $scheduleResult['Msg'] : '获取课程失败'));
    }

    $dayCourses = uc_ts_merge($dayCourses, $maxSection);

    // 节次时间与时段分组（ScheduleTime 不可用时回退到节次边界判定）
    $maxInData = 11;
    foreach ($dayCourses as $c) {
        foreach (uc_ts_slots($c['classTime'] ?? '', $c['weekNoteDetail'] ?? '', $maxSection) as $s) {
            if ($s > $maxInData) $maxInData = $s;
        }
    }
    $timeSlots = [];
    if (function_exists('scheduleTimePeriodsByCode') && function_exists('scheduleTimeGetPeriods')) {
        try {
            $timeSlots = scheduleTimePeriodsByCode(scheduleTimeGetPeriods($DB, ''), $maxInData);
        } catch (Exception $e) {
            $timeSlots = [];
        }
    }

    $groups = ['morning' => [], 'afternoon' => [], 'evening' => []];
    foreach ($dayCourses as &$course) {
        $slots = uc_ts_slots($course['classTime'] ?? '', $course['weekNoteDetail'] ?? '', $maxSection);
        $session = uc_ts_session($slots, $timeSlots);
        $course['slots'] = $slots;
        $course['session'] = $session;
        $groups[$session][] = $course;
    }
    unset($course);

    ele_ok([
        'schedule'     => $schedule,
        'currentWeek'  => $currentWeek,
        'weekday'      => $selectDay,
        'todayWeekday' => $todayDayOfWeek,
        'isToday'      => $isToday,
        'date'         => $weekDates[$selectDay],
        'weekDates'    => $weekDates,
        'todayCourses' => $dayCourses,
        'groups'       => $groups,
    ]);
}

/* ---------- 学籍 ---------- */
function uc_student_info()
{
    $userId = ele_require_user();
    $account = uc_require_academic($userId);

    require_once __DIR__ . '/../../funsion/AcademicSystem.php';
    $token = uc_token_or_fail($userId, $account);

    $infoResult = AcademicSystem::getStudentInfo($token);
    if (isset($infoResult['code']) && $infoResult['code'] == 1) {
        if (isset($infoResult['data']) && is_array($infoResult['data']) && !empty($infoResult['data'])) {
            ele_ok($infoResult['data'][0]);
        }
        ele_ok(new stdClass());
    }
    ele_fail(isset($infoResult['msg']) && $infoResult['msg'] !== '' ? $infoResult['msg']
        : (isset($infoResult['Msg']) ? $infoResult['Msg'] : '获取学籍信息失败'));
}

/* ---------- 公告 ---------- */
function uc_announcement_page()
{
    global $DB;
    ele_require_user();
    list($page, $limit, $offset) = ele_page_params();

    $keyword = ele_str('keyword');
    $where = "is_published=1";
    if ($keyword !== '') {
        $where .= " AND title LIKE '%$keyword%'";
    }
    $countRow = $DB->getRow("SELECT COUNT(*) as count FROM nteam_announcements WHERE $where");
    $count = $countRow ? intval($countRow['count']) : 0;
    $list = $DB->getAll("SELECT * FROM nteam_announcements WHERE $where ORDER BY is_top DESC, create_time DESC LIMIT $offset, $limit");

    ele_ok(ele_page_result($list, $count));
}

function uc_announcement_detail()
{
    global $DB;
    ele_require_user();
    $id = ele_int('id', 0);
    if ($id <= 0) {
        ele_fail('参数错误');
    }
    $row = $DB->getRow("SELECT * FROM nteam_announcements WHERE id='$id' AND is_published=1");
    if (!$row) {
        ele_fail('公告不存在');
    }
    // 与旧 announcement.php 一致：查看即累计浏览量
    $DB->exec("UPDATE nteam_announcements SET view_count = view_count + 1 WHERE id='$id'");
    ele_ok($row);
}

/* ---------- 协议 ---------- */
function uc_agreement_list()
{
    global $DB;
    ele_require_user();
    require_once __DIR__ . '/../../funsion/Agreements.php';
    if (!agreementTableReady($DB)) {
        ele_ok([]);
    }
    ele_ok(agreementList($DB, true, false));
}

function uc_agreement_detail()
{
    global $DB;
    ele_require_user();
    require_once __DIR__ . '/../../funsion/Agreements.php';

    $akey = ele_str('akey');
    if ($akey === '') {
        $akey = ele_str('key');
    }
    $id = ele_int('id', 0);

    $row = null;
    if ($akey !== '') {
        $row = agreementGet($DB, stripslashes($akey));
    } elseif ($id > 0) {
        $row = agreementGetById($DB, $id);
    } else {
        ele_fail('参数错误');
    }
    if (!$row || intval($row['status'] ?? 0) !== 1) {
        ele_fail('当前协议未发布');
    }
    ele_ok($row);
}

/* ---------- 宿舍绑定列表 ---------- */
function uc_dormitory_list()
{
    global $DB;
    $userId = ele_require_user();
    $list = $DB->getAll(
        "SELECT * FROM nteam_dormitory_bindings WHERE user_id='$userId' AND status=1 ORDER BY is_default DESC, bind_time DESC"
    );
    ele_ok($list ?: []);
}

/* ================= 路由注册 ================= */
$ELE_ROUTES['user/home']                = 'uc_home';
$ELE_ROUTES['user/grade']               = 'uc_grade';
$ELE_ROUTES['user/schedule']            = 'uc_schedule';
$ELE_ROUTES['user/today-schedule']      = 'uc_today_schedule';
$ELE_ROUTES['user/student-info']        = 'uc_student_info';
$ELE_ROUTES['user/announcement/page']   = 'uc_announcement_page';
$ELE_ROUTES['user/announcement/detail'] = 'uc_announcement_detail';
$ELE_ROUTES['user/agreement/list']      = 'uc_agreement_list';
$ELE_ROUTES['user/agreement/detail']    = 'uc_agreement_detail';
$ELE_ROUTES['user/dormitory/list']      = 'uc_dormitory_list';
