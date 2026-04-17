<?php
// 文件: /article/[articleid|new]/edit
// 用途: 文章编辑或新建页面

$articleId = $GLOBALS['PATH_VAR']['articleid'] ?? null;

// 判断是否为新建文章
$isCreatingNew = ($articleId === 'new');

if (!$isCreatingNew) {
    // 验证ID（仅当不是新建时）
    if (empty($articleId) || !is_string($articleId) || !empty($GLOBALS['PATH_VAR']['*'])) {
        view::B404();
        exit;
    }
    $articleId = urlencode($articleId);
}

// 获取当前用户
$currentUserId = user::read()['name'] ?? 'anonymous';
$isSuperuser = user::is_superuser();
$articleDetail['author_id'] = str_replace('^NMD^', '', $articleDetail['author_id']);

if ($isCreatingNew) {
    // 新建文章的默认数据
    $articleDetail = [
        "title" => "",
        "content" => "",
        "author_id" => $currentUserId,
        "category" => "wall",
    ];
    $articleDetail = article::extendContent($articleDetail);
} else {
    // 编辑已有文章
    $articleDetail = article::getarticle($articleId);
    $articleDetail = article::extendContent($articleDetail);

    // 检查文章是否存在
    if (empty($articleDetail) || !isset($articleDetail['id']) || $articleDetail['id'] !== $articleId) {
        view::B404();
        exit;
    }

    // 检查权限：只有作者或管理员可以编辑
    $isAuthorOrAdmin = ($currentUserId === ($articleDetail['author_id'] ?? 'anonymous')) || $isSuperuser;
    if (!$isAuthorOrAdmin) {
        view::B403();
        exit;
    }
}

// 处理删除请求（仅编辑时有效）
if (!$isCreatingNew && ($_GET['del'] ?? null) == 1) {
    if ($_GET['key'] != TempToken("Art***&&")) {
        view::alert("TOKEN已失效！", "danger");
    } else {
        article::deletearticle($articleId);
        view::alert("删除成功", "success");
        view::B404();
        exit;
    }

}

// 处理表单提交 (POST请求)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $contentText = trim($_POST['content_text'] ?? '');
    $category = trim($_POST['category'] ?? '');
    // 获取并清理封面图 URL
    $cover = trim($_POST['cover'] ?? '');

    // 如果提供了封面图，则进行严格校验
    if (!empty($cover)) {
        // 1. 解析 URL
        $parsed = parse_url($cover);

        // 2. 必须有 scheme 且为 https
        if (!isset($parsed['scheme']) || strtolower($parsed['scheme']) !== 'https') {
            view::alert('封面图 URL 必须使用 HTTPS 协议', 'danger');
            $cover = ''; // 清空非法输入
        }
        // 3. 必须有 host
        elseif (!isset($parsed['host'])) {
            view::alert('封面图 URL 格式无效', 'danger');
            $cover = '';
        }
        // 4. 检查域名是否匹配白名单（支持子域名）
        else {
            $host = strtolower($parsed['host']);
            $allowed = false;

            // 允许的主域名列表
            $allowedDomains = ['zsvstudio.top', 'cookie987.top', 'zbsyzx.cn'];

            foreach ($allowedDomains as $domain) {
                // 精确匹配 或 子域名匹配（如 a.zsvstudio.top）
                if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) {
                    $allowed = true;
                    break;
                }
            }

            if (!$allowed) {
                view::alert('封面图仅允许来自 *.zsvstudio.top 或 *.cookie987.top 域名', 'danger');
                $cover = '';
            }
        }
    }

    $cover = $cover ?: $GLOBALS['DEFAULT_COVER'];

    // 保留用户输入
    $articleDetail['title'] = $title;
    $articleDetail['content']['text'] = $contentText;
    $articleDetail['content']['cover'] = $cover;
    $articleDetail['category'] = $category;

    if ($category === 'system' && !$isSuperuser) {
        view::alert('您没有权限发布系统文章！', 'danger');
        $category = 'general';
    }

    if (empty($title)) {
        view::alert('文章标题不能为空', 'danger');
    } elseif (empty($contentText)) {
        view::alert('文章内容不能为空', 'danger');
    } else {
        // 构建通用参数
        $author = $isCreatingNew ? $currentUserId : $articleDetail['author_id'];
        $updateArgs = [
            'title' => $title,
            'content' => [
                'text' => $contentText,
                'cover' => $_POST['cover'] ?? ($articleDetail['content']['cover'] ?? '')
            ],
            'category' => $category,
            'author_id' => ($_POST['anyo'] == "yes") ? ("^NMD^" . $author) : $author,
        ];
        $nextStp = true;

        if ($category == "club" && $_POST['clubid']) {
            $clubid = $_POST['clubid'];
            if (clubMixedData::AuthCheck($clubid, "article", user::read()['name'])) {
                $updateArgs['clubid'] = $clubid;
            } else {
                view::alert('您没有权限发布此社团文章！', 'danger');
                $nextStp = false;
            }
        } elseif ($category == "activity" && $_POST['acid']) {
            $nextStp = false;
            view::alert("活动文章暂不支持发布！", "danger");
        }

        if ($nextStp) {
            if ($isCreatingNew) {
                // 新建文章
                $result = article::newarticle($updateArgs);
                $success = isset($result['message']) && strpos($result['message'], '成功') !== false;
                $redirectId = $result['id'] ?? null;
            } else {
                // 更新文章
                $result = article::updatearticle($articleId, $updateArgs);
                $success = isset($result['message']) && strpos($result['message'], '成功') !== false;
                $redirectId = $articleId;
            }

            if ($success && $redirectId) {
                view::addMessage('文章保存成功！', '成功', 'check', '/article/' . urlencode($redirectId), 1);
                header('Location: /article/' . urlencode($redirectId));
                exit;
            } else {
                $errorMessage = $result['message'] ?? $result['error'] ?? '未知错误导致操作失败';
                view::alert('操作失败：' . htmlspecialchars($errorMessage), 'danger');
            }
        }
    }
}

