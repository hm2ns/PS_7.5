<?php
view::header('申请加入社团');

$selfCache = queryStuCahe(user::read()['name']);
$clubid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['clubid'] ?? ''));
$clubData = "";
foreach ($selfCache["data"]['clubs'] as $club) {
    if ($club['clubid'] == $clubid) {
        $levelin = $club['level'];
        break;
    }
}
$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
} else $secPart = clubMixedData::getSecpart($clubid);

$myapplications = application::get_Stu(user::read()['name'])['data'] ?: [];
$selfJoinAble = application::StuJoinable(user::read()['name'], $clubid, $myclubs, $myapplications);

include includeViewer("headofclub");
if (!application::ClubJoinable($clubData)) {
    view::alert("社团人数已满({$GLOBALS['MAX_CLUB_MEMEBERS']})", "danger");
?>
    <div class="row">
        <div class="col-md-12 stretch-card mb-4">
            <div class="card">
                <div class="card-body">
                    <p class="card-title">
                    <h3>社团人数已满</h3>
                    </p>
                    <a href="./info" class="btn btn-danger">返回</a>
                </div>
            </div>
        </div>
    </div>
<?php
    view::foot();
    exit;
}

switch ($selfJoinAble) {
    case 1:
        view::alert("你已经加入过社团", "danger");
        break;
    case 2:
        view::alert("你已经申请过社团", "danger");
        break;
    case 3:
        view::alert("申请次数过多,最多允许申请3次！", "danger");
        break;
    case 4:
        view::alert("已经申请过加入此社团", "danger");
        break;
    case 5:
        view::alert("社团自由填报已截止！","danger",5000);
        view::foot();
        exit;
        break;
}

if ($selfJoinAble != 0) {
?>
    <div class="row">
        <div class="col-md-12 stretch-card mb-4">
            <div class="card">
                <div class="card-body">
                    <p class="card-title">
                    <h3>你已经加入过社团</h3>
                    </p>
                    <a href="./info" class="btn btn-danger">返回</a>
                </div>
            </div>
        </div>
    </div>
<?php
    view::foot();
    exit;
}
if ($_POST['profile']) {
    $args = [
        "stuid" => user::read()['name'],
        "profile" => $_POST['profile'],
        "name" => student::getNameById(user::read()['name'])
    ];
    $result = application::new($clubid, $args);
    if ($result['status'] == "success") {
        view::alert($result['message'], "success", 50000);
        view::foot();
        exit;
    } else {
        view::alert($result['message'], "danger", 50000);
    }
}
?>
<div class="row">
    <div class="col-md-12 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">
                <h3>申请加入社团</h3>
                </p>
                <p class="card-description">
                    请填写个人简介，提交后将无法取消和更改，请谨慎操作！<br>
                    <span class="text-danger">每人只能填报一个社团</span>
                </p>
                <form method="post">
                    <?php view::aceeditor("社长你好，我申请加入贵社，我的优点如下：  \n\n1.", "text", 0, "profile"); ?>
                    <button type="submit" class="btn btn-primary">提交申请</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>