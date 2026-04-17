<?php
view::header("我的社团");
$selfCache = queryStuCahe(user::read()['name']);
$myclubs = [];
foreach ($selfCache["data"]['clubs'] as $club) {
    $myclubs[] = club::getInfo($club['clubid'], 1);
    $myclubs[count($myclubs) - 1]['role'] = club::roleHTML($club['level']);
    $myclubs[count($myclubs) - 1]['level'] = $club['level'];
}
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>我的社团</h2>
                    <p class="mb-md-0">请选择</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-secondary mt-2 mt-xl-0" href="/clubs">社团总览</a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body dashboard-tabs p-0">
                <ul class="nav nav-tabs px-4" role="tablist">

                    <?php
                    $FirstFg = true;
                    foreach ($myclubs as $club) {
                        if ($FirstFg)
                            $class = "active";
                        else
                            $class = "";
                        $FirstFg = false;
                        echo '<li class="nav-item"><a class="nav-link ' . $class . '" id="club-' . $club['clubid'] . '-tab" data-bs-toggle="tab" href="#club-' . $club['clubid'] . '" role="tab" aria-controls="club-' . $club['clubid'] . '" aria-selected="false">' . $club['name'] . '</a></li>';
                    }
                    ?>

                </ul>
                <div class="tab-content py-0 px-0">
                    <?php
                    $FirstFg = true;
                    foreach ($myclubs as $club) {
                        if ($FirstFg)
                            $class = "show active";
                        else
                            $class = "";
                        $FirstFg = false;
                        $oths = "";
                        if ($club['level'] >= 8) {
                            $oths .= '<div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-gear-fill me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">管理</small>
                                    <h5 class="me-2 mb-0"><a href="/club/' . $club['clubid'] . '/basic_admin">进入</a></h5>
                                </div>
                            </div>';
                        }
                        echo <<<HTML
                    <div class="tab-pane fade {$class}" id="club-{$club['clubid']}" role="tabpanel" aria-labelledby="club-{$club['clubid']}-tab">
                    <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">名称</small>
                                    <h5 class="me-2 mb-0">{$club['name']}</h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">身份</small>
                                    <h5 class="me-2 mb-0">{$club['role']}</h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-box-arrow-up-right me-3 icon-lg text-primary"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">主页</small>
                                    <h5 class="me-2 mb-0"><a href="/club/{$club['clubid']}/info">进入</a></h5>
                                </div>
                            </div>
                            {$oths}
                        </div>
                    </div>
                    HTML;
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>