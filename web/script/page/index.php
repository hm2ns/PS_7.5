<?php
view::header('首页', 1);
$stats = GlobalStats();
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>你好,<?= user::queryUserNick(user::read()['name'], 1, 1) ?> !</h2>
                    <p class="mb-md-0">实验电创 & 技术团队 联合为您呈现</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/profile">我的</a>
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
                        <a class="nav-link active" id="overview-tab" data-bs-toggle="tab" href="#overview" role="tab" aria-controls="overview" aria-selected="true">概览</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="club-tab" data-bs-toggle="tab" href="#club" role="tab" aria-controls="club" aria-selected="false">社团</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="activities-tab" data-bs-toggle="tab" href="#activities" role="tab" aria-controls="activities" aria-selected="false">活动</a>
                    </li>
                </ul>
                <div class="tab-content py-0 px-0">
                    <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection-fill me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">社团总数</small>
                                    <h5 class="me-2 mb-0"><?= $stats['clubs']['total'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-activity me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">活动总数</small>
                                    <h5 class="me-2 mb-0 text-red"><?= $stats['activities']['total'] ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="club" role="tabpanel" aria-labelledby="club-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-collection me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">总数</small>
                                    <h5 class="me-2 mb-0"><?= $stats['clubs']['total'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-building-check me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">已入驻</small>
                                    <h5 class="me-2 mb-0"><?= $stats['clubs']['registered'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-arrow-bar-up me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">积极活动</small>
                                    <h5 class="me-2 mb-0"><?= $stats['clubs']['active'] ?></h5>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="activities" role="tabpanel" aria-labelledby="activities-tab">
                        <div class="d-flex flex-wrap justify-content-xl-between">
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-activity me-3 icon-lg text-primary"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">总数</small>
                                    <h5 class="me-2 mb-0"><?= $stats['activities']['total'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-calendar-plus me-3 icon-lg text-warning"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">计划</small>
                                    <h5 class="me-2 mb-0"><?= $stats['activities']['published'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-hourglass-split me-3 icon-lg text-success"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">进行中</small>
                                    <h5 class="me-2 mb-0"><?= $stats['activities']['ongoing'] ?></h5>
                                </div>
                            </div>
                            <div class="d-flex py-3 border-md-right flex-grow-1 align-items-center justify-content-center p-3 item">
                                <i class="bi bi-calendar-x me-3 icon-lg text-danger"></i>
                                <div class="d-flex flex-column justify-content-around">
                                    <small class="mb-1 text-muted">已结束</small>
                                    <h5 class="me-2 mb-0"><?= $stats['activities']['completed'] ?></h5>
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
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">公示&公告</p>
                <?php
                $articlesData = article::articles([
                    'limit' => 4,
                    'offset' => 0,
                    'sort' => 'newest',
                    "category" => "system",
                ]); ?>
                <div class="row">
                    <?php if (!empty($articlesData['articles']) && is_array($articlesData['articles'])): ?>
                        <?php foreach ($articlesData['articles'] as $articleItem):
                            $Item = article::extendContent($articleItem);
                        ?>
                            <div class="col-lg-6 mb-4 liquid-glass">
                                <div class="card h-100 glass-card shadow-sm" onclick="location.href='/article/<?= htmlspecialchars($articleItem['id']) ?>'">
                                    <!-- 封面图容器 -->
                                    <div class="card-img-top position-relative overflow-hidden rounded-top">
                                        <img class="hover-img w-100" src="<?= $Item['content']['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>" alt="<?= htmlspecialchars($Item['name']) ?>" style="height: 200px; object-fit: cover;">
                                        <!-- 文字覆盖层 -->
                                        <div class="club-overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                                            <h4 class="mb-1 text-shadow">
                                                <?= htmlspecialchars($Item['title']) ?>
                                                <?php if (!empty($articleItem['category'])): ?>
                                                    <span class="badge bg-secondary float-end"><?= article::typeEtC(htmlspecialchars($articleItem['category'])) ?></span>
                                                <?php endif; ?>
                                            </h4>
                                            <div class="d-flex justify-content-between align-items-center mt-auto small">
                                                <span>
                                                    <?= user::queryUserNick($articleItem['author_id'] ?? '匿名') ?>
                                                </span>
                                                <span><?= date('Y-m-d H:i', ($articleItem['created_at'] ?? time())) ?></span>
                                            </div>
                                        </div>
                                        <!-- Logo 图标 -->
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-secondary" role="alert">
                                暂无文章。
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">校园墙</p>
                <?php
                $articlesData = article::articles([
                    'limit' => 4,
                    'offset' => 0,
                    'category' => 'wall',
                ]); ?>
                <div class="row">
                    <?php if (!empty($articlesData['articles']) && is_array($articlesData['articles'])): ?>
                        <?php foreach ($articlesData['articles'] as $articleItem):
                            $Item = article::extendContent($articleItem);
                        ?>
                            <div class="col-lg-6 mb-4 liquid-glass">
                                <div class="card h-100 glass-card shadow-sm" onclick="location.href='/article/<?= htmlspecialchars($articleItem['id']) ?>'">
                                    <!-- 封面图容器 -->
                                    <div class="card-img-top position-relative overflow-hidden rounded-top">
                                        <img class="hover-img w-100" src="<?= $Item['content']['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>" alt="<?= htmlspecialchars($Item['name']) ?>" style="height: 200px; object-fit: cover;">
                                        <!-- 文字覆盖层 -->
                                        <div class="club-overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                                            <h4 class="mb-1 text-shadow">
                                                <?= htmlspecialchars($Item['title']) ?>
                                                <?php if (!empty($articleItem['category'])): ?>
                                                    <span class="badge bg-secondary float-end"><?= article::typeEtC(htmlspecialchars($articleItem['category'])) ?></span>
                                                <?php endif; ?>
                                            </h4>
                                            <div class="d-flex justify-content-between align-items-center mt-auto small">
                                                <span>
                                                    <?= user::queryUserNick($articleItem['author_id'] ?? '匿名') ?>
                                                </span>
                                                <span><?= date('Y-m-d H:i', ($articleItem['created_at'] ?? time())) ?></span>
                                            </div>
                                        </div>
                                        <!-- Logo 图标 -->
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-secondary" role="alert">
                                暂无文章。
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">活动</p>
                <?php
                $articlesData = article::articles([
                    'limit' => 4,
                    'offset' => 0,
                    'sort' => 'newest',
                    "category" => "activity",
                ]); ?>
                <div class="row">
                    <?php if (!empty($articlesData['articles']) && is_array($articlesData['articles'])): ?>
                        <?php foreach ($articlesData['articles'] as $articleItem):
                            $Item = article::extendContent($articleItem);
                        ?>
                            <div class="col-lg-6 mb-4 liquid-glass">
                                <div class="card h-100 glass-card shadow-sm" onclick="location.href='/article/<?= htmlspecialchars($articleItem['id']) ?>'">
                                    <!-- 封面图容器 -->
                                    <div class="card-img-top position-relative overflow-hidden rounded-top">
                                        <img class="hover-img w-100" src="<?= $Item['content']['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>" alt="<?= htmlspecialchars($Item['name']) ?>" style="height: 200px; object-fit: cover;">
                                        <!-- 文字覆盖层 -->
                                        <div class="club-overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                                            <h4 class="mb-1 text-shadow">
                                                <?= htmlspecialchars($Item['title']) ?>
                                                <?php if (!empty($articleItem['category'])): ?>
                                                    <span class="badge bg-secondary float-end"><?= article::typeEtC(htmlspecialchars($articleItem['category'])) ?></span>
                                                <?php endif; ?>
                                            </h4>
                                            <div class="d-flex justify-content-between align-items-center mt-auto small">
                                                <span>
                                                    <?= user::queryUserNick($articleItem['author_id'] ?? '匿名') ?>
                                                </span>
                                                <span><?= date('Y-m-d H:i', ($articleItem['created_at'] ?? time())) ?></span>
                                            </div>
                                        </div>
                                        <!-- Logo 图标 -->
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-secondary" role="alert">
                                暂无文章。
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团动态</p>
                <?php
                $articlesData = article::articles([
                    'limit' => 4,
                    'offset' => 0,
                    'sort' => 'newest',
                    "category" => "club",
                ]); ?>
                <div class="row">
                    <?php if (!empty($articlesData['articles']) && is_array($articlesData['articles'])): ?>
                        <?php foreach ($articlesData['articles'] as $articleItem):
                            $Item = article::extendContent($articleItem);
                        ?>
                            <div class="col-lg-6 mb-4 liquid-glass">
                                <div class="card h-100 glass-card shadow-sm" onclick="location.href='/article/<?= htmlspecialchars($articleItem['id']) ?>'">
                                    <!-- 封面图容器 -->
                                    <div class="card-img-top position-relative overflow-hidden rounded-top">
                                        <img class="hover-img w-100" src="<?= $Item['content']['cover'] ?: "/static/image/tool/zbsygate.jpg" ?>" alt="<?= htmlspecialchars($Item['name']) ?>" style="height: 200px; object-fit: cover;">
                                        <!-- 文字覆盖层 -->
                                        <div class="club-overlay d-flex flex-column justify-content-end p-3 text-white position-absolute top-0 start-0 w-100 h-100">
                                            <h4 class="mb-1 text-shadow">
                                                <?= htmlspecialchars($Item['title']) ?>
                                                <?php if (!empty($articleItem['category'])): ?>
                                                    <span class="badge bg-secondary float-end"><?= article::typeEtC(htmlspecialchars($articleItem['category'])) ?></span>
                                                <?php endif; ?>
                                            </h4>
                                            <div class="d-flex justify-content-between align-items-center mt-auto small">
                                                <span>
                                                    <?= user::queryUserNick($articleItem['author_id'] ?? '匿名') ?>
                                                </span>
                                                <span><?= date('Y-m-d H:i', ($articleItem['created_at'] ?? time())) ?></span>
                                            </div>
                                        </div>
                                        <!-- Logo 图标 -->
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-secondary" role="alert">
                                暂无文章。
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
view::foot();
