<?php
view::header('社团审核详情');

$pageID = "application_admin";

$selfCache = queryStuCahe(user::read()['name']);
$clubid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['clubid'] ?? ''));
$clubData = "";
$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
    view::foot();
    exit();
}
$auth = clubMixedData::getAuth($clubid);

foreach ($selfCache["data"]['clubs'] as $club) {
    if ($club['clubid'] == $clubid && $club['level'] >= $auth[$basic]) {
        $isAdmin = true;
        break;
    }
    $isAdmin = false;
}
if (!$isAdmin && !user::is_superuser()) {
    view::alert("该页面需要" . club::roleHTML($auth[$pageID]) . "级以上权限才能进行此操作");
    view::foot();
    exit();
}

include includeViewer("clubmanagenav");

$stuid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['stuid'] ?: $_GET['stuid'] ?: ''));
$stuData = application::get_Stu($stuid)['data'];
if (empty($stuData)) {
    view::alert("该学生尚未报名任何社团");
    view::foot();
    exit();
}
$thisClubData = $stuData[$clubid];
if (empty($thisClubData)) {
    view::alert("该学生尚未申请加入该社团");
    view::foot();
    exit();
}
if (user::is_superuser() && $_GET['del']) {
    //检查是否是30s内
    if (time() - $_GET['del'] > 30) {
        view::alert("操作超时");
    }else{
        $res = application::del_Stu($clubid, $stuid);
        view::alert($res['message'], $res['status'] == "success" ? "success" : "danger");
        view::foot();
        exit;
    }
}
if ($_POST['status'] /*&& $thisClubData['status'] == 0*/) {
    $res = application::review($clubid, $stuid, [
        "status" => $_POST['status'] == "1" ? 1 : 2,
        "note" => $_POST['note'],
        "reviewer" => user::read()['name']
    ]);
    notification::createNotification($stuid, [
        "type" => "club",
        "message" =>
        json_encode([
            "content" => "您在" . $clubData['name'] . "的入社申请已被" . ($_POST['status'] == "1" ? "通过" : "拒绝") . "！",
            "title" => "入社申请审核结果",
            "related_id" => $clubid,
        ])
    ]);
    view::alert($res['message'], $res['status'] == "success" ? "success" : "danger");
    jsjump("?stuid=$stuid");
}
?>

<div class="row">
    <div class="col-md-<?= /*$thisClubData['status'] ? 12 :*/ 6 ?> stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">入社申请审核</p>
                <p class="card-description">
                    学生：<?= student::getNameById($stuid), "-", $stuid ?><br>
                    申请时间：<?= getDate_full($thisClubData['apply_time'])  ?><br>
                    审核人：<?= $thisClubData['reviewer'] ? user::queryUserNick($thisClubData['reviewer'], 1, 1) : "未审核" ?><br>
                    结果：<?= $thisClubData['status'] == 1 ? "<span class='text-success'>通过</span>" : ($thisClubData['status'] == 2 ? "<span class='bg-danger text-light'>拒绝</span>" : "未审核") ?>
                </p>
                <div id="profile"><?= $thisClubData['profile'] ?></div>
            </div>
        </div>
    </div>
    <?php if (true || $thisClubData['status'] == 0): ?>
        <div class="col-md-6 stretch-card mb-4">
            <div class="card">
                <div class="card-body">
                    <p class="card-title">审核结果</p>
                    <form method="post">
                        <div class="form-group">
                            <label for="status">审核结果</label>
                            <select id="status" name="status" class="form-control">
                                <option value="1">通过</option>
                                <option value="2">拒绝</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="note">审核说明</label>
                            <textarea id="note" name="note" class="form-control"><?= $thisClubData["review_note"] ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">提交</button>
                        <?php
                        if (user::is_superuser()) {
                        ?>
                            <a href="javascript:confirmDel()" class="btn btn-danger">删除</a>
                            <script>
                                function confirmDel() {
                                    if (confirm("确定要删除吗？")) {
                                        window.location.href = "?del=<?= time() ?>&stuid=<?= $stuid ?>";
                                    }
                                }
                            </script>
                        <?php
                        }
                        ?>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
view::foot();
?>