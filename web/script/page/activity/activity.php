<?php
$activityId = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['activityid'] ?? ''));

if (empty($activityId) || !empty($GLOBALS['PATH_VAR']['*'])) {
    view::B404();
    exit;
}

$currentUserId = user::read()['name'] ?? 'anonymous';
$isSuperuser = user::is_superuser();

// 获取活动详情
$activityDetail = activity::getInfo($activityId);
if (!$activityDetail) {
    view::B404();
    exit;
}

// 权限判断：创建者、管理员、或社团管理员
$isEditable = false;
if ($isSuperuser || $currentUserId === ($activityDetail['creator'] ?? '')) {
    $isEditable = true;
} else {
    // 检查是否为任一关联社团的管理员
    $studentInfo = GET("student/$currentUserId");
    if ($studentInfo['status'] === 'success' && !empty($studentInfo['data']['clubs'])) {
        $userClubs = array_keys($studentInfo['data']['clubs']);
        foreach ($activityDetail['clubs'] ?? [] as $clubid) {
            if (in_array($clubid, $userClubs) && clubMixedData::AuthCheck($clubid,"activity",$currentUserId)) {
                $isEditable = true;
                break;
            }
        }
    }
}

view::header(htmlspecialchars($activityDetail['name']), 1);
?>

<div class="hover">
    <img src="<?= htmlspecialchars($activityDetail['cover'] ?: '/static/image/tool/zbsygate.jpg') ?>"
        alt="<?= htmlspecialchars($activityDetail['name']) ?> 封面图" />
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="d-flex justify-content-between flex-wrap">
                <div class="d-flex align-items-end flex-wrap">
                    <div class="me-md-3 me-xl-5">
                        <h2><?= htmlspecialchars($activityDetail['name']) ?></h2>
                        <p class="mb-md-0">活动详情</p>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-end flex-wrap">
                    <?php if ($isEditable): ?>
                        <button type="button" class="btn btn-info mt-2 mt-xl-0 me-2"
                            onclick="location.href='/activity/<?= urlencode($activityId) ?>/edit'">编辑</button>
                    <?php endif; ?>
                    <a class="btn btn-secondary mt-2 mt-xl-0" href="/activities">返回活动中心</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 offset-lg-2">
            <!-- 元信息 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <div>
                            <i class="mdi mdi-calendar-clock"></i>
                            <?= date('Y-m-d H:i', $activityDetail['acttime'] ?? time()) ?>
                            至
                            <?= date('Y-m-d H:i', $activityDetail['endtime'] ?? time()) ?>
                        </div>
                        <div>
                            <?= activity::locationHTML($activityDetail);?>
                        </div>
                        <div>
                            <i class="mdi mdi-account"></i> 创建者: <?= user::queryUserNick($activityDetail['creator'] ?? '匿名') ?>
                        </div>
                        <div>
                            <?= activity::statusHTML($activityDetail) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 描述 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <h5>活动介绍</h5>
                    <div id="activityDesc"><?= htmlspecialchars($activityDetail['description'] ?? '') ?></div>
                    <?php view::jsMdLt_GetOnly('activityDesc'); ?>
                </div>
            </div>

            <!-- 标签 -->
            <?php if (!empty($activityDetail['tags'])): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-body">
                        <h6>标签</h6>
                        <?php foreach ($activityDetail['tags'] as $tag): ?>
                            <span class="badge bg-light text-dark me-1"><?= htmlspecialchars($tag) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 社团 -->
            <?php if (!empty($activityDetail['clubs'])): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header">
                        <h6>主办/协办社团</h6>
                    </div>
                    <div class="card-body row">
                        <?php foreach ($activityDetail['clubs'] as $clubid):
                            $club = club::getInfo($clubid);
                            if (!$club) continue;
                        ?>
                            <div class="col-auto" onclick="location.href='/club/<?= urlencode($clubid) ?>/info'">
                                <img src="<?= htmlspecialchars($club['logo']) ?>" class="rounded-circle me-2" width="32" height="32">
                                <span><?= htmlspecialchars($club['name']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 管理员 -->
            <?php if (!empty($activityDetail['admins'])): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header">
                        <h6>活动管理员</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($activityDetail['admins'] as $admin): ?>
                            <span class="badge bg-light me-1"><?= user::queryUserNick($admin,1,1) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php view::foot(); ?>