<?php
$activityId = $GLOBALS['PATH_VAR']['activityid'] ?? null;
$isCreatingNew = ($activityId === 'new');

if (!$isCreatingNew) {
    if (empty($activityId) || !is_string($activityId) || !empty($GLOBALS['PATH_VAR']['*'])) {
        view::B404();
        exit;
    }
    $activityId = urlencode($activityId);
}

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

// 初始化活动数据
if ($isCreatingNew) {
    $activityDetail = [
        'name' => '',
        'description' => '',
        'clubs' => [],
        'tags' => [],
        'location' => 0,
        'type' => 0,
        'acttime' => time(),
        'endtime' => time() + 3600,
        'cover' => '',
        'logo' => '',
        'members' => [$currentUserId],
        'admins' => [$currentUserId],
        'creator' => $currentUserId,
        'status' => 0,
    ];
} else {
    $activityDetail = activity::getInfo($activityId);
    if (!$activityDetail) {
        view::B404();
        exit;
    }

    // 编辑时额外权限校验：用户必须是创建者、superuser，或活动关联社团的管理员
    $canEdit = false;
    if ($isSuperuser) {
        $canEdit = true;
    } elseif ($currentUserId === ($activityDetail['creator'] ?? '')) {
        $canEdit = true;
    } else {
        // 检查是否为活动所关联社团的管理员
        foreach ($activityDetail['clubs'] ?? [] as $clubid) {
            if (isset($userClubs[$clubid])) {
                $canEdit = true;
                break;
            }
        }
    }

    if (!$canEdit) {
        view::B403();
        exit;
    }
}
// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $cover = trim($_POST['cover'] ?? '');
    //$logo = trim($_POST['logo'] ?? '');
    $location = intval($_POST['location'] ?? 0);
    $type = $isSuperuser ? (intval($_POST['type'] ?? 0)) : 0;
    $acttime = strtotime($_POST['acttime'] ?? '');
    $endtime = strtotime($_POST['endtime'] ?? '');
    $tags = array_filter(array_map('trim', explode(',', $_POST['tags'] ?? '')));
    $inputClubs = array_filter(array_map('trim', explode(',', $_POST['clubs'] ?? '')));
    $inputAdmins = array_filter(array_map('trim', explode(',', $_POST['admins'] ?? '')));
    $status = intval($_POST['status'] ?? 0);

    // 校验社团权限：只能选择 userClubs 中的社团
    $validClubs = array_intersect($inputClubs, $userClubIds);

    if ($isCreatingNew && empty($validClubs)) {
        view::alert('必须选择至少一个你有管理权限的社团', 'danger');
    } elseif (empty($name)) {
        view::alert('活动名称不能为空', 'danger');
    } elseif ($acttime <= 0 || $endtime <= 0) {
        view::alert('时间格式无效', 'danger');
    } elseif ($endtime <= $acttime) {
        view::alert('结束时间必须晚于开始时间', 'danger');
    } else {
        $payload = [
            'name' => $name,
            'description' => $description,
            'tags' => $tags,
            'location' => $location,
            'type' => $type,
            'acttime' => $acttime,
            'endtime' => $endtime,
            'clubs' => $validClubs,
            'admins' => $inputAdmins,
            'members' => $inputAdmins,
            'status' => $status,
        ];
        if (!empty($cover)) $payload['cover'] = $cover;
        //if (!empty($logo)) $payload['logo'] = $logo;
        activity::empcfg();
        if ($isCreatingNew) {
            $payload['creator'] = $currentUserId;
            $result = POST("activity", $payload);
            if ($result['status'] === 'success') {
                $newId = $result['data']['activityid'];
                header("Location: /activity/" . urlencode($newId));
                exit;
            } else {
                view::alert($result['message'] ?? '创建失败', 'danger');
            }
        } else {
            $result = POST("activity/$activityId/update", $payload);
            if ($result['status'] === 'success') {
                header("Location: /activity/" . urlencode($activityId));
                exit;
            } else {
                view::alert($result['message'] ?? '更新失败', 'danger');
            }
        }

        // 保留输入
        $activityDetail['name'] = $name;
        $activityDetail['description'] = $description;
        $activityDetail['tags'] = $tags;
        $activityDetail['clubs'] = $validClubs;
        $activityDetail['location'] = $location;
        $activityDetail['type'] = $type;
        $activityDetail['acttime'] = $acttime;
        $activityDetail['endtime'] = $endtime;
        $activityDetail['cover'] = $cover;
        //$activityDetail['logo'] = $logo;
    }
}

