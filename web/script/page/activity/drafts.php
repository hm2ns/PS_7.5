<?php
// 文件路径: /activity/drafts

$currentUserId = user::read()['name'] ?? 'anonymous';
$isSuperuser = user::is_superuser();

// ===== 权限校验：必须是 superuser 或有可管理的社团 =====
$hasManageableClub = false;
$userClubIds = [];

$userClubIds = club::ManageAbleClubs("activity");

$hasManageableClub = !empty($userClubIds);

if (!$hasManageableClub) {
    view::B403();
    exit;
}

$draftActivities = [];

$allActivitiesResponse = activity::filter("", "", 0); // 获取所有未发布活动
if(user::is_superuser()){
    $allActivitiesResponse['data'] = array_merge($allActivitiesResponse['data'], activity::filter("", "", -2)['data']);
}
$draftActivities = [];

if ($allActivitiesResponse['status'] === 'success') {
    $allActivities = $allActivitiesResponse['data'] ?? [];
    foreach ($allActivities as $act) {
        // 判断当前用户是否有权限管理此活动
        $canManage = false;
        if ($isSuperuser) {
            $canManage = true;
        } elseif ($act['creator'] === $currentUserId) {
            $canManage = true;
        } else {
            // 检查是否关联了用户可管理的社团
            if (!empty($act['clubs']) && !empty($userClubIds)) {
                foreach ($act['clubs'] as $clubid) {
                    if (in_array($clubid, $userClubIds)) {
                        $canManage = true;
                        break;
                    }
                }
            }
        }
        if ($canManage) {
            $draftActivities[] = $act;
        }
    }
}

view::header('我的草稿', 1);
?>

<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>我的草稿</h2>
                    <p class="mb-md-0">未发布的活动</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/activity/new/edit">创建新活动</a>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php if (!empty($draftActivities)): ?>
        <?php foreach ($draftActivities as $act): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-img-top position-relative overflow-hidden" style="height: 180px;">
                        <img src="<?= htmlspecialchars($act['cover'] ?: '/static/image/tool/zbsygate.jpg') ?>"
                            class="w-100 h-100" style="object-fit: cover;" alt="<?= htmlspecialchars($act['name']) ?>">
                        <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-50 d-flex flex-column justify-content-end p-3">
                            <h5 class="text-white text-shadow"><?= htmlspecialchars($act['name']) ?></h5>
                            <div class="d-flex justify-content-between small text-white">
                                <span><?= user::queryUserNick($act['creator']) ?></span>
                                <span><?= date('m-d H:i', $act['acttime'] ?? time()) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            <?php foreach ($act['clubs'] ?? [] as $cid):
                                $club = club::getInfo($cid);
                                if ($club): ?>
                                    <span class="badge bg-light text-dark"><?= htmlspecialchars($club['name']) ?></span>
                            <?php endif;
                            endforeach; ?>
                        </div>
                        <?php if (!empty($act['admins'])): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($act['admins'] as $admin): ?>
                                    <span class="badge bg-light"><?= user::queryUserNick($admin,1,1) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif;?>
                    </div>
                    <div class="card-footer bg-white border-top p-2">
                        <?= activity::statusHTML($act) ?>
                        <a href="/activity/<?= urlencode($act['activityid']) ?>/edit" class="btn btn-sm btn-outline-primary float-end">编辑</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center" role="alert">
                暂无未发布的活动。<br>
                <a href="/activity/new/edit" class="alert-link">立即创建一个</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php view::foot(); ?>

<style>
    .text-shadow {
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
    }

    .card-footer {
        font-size: 0.875rem;
    }
</style>