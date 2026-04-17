<?php
view::header('社团详情');
$selfCache = queryStuCahe(user::read()['name']);
$clubid = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['clubid'] ?? ''));
$clubData = club::getInfo($clubid, 0,1);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
}
else $secPart=clubMixedData::getSecpart($clubid);
include includeViewer("headofclub");
?>
<div class="row">
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团简介</p>
                <div class="card-description" id="club-description"><?= $clubData['description'] ?></div>
                <?php view::jsMdLt_GetOnly("club-description") ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title"><?=$secPart['title']?></p>
                <div class="card-description">
                    <div class="card-description" id="club-sc"><?= $secPart['content'] ?></div>
                    <?php view::jsMdLt_GetOnly("club-sc") ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
?>
