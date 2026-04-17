<?php
view::header('社团');
$allClubsList = club::filter();
if ($allClubsList['status'] != "success") {
    view::alert("获取社团列表失败" . $allClubsList['message'], "danger");
    $allClubsList = [];
} else {
    $allClubsList = $allClubsList['data'];
}
$stats = GlobalStats("clubs");
$allClubs = [];
$cnt = 1;
$newclbs = [];
foreach ($allClubsList as $td) {
    if (!is_array($td) || !isset($td['status']) || $td['status'] < 0) {
        continue;
    }
    $allClubs[] = $td;
    $newclbs[$td['clubid']] = $td;
}
unset($allClubsList);
usort($allClubs, function ($a, $b) {
    //按照分数、访问量排序
    if ($a['points'] == $b['points']) {
        if ($a['views'] == $b['views']) {
            return $b['status'] - $a['status'];
        }
        return $b['views'] - $a['views'];
    }
    return $b['points'] - $a['points'];
});
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>社团总览</h2>
                    <p class="mb-md-0">在这里，你可以看到所有正式社团的信息</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-info mt-2 mt-xl-0" href="/myclub">我的社团</a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body dashboard-tabs p-0">
                <ul class="nav nav-tabs px-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="club-tab" data-bs-toggle="tab" href="#club" role="tab" aria-controls="club" aria-selected="false">社团</a>
                    </li>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="club" role="tabpanel" aria-labelledby="club-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">总数</small>
                                    <h5 class="me-2 mb-0"><?= $stats['total'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">已入驻</small>
                                    <h5 class="me-2 mb-0"><?= $stats['registered'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-arrow-bar-up me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">积极活动</small>
                                    <h5 class="me-2 mb-0"><?= $stats['active'] ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" id="clubSearch" class="form-control" placeholder="搜索社团名称或关键词...">
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php foreach ($allClubs as $Item):

    ?>
        <div class="col-md-6 col-lg-4 mb-4 liquid-glass club-card"
            data-search="<?= htmlspecialchars(strtolower($Item['name'])) ?>"
            data-clubid="<?= htmlspecialchars($Item['clubid']) ?>">
            <div class="card h-100 glass-card shadow-sm" onclick="location.href='/club/<?= htmlspecialchars($Item['clubid']) ?>/info'">
                <!-- 封面图容器 -->
                <div class="card-img-top position-relative overflow-hidden rounded-top">
                    <img class="hover-img w-100" src="<?= $Item['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>" alt="<?= htmlspecialchars($Item['name']) ?>" style="height: 200px; object-fit: cover;">
                    <!-- 文字覆盖层 -->
                    <div class="club-overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                        <h4 class="mb-1 text-shadow">
                            <img class="icon-img" src="<?= $Item['logo'] ?: "/static/image/tool/logo.webp" ?>" alt="Logo">
                            <?= htmlspecialchars($Item['name']) ?>
                            <span class="float-end">
                                <?php echo club::statusHTML($Item['status']) ?>
                            </span>
                        </h4>
                        <div class="d-flex justify-content-between align-items-center mt-auto small">
                            <span>
                                <?= club::viewsHTML($Item['views']) ?>
                                <span></span>
                                <?= club::RatingHTML($Item['points']) ?>
                            </span>
                            <span><?= date('Y-m-d H:i', ($Item['update_at'] ?? time())) ?></span>
                        </div>
                    </div>
                    <!-- Logo 图标 -->
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('clubSearch');
        const clubCards = document.querySelectorAll('.club-card');

        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();

            clubCards.forEach(card => {
                const searchableText = card.getAttribute('data-search') || '';
                if (searchableText.includes(query)) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        });
    });
</script>
<?php
view::foot();
?>
<style>
    .club-card {
        transition: opacity 0.2s ease;
    }

    .club-card.hidden {
        opacity: 0.1;
        pointer-events: none;
    }

</style>