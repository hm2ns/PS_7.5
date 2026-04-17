<?php
$articleId = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['articleid'] ?? ''));

// 简单的ID验证
if (empty($articleId) || !empty($GLOBALS['PATH_VAR']['*'])) {
    view::B404();
    exit;
}

// 获取当前用户信息
$currentUserId = '';
$isSuperuser = false;

// 获取文章详情
$articleDetail = article::getarticle($articleId);
$articleDetail = article::extendContent($articleDetail);

// 检查文章是否存在
if (empty($articleDetail) || !isset($articleDetail['id']) || $articleDetail['id'] !== $articleId) {
    view::B404();
    exit;
}

// 判断当前用户是否为文章作者或管理员
$isAuthorOrAdmin = false;

unset($articleDetail['comments']);
// 渲染页面头部，标题使用文章标题
view::header(htmlspecialchars($articleDetail['title'])."-游客视角-", 2);
?>

<div class="hover">
    <img src='<?= htmlspecialchars($articleDetail['content']['cover']) ?>' alt='<?= htmlspecialchars($articleDetail['title']) ?> 封面图' />
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-8 grid-margin offset-lg-2">
            <div class="d-flex justify-content-between flex-wrap">
                <div class="d-flex align-items-end flex-wrap">
                    <div class="me-md-3 me-xl-5">
                        <h2><?= htmlspecialchars($articleDetail['title']) ?></h2>
                        <p class="mb-md-0">文章详情</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-8 offset-lg-2"> <!-- 主内容区域居中并限制宽度 -->
            <!-- 文章元信息卡片 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-3 text-muted small">
                        <?php if (!empty($articleDetail['category'])): ?>
                            <div>
                                <i class="mdi mdi-tag"></i> 分类: <?= htmlspecialchars(article::typeEtC($articleDetail['category'])) ?>
                            </div>
                        <?php endif; ?>
                        <div>
                            <i class="mdi mdi-account"></i> 作者: <?= ($articleDetail['author_id'] ? user::queryUserNick($articleDetail['author_id'], 1, 0) : '匿名') ?>
                        </div>
                        <div>
                            <i class="mdi mdi-calendar"></i> 发布时间: <?= date('Y-m-d H:i:s', ($articleDetail['created_at'] ?: time())) ?>
                        </div>
                        <?php if (!empty($articleDetail['updated_at']) && $articleDetail['updated_at'] != $articleDetail['created_at']): ?>
                            <div>
                                <i class="mdi mdi-update"></i> 最后更新: <?= date('Y-m-d H:i:s', ($articleDetail['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php
            if ($articleDetail['category'] == "club" && !empty($articleDetail['clubid'])) {
                $clubid = $articleDetail['clubid'];
                $club = club::getInfo($clubid);
                $clubName = $club['name'];
                $clubLink = "/club/" . $clubid . "/info";
            ?>
                <div class="card mb-4 shadow-sm">
                    <div class="p-1" onclick="location.href='<?= $clubLink ?>'" style="cursor: pointer;background:linear-gradient(rgba(255, 255, 255, 0.5), rgba(255, 255, 255, 0.5)), url('<?= $club['cover'] ?>');background-size: cover;background-position: center;background-opacity: 0.5;">
                        <img style="height:40px;width:40px" class="rounded-circle ms-2 me-2" src="<?= $club['logo'] ?>" alt="<?= $clubName ?> 封面图">
                        <span style="font-size: larger;font-weight:500;margin:0 auto"><?= $club['name'] ?></span>
                        <span>
                            <?= club::viewsHTML($club['views']) ?>
                            <span></span>
                            <?= club::RatingHTML($club['points']) ?>
                        </span>
                        <span class="float-end mt-2 me-2"><?=club::statusHTML($club['status'])?></span>
                    </div>
                </div>
            <?php
            }
            ?>

            <!-- 文章正文 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <!-- 使用 jsMdLt 将Markdown内容渲染为HTML -->
                    <div id="articleContent"><?= htmlspecialchars($articleDetail['content']['text']) ?></div>
                    <?php
                    view::jsMdLt_GetOnly('articleContent');
                    ?>
                </div>
            </div>

            <!-- 评论区域 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">登录后查看评论</h5>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 渲染页面尾部
view::foot();
?>