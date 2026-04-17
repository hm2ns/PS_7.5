<?php
$articleId = htmlspecialchars(addslashes($GLOBALS['PATH_VAR']['articleid'] ?? ''));

// 简单的ID验证
if (empty($articleId) || !empty($GLOBALS['PATH_VAR']['*'])) {
    view::B404();
    exit;
}

// 获取当前用户信息
$currentUserId = user::read()['name'] ?? 'anonymous';
$isSuperuser = user::is_superuser();

// 获取文章详情
$articleDetail = article::getarticle($articleId);
$articleDetail = article::extendContent($articleDetail);

// 检查文章是否存在
if (empty($articleDetail) || !isset($articleDetail['id']) || $articleDetail['id'] !== $articleId) {
    view::B404();
    exit;
}

// 判断当前用户是否为文章作者或管理员
$isAuthorOrAdmin = ($currentUserId === (str_replace('^NMD^', '', $articleDetail['author_id']) ?? 'anonymous')) || $isSuperuser;

$whiteList = [
    "20241354",
    "20241945"
];

if ($_GET['newcomment'] && $_POST['content']) {
    $text = trim($_POST['content']);
    if (count($articleDetail['comments']) > 100) {
        die(json_encode([
            "message" => "评论区已满 QwQ"
        ]));
    }
    if (strlen($text) <= 0) {
        die(json_encode([
            "message" => "评论内容不能为空"
        ]));
    }
    if (mb_strlen($text) > 300) {
        die(json_encode([
            "message" => "评论内容过长"
        ]));
    }
    $text = str_replace("\r\n", "\n", $text);
    $text = htmlspecialchars($text);
    $res = article::addComment(
        $articleId,
        [
            "content" => $text,
            "user_id" => $currentUserId,
            "reply_to" => $_POST['reply_to'] ?? null
        ]
    );
    if ($res && !$isAuthorOrAdmin)
        notification::createNotification($articleDetail['author_id'], [
            "type" => "comment",
            "message" =>
            json_encode([
                "content" => "用户" . user::queryUserNick($currentUserId, 1, 0) . "在文章" . $articleDetail['title'] . "中评论了:\n" . mb_substr($text, 0, 10) . "...",
                "title" => "新评论提醒",
                "related_id" => $articleId,
            ])
        ]);
    die(json_encode($res));
}
if ($_GET['allcomments'] == 1) {
    $comments = $articleDetail['comments'];
    foreach ($comments as $k => $v) {
        $canDeleteComment = ($currentUserId === ($comment['user_id'] ?? 'anonymous')) || $isAuthorOrAdmin;
        $v['can_delete'] = $canDeleteComment;
        $v['user_id'] = "@" . user::queryUserNick($v['user_id'], 1, 1);
        if ($v['reply_to']) {
            $v['reply_to_user'] = ($comments[$v['reply_to']]['user_id']);
        }
        unset($comments[$k]);
        $comments[$v['id']] = $v;
    }
    $comments = array_values($comments);
    die(json_encode([
        "comments" => $comments
    ], JSON_PRETTY_PRINT));
}
if ($_GET['delcom']) {
    $cid = addslashes($_GET['delcom']);
    $comment = array_filter($articleDetail['comments'], function ($v) use ($cid) {
        return $v['id'] != $cid;
    });
    $canDeleteComment = ($currentUserId === ($comment['user_id'] ?? 'anonymous')) || $isAuthorOrAdmin;
    if ($canDeleteComment) {
        $res = article::deleteComment($articleId, $cid);
        die(json_encode($res));
    } else {
        die(json_encode([
            "message" => "无权限删除此评论"
        ]));
    }
}
unset($articleDetail['comments']);
// 渲染页面头部，标题使用文章标题
view::header(htmlspecialchars($articleDetail['title']), 1);
?>

