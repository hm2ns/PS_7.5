<?php
view::header('社团基本信息管理');
$pageID = "basic";

$selfCache = queryStuCahe(user::read()['name']);
$clubid = $GLOBALS['PATH_VAR']['clubid'] ?? '';
if (!$clubid) {
    view::alert("社团ID无效");
    view::foot();
    exit();
}

$clubData = club::getInfo($clubid, 0);
if (empty($clubData) || $clubData['status'] == -2) {
    view::alert("社团不存在或已解散");
    $clubData = club::empcfg();
    view::foot();
    exit();
}

$auth = clubMixedData::getAuth($clubid);
$isAdmin = false;
foreach ($selfCache["data"]['clubs'] as $club) {
    if ($club['clubid'] == $clubid && $club['level'] >= $auth[$pageID]) {
        $isAdmin = true;
        break;
    }
}

include includeViewer("clubmanagenav");

if (!$isAdmin && !user::is_superuser()) {
    view::alert("该页面需要" . club::roleHTML($auth[$pageID]) . "级以上权限才能进行此操作");
    view::foot();
    exit();
}

$secPart = clubMixedData::getSecpart($clubid);

if ($clubData['status'] < 0 && !user::is_superuser()) {
    view::alert("当前社团暂时无法更改信息");
} else {
    // 处理状态变更
    if (isset($_GET['confirmJoin']) && $clubData['status'] == 0) {
        $clubData['status'] = 1;
        club::setInfo($clubid, $clubData);
    } elseif (isset($_GET['quitJoin'])) {
        $clubData['status'] = 0;
        club::setInfo($clubid, $clubData);
    }

    // 处理表单提交
    if ($_POST) {
        $post = [
            'name'        => $_POST['name']        ?? '',
            'points'      => $_POST['points']      ?? '',
            'status'      => $_POST['status']      ?? '',
            'cover'       => $_POST['cover']       ?? '',
            'logo'        => $_POST['logo']        ?? '',
            'description' => $_POST['description'] ?? '',
            'members'     => $_POST['members']     ?? '',
            'minister'    => $_POST['minister']    ?? '',
            'admins'      => $_POST['admins']      ?? '',
            'sectitle'    => $_POST['sectitle']    ?? '',
            'seccontent'  => $_POST['seccontent']  ?? '',
        ];

        // 超级用户可修改敏感字段
        if (user::is_superuser()) {
            $clubData['name'] = trim($post['name']);
            $clubData['points'] = (int)$post['points'];
            $clubData['status'] = (int)$post['status'];
            // 处理成员列表
            $members   = array_filter(array_map('trim', explode(',', $post['members'])));
            $minister  = array_filter(array_map('trim', explode(',', $post['minister'])));
            $admins    = array_filter(array_map('trim', explode(',', $post['admins'])));

            $members   = array_values(array_unique($members));
            $minister  = array_values(array_unique($minister));
            $admins    = array_values(array_unique($admins));

            /*$clubData['members']   = array_values(array_unique(array_merge($members, $minister, $admins)));
            $clubData['minister']  = $minister;
            $clubData['admins']    = $admins;
            // 校验函数
            function hasInvalidSeparator(string $str): bool
            {
                return strpos($str, '，') !== false || strpos($str, "\n") !== false || strpos($str, "\r") !== false;
            }

            // 校验
            if (empty($clubData['admins'])) {
                view::alert("社长级管理员不能为空，至少需要一个社长");
            } elseif (hasInvalidSeparator($post['members'])) {
                view::alert("成员列表请使用英文逗号分隔");
            } elseif (hasInvalidSeparator($post['minister'])) {
                view::alert("部长级管理员列表请使用英文逗号分隔");
            } elseif (hasInvalidSeparator($post['admins'])) {
                view::alert("社团级管理员列表请使用英文逗号分隔");
            } else {
                
            }*/
        }

        $clubData['cover'] = trim($post['cover']);
        $clubData['logo'] = trim($post['logo']);
        $clubData['description'] = trim($post['description']);
        club::setInfo($clubid, $clubData);
        view::alert("基本信息保存成功", "success");
        // 更新社团板块
        $secPart['title'] = trim($post['sectitle']);
        $secPart['content'] = trim($post['seccontent']);
        clubMixedData::setSecpart($clubid, $secPart);
    }
}

?>

<form method="post" class="row">
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团封面和图标</p>
                <p class="card-description">
                    建议封面尺寸：<code>1200x200</code>，图标尺寸：<code>200x200</code><br>
                    <a href="https://img.cookie987.top/">图床（图片转链接）</a>
                <div class="mb-3">
                    <label for="">封面图片链接</label>
                    <input type="text" name="cover" value="<?= $clubData['cover'] ?>" class="form-control" placeholder="封面图片链接">
                </div>
                <div class="mb-3">
                    <label for="">图标图片链接</label>
                    <input type="text" name="logo" value="<?= $clubData['logo'] ?>" class="form-control" placeholder="图标图片链接">
                </div>
                <input type="submit" class="btn btn-primary" value="保存所有更改">
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">社团简介</p>
                <p class="card-description">
                    支持使用markdown格式
                    <a href="https://www.word2md.net/zh#google_vignette">转换word文件为markdown</a>
                </p>
                <?php view::aceeditor($clubData['description'], "markdown", 0, "description"); ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 stretch-card mb-4">
        <div class="card">
            <div class="card-body">
                <p class="card-title">第二板块</p>
                <p class="card-description">
                    支持使用Markdown
                </p>
                <div class="mb-3">
                    <input type="text" name="sectitle" value="<?= $secPart['title'] ?>" class="form-control" placeholder="标题">
                </div>
                <?php
                $seceid =  view::aceeditor($secPart['content'], "markdown", 0, "seccontent");
                echo "<script>$('#codeEditor$seceid')[0].style.minHeight='260px'</script>"
                ?>
            </div>
        </div>
    </div>
    <?php
    if (user::is_superuser()) {
    ?>
        <div class="col-md-6 stretch-card mb-4">
            <div class="card">
                <div class="card-body">
                    <p class="card-title">高级信息</p>
                    <div class="input-group">
                        <label class="input-group-text">名称</label>
                        <input type="text" name="name" value="<?= $clubData['name'] ?>" class="form-control" placeholder="社团名称">
                    </div>
                    <div class="input-group mt-2">
                        <label class="input-group-text">评分</label>
                        <input type="text" name="points" value="<?= $clubData['points'] ?>" class="form-control" placeholder="评分">
                    </div>
                    <div class="input-group mt-2">
                        <label class="input-group-text">状态</label>
                        <input type="text" name="status" value="<?= $clubData['status'] ?>" class="form-control" placeholder="社团状态">
                    </div>
                    <input type="submit" class="btn btn-primary mt-2" value="保存所有更改">
                    </p>
                </div>
            </div>
        </div>
    <?php
    }
    ?>
</form>
<?php
view::foot();
?>