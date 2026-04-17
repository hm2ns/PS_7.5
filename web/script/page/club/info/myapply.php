<?php
view::header('我的申请');

$pageID = "myapply";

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

include includeViewer("headofclub");

$stuid = htmlspecialchars(user::read()['name']);
$stuData = application::get_Stu($stuid)['data'];
if (empty($stuData)) {
    view::alert("尚未报名任何社团");
    view::foot();
    exit();
}
$thisClubData = $stuData[$clubid];
if (empty($thisClubData)) {
    view::alert("尚未申请加入该社团");
    view::foot();
    exit();
}
?>

<div class="row">
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">入社申请</p>
                <p class="card-description">
                    学生：<?= student::getNameById($stuid), "-", $stuid ?><br>
                    申请时间：<?= getDate_full($thisClubData['apply_time'])  ?><br>
                    审核人：<?= $thisClubData['reviewer'] ? user::queryUserNick($thisClubData['reviewer'], 1, 1) : "未审核" ?><br>
                    结果：<?= $thisClubData['status'] == 1 ? "<span class='text-success'>通过</span>" : ($thisClubData['status'] == 2 ? "<span class='bg-danger text-light'>拒绝</span>" : "未审核") ?><br>
                    说明：<?= $thisClubData['review_note'] ?>
                </p>
                <div id="profile"><?= $thisClubData['profile'] ?></div>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>