// 页面标题和头部
$pageTitle = $isCreatingNew ? '发布文章' : ('编辑文章 - ' . htmlspecialchars($articleDetail['title']));
view::header($pageTitle, 1);
?>

<div class="hover">
    <img src='<?= htmlspecialchars($articleDetail['content']['cover']) ?>' alt='<?= htmlspecialchars($articleDetail['title']) ?> 封面图' />
</div>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-12 grid-margin">
            <div class="d-flex justify-content-between flex-wrap">
                <div class="d-flex align-items-end flex-wrap">
                    <div class="me-md-3 me-xl-5">
                        <h2><?= $isCreatingNew ? '发布文章' : '编辑文章' ?></h2>
                        <p class="mb-md-0">
                            <?= $isCreatingNew ? '发布新文章' : '修改文章《' . htmlspecialchars($articleDetail['title']) . '》' ?>
                        </p>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-end flex-wrap">
                    <?php if (!$isCreatingNew): ?>
                        <a class="btn btn-danger btn-sm me-2 mt-2 mt-xl-0" onclick="confirmDel()">删除</a>
                    <?php endif; ?>
                    <button onclick="document.getElementById('editArticleForm').submit()" class="btn btn-primary me-2 mt-2 mt-xl-0">保存</button>
                    <a class="btn btn-secondary mt-2 mt-xl-0" href="<?= $isCreatingNew ? '/com' : '/article/' . htmlspecialchars($articleId) ?>">
                        取消并返回
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-10 offset-lg-1">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" class="needs-validation" novalidate id="editArticleForm">
                        <div class="row">
                            <div class="col-xl-4 p-2" id="basicSet">
                                <div class="mb-3">
                                    <label for="articleTitle" class="form-label">文章标题 <span class="text-danger">*</span> <?= user::is_superuser() ? $articleDetail['author_id'] : "" ?></label>
                                    <input type="text" class="form-control" id="articleTitle" name="title" value="<?= htmlspecialchars($articleDetail['title']) ?>" required>
                                    <div class="invalid-feedback">请输入文章标题</div>
                                </div>
                                <?php if ($isCreatingNew) { ?>
                                    <div class="mb-3  form-switch">
                                        <input class="form-check-input" type="checkbox" id="anyoSw" name="anyo" value="yes" <?= strpos($articleDetail['author_id'], '^NMD^') !== false ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="anyoSw"> 匿名</label>
                                    </div>
                                <?php } ?>
                                <div class="mb-3">
                                    <label for="articleCategory" class="form-label">文章分类</label>
                                    <select class="form-select" id="articleCategory" name="category" id="articleCategory">
                                        <?php
                                        $categories = article::$types;
                                        foreach ($categories as $catValue => $catLabel):
                                            if ($catValue === 'system' && !$isSuperuser) continue;
                                        ?>
                                            <option value="<?= htmlspecialchars($catValue) ?>" <?= ($articleDetail['category'] ?? '') === $catValue ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($catLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">请选择文章的分类。</div>
                                </div>

                                <div class="mb-3">
                                    <label for="articleCover" class="form-label">封面图URL (可选)</label>
                                    <input type="text" class="form-control" id="articleCover" name="cover"
                                        placeholder="https://example.com/image.jpg"
                                        value="<?= htmlspecialchars($articleDetail['content']['cover'] ?? '') ?>">
                                    <div class="form-text">请输入图片的完整URL地址。</div>
                                </div>
                                <div class="mb-3" id="articleClubCon">
                                    <label for="articleClub" class="form-label">关联社团</label>
                                    <select class="form-select" id="articleClub" name="clubid">
                                        <option value="">无</option>
                                    </select>
                                    <div class="form-text">请选择关联的社团。</div>
                                </div>
                                <div class="mb-3" id="articleActivityCon">
                                    <label for="articleClub" class="form-label">关联活动</label>
                                    <select class="form-select" id="articleActivity" name="acid">
                                        <option value="">无</option>
                                    </select>
                                    <div class="form-text">请选择关联的活动。</div>
                                </div>

                            </div>
                            <div class="col-xl-8 p-2">
                                <div class="mb-3">
                                    <label for="articleContent" class="form-label">文章正文 <span class="text-danger">*</span></label>
                                    <?php
                                    $editorId = view::aceeditor($articleDetail['content']['text'] ?? '', 'markdown', 0, 'content_text');
                                    echo "<script>$('#codeEditor$editorId')[0].style.minHeight=(document.getElementById('basicSet').offsetHeight-200)+\"px\"</script>"
                                    ?>
                                    <div class="form-text">支持Markdown语法。</div>
                                    <div class="invalid-feedback">请输入文章内容</div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                form.classList.add('was-validated')
            }, false)
        })
    })()

    function confirmDel() {
        if (confirm("确定要删除吗？文章删除后将无法恢复！")) {
            location.href = "?del=1&key=<?=TempToken("Art***&&")?>";
        }
    }

    nowBindClub = `<?= $articleDetail['clubid'] ?? 'null' ?>`;
    nowBindAcid = `<?= $articleDetail['acid'] ?? 'null' ?>`;

    function updateBind() {
        let cate = document.getElementById("articleCategory").value;
        let clubCon = document.getElementById("articleClubCon");
        let activityCon = document.getElementById("articleActivityCon");

        switch (cate) {
            case "club":
                fetch("/api/clubAuth/article")
                    .then(res => res.json())
                    .then(data => {
                        let clubSelect = document.getElementById("articleClub");
                        clubSelect.innerHTML = "<option value=''>无</option>";
                        let SelFlag = false;
                        for (let i = 0; i < data.length; i++) {
                            let option = document.createElement("option");
                            option.value = data[i].clubid;
                            option.text = data[i].name;
                            if (data[i].clubid == nowBindClub) {
                                option.selected = true;
                                SelFlag = true;
                            }
                            clubSelect.appendChild(option);
                        }
                        if (!SelFlag) {
                            clubSelect.selectedIndex = 0;
                        } else {
                            //去除“无”
                            clubSelect.remove(0);
                        }
                    })
                    .catch(err => {
                        console.error(err);
                    });
                clubCon.style.display = "block";
                activityCon.style.display = "none";
                break;
            case "activity":
                //PASS
                clubCon.style.display = "none";
                activityCon.style.display = "block";
                break;
            default:
                clubCon.style.display = "none";
                activityCon.style.display = "none";
        }
    }
    document.addEventListener("DOMContentLoaded", function() {
        updateBind();
        document.getElementById("articleCategory").addEventListener("change", updateBind);
    });
</script>

<?php
view::foot();
?>