<?php
$myclubs = [];
$levelin = 0;
if (is_array($selfCache["data"]['clubs'])) {
    foreach ($selfCache["data"]['clubs'] as $club) {
        $myclubs[] = club::getInfo($club['clubid'], 1);
        $myclubs[count($myclubs) - 1]['role'] = club::roleHTML($club['level']);
        $myclubs[count($myclubs) - 1]['level'] = $club['level'];
        if ($club['clubid'] == $clubid) {
            $levelin = $club['level'];
            break;
        }
    }
}
$URI = Router::getUri(0);
$URI = end(explode("/", $URI));
$ROUTES = [
    "info" => "社团信息",
    "code" => "规章制度",
    "course" => "计划与课程",
];
if ($levelin >= 3 || user::is_superuser()) {
    $ROUTES['basic_admin'] = "社团管理";
}
if (!isset($myapplications) && empty($myclubs))
    $myapplications = application::get_Stu(user::read()['name'])['data'] ?: [];
if(!isset($selfJoinAble)){
    $selfJoinAble = application::StuJoinable(user::read()['name'],$clubid,$myclubs,$myapplications);
}
?>
<div class="hover">
    <img src='<?= $clubData['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>' alt='社团Logo' />
</div>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="mb-md-0 mb-4 me-2">
                    <img src='<?= $clubData['logo'] ?: "/static/image/tool/logo.webp" ?>' alt='社团Logo' class='img-lg rounded-circle' />
                </div>
                <div class="me-md-3 me-xl-5" style="margin: auto;">
                    <h2><?= $clubData['name'] ?></h2>
                    <p class="mb-md-0">
                        <?= club::statusHTML($clubData['status']) ?>
                        <?php
                        if ($myapplications && isset($myapplications[$clubid])) {
                            $ROUTES['myapply'] = "入社申请";
                        ?>
                            <a href="./myapply">
                                <?php
                                if ($myapplications[$clubid]['status'] == 0) {
                                ?>
                                    <span class="badge bg-warning">已发送入社申请</span>
                                <?php
                                } elseif ($myapplications[$clubid]['status'] == 1) {
                                ?>
                                    <span class="badge bg-success">入社申请已通过</span>
                                <?php
                                } else {
                                ?>
                                    <span class="badge bg-danger">入社申请未通过</span>
                                <?php
                                } ?></a><?php
                                }
                                    ?>
                        <span class="badge bg-info"><?= club::viewsHTML($clubData['views']) ?></span>
                        <span class="badge bg-danger"><?= club::RatingHTML($clubData['points']) ?></span>
                    </p>
                </div>
            </div>
            <?php
            if ($selfJoinAble == 0) {
            ?>
                <div class="d-flex justify-content-between align-items-end flex-wrap">
                    <a href='/club/<?= $clubid ?>/join' class='btn btn-info mt-2 mt-xl-0'>申请加入</a>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body dashboard-tabs p-0">
                <ul class="nav nav-tabs px-4" role="tablist">
                    <?php
                    foreach ($ROUTES as $route => $name) {
                        if ($route == $URI) {
                            echo "<li class='nav-item'><a class='nav-link active' href='/club/$clubid/$route'>$name</a></li>";
                            continue;
                        }
                        echo "<li class='nav-item'><a class='nav-link' href='/club/$clubid/$route'>$name</a></li>";
                    }
                    if ($URI == "join") {
                        echo "<li class='nav-item'><a class='nav-link active' href='/club/$clubid/join'>申请加入</a></li>";
                    }
                    ?>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="club" role="tabpanel" aria-labelledby="club-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-people-fill me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">成员总数</small>
                                    <h5 class="me-2 mb-0"><?= count($clubData['members']) ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-award-fill me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">社长</small>
                                    <h5 class="me-2 mb-0"><?= student::stuListImplode($clubData['admins']) ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">管理层人数</small>
                                    <h5 class="me-2 mb-0"><?= count($clubData['minister']) ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>