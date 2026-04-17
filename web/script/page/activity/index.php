<?php
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20; // 瀑布流可适当增加每页数量
$offset = ($page - 1) * $limit;

// 获取筛选参数：按时间状态
$time_status = $_GET['time_status'] ?? 'all'; // all, ongoing, ended, not_started

// 获取所有活动（假设 API 支持分页，否则需调整）
// 注意：activity::filter 需要支持 starttime/endtime 或由前端过滤
// 为简化，我们先获取所有“已发布”活动（status=1），再按时间状态筛选
$rawActivities = activity::filter("", "", 1); // 只获取已发布活动

if ($rawActivities['status'] !== 'success') {
    $activities = [];
    $totalCount = 0;
} else {
    $allActivities = $rawActivities['data'] ?? [];
    $now = time();
    $filtered = [];

    foreach ($allActivities as $act) {
        $acttime = $act['acttime'] ?? 0;
        $endtime = $act['endtime'] ?? 0;

        $match = false;
        switch ($time_status) {
            case 'ongoing':
                $match = ($acttime <= $now && $now <= $endtime);
                break;
            case 'ended':
                $match = ($now > $endtime);
                break;
            case 'not_started':
                $match = ($now < $acttime);
                break;
            case 'all':
            default:
                $match = true;
                break;
        }

        if ($match) {
            $filtered[] = $act;
        }
    }

    $totalCount = count($filtered);
    $activities = array_slice($filtered, $offset, $limit);
}

$totalPages = ceil($totalCount / $limit);

view::header('活动中心', 1);
?>

<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>活动中心</h2>
                    <p class="mb-md-0">发现精彩活动</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/activity_drafts">活动管理</a>
            </div>
        </div>
    </div>
</div>

<!-- 时间状态筛选标签 -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body p-0">
                <ul class="nav nav-tabs px-4" role="tablist">
                    <?php
                    $timeStatusOptions = [
                        'all' => '全部',
                        'ongoing' => '进行中',
                        'ended' => '已结束',
                        'not_started' => '未开始'
                    ];
                    foreach ($timeStatusOptions as $key => $label):
                        $isActive = ($time_status === $key);
                        $url = '/activities' . ($key !== 'all' ? '?time_status=' . $key : '');
                    ?>
                        <li class="nav-item">
                            <a class="nav-link pb-2<?= $isActive ? ' active' : '' ?>"
                                href="<?= htmlspecialchars($url) ?>">
                                <?= htmlspecialchars($label) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- 瀑布流容器 -->
<div class="activity-masonry">
    <?php if (!empty($activities)): ?>
        <?php foreach ($activities as $act):
            $acttime = $act['acttime'] ?? time();
            $endtime = $act['endtime'] ?? time();
            $now = time();
        ?>
            <div class="activity-card glass-card shadow-sm"
                onclick="location.href='/activity/<?= htmlspecialchars($act['activityid']) ?>'">
                <div class="card-img-top position-relative overflow-hidden rounded-top">
                    <img class="w-100"
                        src="<?= htmlspecialchars($act['cover'] ?: '/static/image/tool/zbsygate.jpg') ?>"
                        alt="<?= htmlspecialchars($act['name']) ?>"
                        style="height: 180px; object-fit: cover;">
                    <div class="overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                        <h5 class="text-shadow mb-1"><?= htmlspecialchars($act['name']) ?></h5>
                        <span>
                            <?= activity::statusHTML($act) ?>
                            <span class="badge bg-secondary">
                                <?= activity::locationHTML($act) ?></span>
                        </span>
                    </div>
                </div>
                <div class="card-body p-3">
                    <p class="text-muted small mb-2"><?= htmlspecialchars(mb_substr($act['description'], 0, 60)) ?>...</p>
                    <div class="d-flex justify-content-between small text-muted">
                        <span><?= date('m-d H:i', $acttime) ?></span>~<span><?= date('m-d H:i', $endtime) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12">
            <div class="alert alert-info text-center" role="alert">
                暂无活动。
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- 分页 -->
<?php if ($totalPages > 1): ?>
    <div class="row mt-4">
        <div class="col-12">
            <?php
            $baseUrl = '/activity';
            if ($time_status !== 'all') {
                $baseUrl .= '?time_status=' . urlencode($time_status);
            }
            view::pageCutNav($page, $totalPages, $baseUrl);
            ?>
        </div>
    </div>
<?php endif; ?>

<?php view::foot(); ?>

<style>
    .activity-masonry {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-top: 1rem;
    }

    .activity-card {
        border: none;
        border-radius: 12px;
        overflow: hidden;
        transition: transform 0.2s, box-shadow 0.2s;
        cursor: pointer;
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
    }

    .activity-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15) !important;
    }

    .card-img-top img {
        transition: transform 0.3s;
    }

    .activity-card:hover .card-img-top img {
        transform: scale(1.05);
    }

    .overlay {
        background: linear-gradient(to top, rgba(0, 0, 0, 0.7), transparent);
    }

    .text-shadow {
        text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.8);
    }

    .badge {
        font-size: 0.75em;
        padding: 0.3em 0.6em;
    }
</style>