<?php
// 广场页 - 文章列表 (卡片形式)
// 假设分页参数从GET获取
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = isset($_GET['page']) ? max(10, intval($_GET['limit'])) : 10; // 每页10篇文章
$offset = ($page - 1) * $limit;

$alltypes = article::$types;

$cate = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['category'] ?? ''));
if ($cate) {
    if (!isset($alltypes[$cate])) {
        $cate = null;
    }
}

// 获取文章列表，按最新排序
$articlesData = article::articles([
    'limit' => $limit,
    'offset' => $offset,
    'sort' => 'newest',
    "category" => $cate ?? null,
    "clubid" => $_GET['clubid'] ?? null,
    "acid" => $_GET['acid'] ?? null,
]);

$totalCount = $articlesData['pagination']['total_count']; // 需根据实际返回结构调整
$totalPages = ceil($totalCount / $limit);

// 渲染页面头部
view::header('广场', 1); // 1 表示只显示图标导航栏
?>

<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>广场</h2>
                    <p class="mb-md-0">文章列表</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-primary mt-2 mt-xl-0" href="/article/new/new">发布</a>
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
                    foreach ($alltypes as $key => $value) {
                        echo '<li class="nav-item">';
                        echo '<a class="nav-link pb-2' . ($cate == $key ? ' active' : '') . '" id="' . $key . '-tab" href="/com/' . $key . '">' . $value . '</a>';
                        echo '</li>';
                    }
                    ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php if (!empty($articlesData['articles']) && is_array($articlesData['articles'])): ?>
        <?php foreach ($articlesData['articles'] as $articleItem):
            $Item = article::extendContent($articleItem);
        ?>
            <div class="col-md-6 col-lg-4 mb-4 liquid-glass">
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
            <div class="alert alert-info" role="alert">
                暂无文章。
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- 分页导航 -->
<?php if ($totalPages > 1): ?>
    <div class="row">
        <div class="col-12">
            <?php
            // 生成分页导航
            $baseUrl = '/com'; // 请根据实际路由调整
            view::pageCutNav($page, $totalPages, $baseUrl);
            ?>
        </div>
    </div>
<?php endif; ?>


<?php
// 渲染页面尾部
view::foot();
?>
<style>
    .card-img-top {
        height: 200px;
        object-fit: cover;
    }
</style>