<div class="hover">
    <img src='<?= htmlspecialchars($articleDetail['content']['cover']) ?>' alt='<?= htmlspecialchars($articleDetail['title']) ?> 封面图' />
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-lg-8 offset-lg-2 grid-margin">
            <div class="d-flex justify-content-between flex-wrap">
                <div class="d-flex align-items-end flex-wrap">
                    <div class="me-md-3 me-xl-5">
                        <h2><?= htmlspecialchars($articleDetail['title']) ?></h2>
                        <p class="mb-md-0">文章详情</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8 offset-lg-2"> <!-- 主内容区域居中并限制宽度 -->
            <!-- 文章元信息卡片 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-body pt-2 pb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center" style="font-weight: 300;font-size:17px">
                        <div class="d-flex gap-2 align-items-center">
                            <div>
                                <img style="height: 45px;width:45px;border-radius:50%" class="mt-1" src="<?=user::uhead(user::queryUserAdmin($articleDetail['author_id']))?>">
                            </div>
                            <div>
                                <p class="text-muted small m-0 py-1">作者</p>
                                <?= ($articleDetail['author_id'] ? user::queryUserNick($articleDetail['author_id'], 1, 1) : '匿名') ?>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <?php if (!empty($articleDetail['category'])): ?>
                                <div>
                                    <p class="text-muted m-0 py-1">分类</p>
                                    <?= htmlspecialchars(article::typeEtC($articleDetail['category'])) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <p class="text-muted m-0 py-1">发布时间</p>
                                <?= date('Y-m-d H:i:s', ($articleDetail['created_at'] ?: time())) ?>
                            </div>
                            <?php if (!empty($articleDetail['updated_at']) && $articleDetail['updated_at'] != $articleDetail['created_at']): ?>
                                <div>
                                    <p class="text-muted m-0 py-1">最后更新</p>
                                    <?= date('Y-m-d H:i:s', ($articleDetail['updated_at'])) ?>
                                </div>
                            <?php endif; ?>
                            <!-- 编辑文章按钮 (仅作者和管理员可见) -->
                            <?php if ($isAuthorOrAdmin): ?>
                                <div class="">
                                    <p class="text-muted m-0 py-1">操作</p>
                                    <a class="text-purple" href="/article/<?= $articleId ?>/edit">编辑</a>
                                </div>
                            <?php endif; ?>

                        </div>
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
                        <span class="float-end mt-2 me-2"><?= club::statusHTML($club['status']) ?></span>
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
                    if (in_array($articleDetail['author_id'], $whiteList) || $articleDetail['category'] == "system") {
                        //view::jsMdLt_GetOnly('articleContent');
                    }
                    view::jsMdLt_GetOnly('articleContent');
                    ?>
                </div>
            </div>

            <!-- 评论区域 -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">评论</h5>
                </div>
                <div class="card-body">
                    <!-- 评论列表 -->
                    <div id="commentList"></div>
                    <!-- 发表评论表单 -->
                    <div class="mt-4">
                        <h6>发表评论</h6>
                        <div class="card-description" id="rpcommentPreview">

                        </div>
                        <form id="commentForm" class="needs-validation" novalidate>
                            <input type="hidden" name="article_id" value="<?= htmlspecialchars($articleId) ?>">
                            <input type="hidden" name="reply_to" id="reply_to" value="">
                            <div class="mb-3">
                                <textarea class="form-control" name="content" id="commentContent" rows="3" placeholder="写下你的评论..." required maxlength="200"></textarea>
                                <div class="invalid-feedback">
                                    评论内容不能为空。
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">提交评论</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('commentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const form = e.target;
        if (!form.checkValidity()) {
            form.classList.add('was-validated');
            return;
        }

        const formData = new FormData(form);
        const content = formData.get('content').trim();
        if (content === '') {
            return;
        }

        fetch('?newcomment=1', { // 请将 '/api/comment' 替换为您的实际API端点
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.message === '评论已添加') {
                    // 评论成功，清空表单并刷新评论列表
                    form.reset();
                    form.classList.remove('was-validated');
                    document.getElementById('reply_to').value = ''; // 清空回复目标
                    loadComments(); // 重新加载评论
                    ShowMessage('评论发表成功！', '成功', 'check', '', 1);
                } else {
                    ShowMessage('评论发表失败：' + (data.message || '未知错误'), '错误', 'alert-circle', '', 1);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                ShowMessage('网络错误，请稍后重试。', '错误', 'wifi-off', '', 1);
            });
    });

    // 回复评论
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('reply-btn')) {
            const replyToId = e.target.getAttribute('data-reply-to');
            let replyToUser = e.target.getAttribute('data-reply-user');
            //删除<>之间的部分
            replyToUser = replyToUser.replace(/<.*?>/g, '');
            const commentTextarea = document.getElementById('commentContent');

            // 设置回复目标ID
            document.getElementById('reply_to').value = replyToId;
            document.getElementById('rpcommentPreview').innerHTML = `
            回复：<b>${replyToUser}</b>:<a class='cancelRp float-end'>取消回复</a>
            `;
            commentTextarea.focus();

            // 滚动到评论框
            commentTextarea.scrollIntoView({
                behavior: 'smooth'
            });
        }
        if (e.target.classList.contains('cancelRp')) {
            const commentTextarea = document.getElementById('commentContent');
            document.getElementById('reply_to').value = '';
            document.getElementById('rpcommentPreview').innerHTML = '';
            commentTextarea.focus();
        }
        if (e.target.classList.contains('delete-btn')) {
            const commentId = e.target.getAttribute('data-comment-id');
            if (confirm('确定要删除这条评论吗？')) {
                fetch('?delcom=' + encodeURIComponent(commentId), {
                        method: 'GET'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.message === '评论已删除') {
                            // 删除成功，刷新评论列表
                            loadComments();
                            ShowMessage('评论已删除。', '成功', 'trash-can', '', 1);
                        } else {
                            ShowMessage('删除失败：' + (data.message || '未知错误'), '错误', 'alert-circle', '', 1);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        ShowMessage('网络错误，请稍后重试。', '错误', 'wifi-off', '', 1);
                    });
            }
        }
    });

    // 加载评论列表的函数
    function loadComments() {
        fetch("?allcomments=1") // 请将 '/api/comments/{id}' 替换为您的实际获取评论列表的API端点
            .then(response => response.json())
            .then(data => {
                const commentsContainer = document.getElementById("commentList"); // 定位到评论列表容器
                if (Array.isArray(data.comments)) {
                    let html = '';
                    if (data.comments.length > 0) {
                        data.comments.forEach(comment => {
                            const canDelete = comment.can_delete;
                            const deleteBtnHtml = canDelete ? '<button class="btn btn-sm btn-outline-danger delete-btn" data-comment-id="' + comment.id + '">删除</button>' : '';
                            const replyToHtml = comment.reply_to ? '<span class="text-muted small">回复 ' + (comment.reply_to_user || '某用户') + '</span>' : '';

                            html += '<div class="mb-4 pb-3 border-bottom comment-item" data-comment-id="' + comment.id + '">' +
                                '<div class="d-flex justify-content-between align-items-start">' +
                                '<div>' +
                                '<strong>' + (comment.user_id || '匿名用户') + '</strong> ' + replyToHtml +
                                '</div>' +
                                '<div class="d-flex align-items-center">' +
                                '<small class="text-muted me-2">' + new Date(comment.created_at * 1000).toLocaleString() + '</small>' +
                                '<button class="btn btn-sm btn-outline-secondary me-2 reply-btn" data-reply-to="' + comment.id + '" data-reply-user="' + (comment.user_id || '匿名用户') + '">回复</button>' +
                                deleteBtnHtml +
                                '</div>' +
                                '</div>' +
                                '<div class="mt-2 comment-content">' + comment.content.replace(/\\n/g, '<br>') + '</div>' +
                                '</div>';
                        });
                    } else {
                        html = '<p class="text-muted">暂无评论，快来抢沙发吧！</p>';
                    }
                    commentsContainer.innerHTML = html;
                }
            })
            .catch(error => {
                console.error('Error loading comments:', error);
            });
    }

    loadComments();
</script>
<?php
// 渲染页面尾部
view::foot();
?>