$pageTitle = $isCreatingNew ? '创建活动' : ('编辑活动 - ' . htmlspecialchars($activityDetail['name']));
view::header($pageTitle, 1);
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
                        <h2><?= $isCreatingNew ? '创建活动' : '编辑活动' ?></h2>
                        <p class="mb-md-0">
                            <?= $isCreatingNew ? '发布新活动' : '修改活动《' . htmlspecialchars($activityDetail['name']) . '》' ?>
                        </p>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-end flex-wrap">
                    <button class="btn btn-primary me-2 mt-2 mt-xl-0"
                        onclick="document.getElementById('editForm').submit()">保存</button>
                    <a class="btn btn-secondary mt-2 mt-xl-0"
                        href="<?= $isCreatingNew ? '/activity_drafts' : ('/activity/' . urlencode($activityId)) ?>">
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
                    <form method="POST" class="needs-validation" novalidate id="editForm">
                        <div class="row">
                            <div class="col-xl-8 p-2">
                                <div class="mb-3">
                                    <label class="form-label">活动名称 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name"
                                        value="<?= htmlspecialchars($activityDetail['name']) ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label">开始时间 <span class="text-danger">*</span></label>
                                        <input type="datetime-local" class="form-control" name="acttime"
                                            value="<?= date('Y-m-d\TH:i', $activityDetail['acttime'] ?? time()) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">结束时间 <span class="text-danger">*</span></label>
                                        <input type="datetime-local" class="form-control" name="endtime"
                                            value="<?= date('Y-m-d\TH:i', $activityDetail['endtime'] ?? (time() + 3600)) ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">活动介绍</label>
                                    <?php
                                    $editorId = view::aceeditor($activityDetail['description'] ?? '', 'markdown', 0, 'description');
                                    echo "<script>$('#codeEditor$editorId')[0].style.minHeight='400px';</script>";
                                    ?>
                                    <div class="form-text">支持Markdown语法。</div>
                                </div>
                            </div>

                            <div class="col-xl-4 p-2">
                                <div class="mb-3">
                                    <label class="form-label">标签（逗号分隔）</label>
                                    <input type="text" class="form-control" name="tags"
                                        placeholder="摄影,分享"
                                        value="<?= implode(',', $activityDetail['tags'] ?? []) ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">封面图URL</label>
                                    <input type="text" class="form-control" name="cover"
                                        value="<?= htmlspecialchars($activityDetail['cover'] ?? '') ?>">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">活动地点</label>
                                    <select class="form-select" name="location">
                                        <option value="0" <?= ($activityDetail['location'] ?? 0) == 0 ? 'selected' : '' ?>>校内</option>
                                        <option value="1" <?= ($activityDetail['location'] ?? 0) == 1 ? 'selected' : '' ?>>校外</option>
                                        <option value="2" <?= ($activityDetail['location'] ?? 0) == 2 ? 'selected' : '' ?>>仅线上</option>
                                    </select>
                                </div>


                                <div class="mb-3">
                                    <label class="form-label">活动状态</label>
                                    <select class="form-select" name="status">
                                        <?php
                                        $samples = [-2 => "已删除", 0 => "未发布（草稿）", 1 => "正常"];
                                        foreach ($samples as $key => $value): ?>
                                            <option value="<?= $key ?>" <?= ($activityDetail['status'] ?? 0) == $key ? 'selected' : '' ?>><?= $value ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <?php if ($isSuperuser): ?>
                                    <div class="mb-3 form-switch">
                                        <input class="form-check-input" type="checkbox" name="type" value="1"
                                            <?= ($activityDetail['type'] ?? 0) == 1 ? 'checked' : '' ?>>
                                        <label class="form-check-label">设为官方活动</label>
                                    </div>
                                <?php endif; ?>


                                <div class="mb-3">
                                    <label class="form-label">关联社团 <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="clubs"
                                        placeholder="club123,club456（逗号分隔）"
                                        value="<?= implode(',', $activityDetail['clubs'] ?? []) ?>" required>
                                    <div class="form-text">
                                        <?php if (!user::is_superuser()) if (!empty($userClubIds)): ?>
                                            你可管理的社团：<?= implode(', ', ($userClubIds)) ?>
                                        <?php else: ?>
                                            你没有可管理的社团，无法创建活动。
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">管理员<span class="text-seconndary"></span></label>
                                    <input type="text" class="form-control" name="admins"
                                        placeholder="以逗号分隔"
                                        value="<?= implode(',', $activityDetail['admins'] ?? []) ?>" required>
                                    <div class="form-text">
                                        填写账号ID（一般为学号），以英文逗号分隔。
                                    </div>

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
        'use strict';
        document.querySelectorAll('.needs-validation').forEach(form => {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script>

<?php view::foot(); ?>