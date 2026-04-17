<?php
view::header('社团权限管理');

$pageID = "auth";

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

if($_POST){
    $authn = [
        "article"=>intval($_POST["article"]),
        "activity"=>intval($_POST["activity"]),
        "application_admin"=>intval($_POST["application_admin"]),
    ];
    $auth = array_merge($auth, $authn);
    clubMixedData::setAuth($clubid, $auth);
}

include includeViewer("clubmanagenav")
?>
<form method="post" class="row">
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团权限控制</p>
                <div class="mb-3">
                    <label>以社团身份发表文章</label>
                    <select name="article" class="form-select">
                        <option value=3 <?php if ($auth["article"] == 3) echo "selected" ?>>部长/副部长</option>
                        <option value=8 <?php if ($auth["article"] == 8) echo "selected" ?>>社长/副社长</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>以社团身份发表活动</label>
                    <select name="activity" class="form-select">
                        <option value=3 <?php if ($auth["activity"] == 3) echo "selected" ?>>部长/副部长</option>
                        <option value=8 <?php if ($auth["activity"] == 8) echo "selected" ?>>社长/副社长</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label>查看、审核入社申请</label>
                    <select name="application_admin" class="form-select">
                        <option value=3 <?php if ($auth["application_admin"] == 3) echo "selected" ?>>部长/副部长</option>
                        <option value=8 <?php if ($auth["application_admin"] == 8) echo "selected" ?>>社长/副社长</option>
                    </select>
                </div>
                <div class="mb-3">

                    <input type="submit" class="btn btn-primary" value="保存所有更改">
                </div>
            </div>
        </div>
    </div>
</form>
<?php
view::foot();
?>