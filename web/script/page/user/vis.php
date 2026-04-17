<?php
$uid = $_GET["uid"];
$userconfig = user::queryUser($uid);
if (empty($userconfig)) {
    view::alert("用户不存在");
    $userconfig = $emptycfg;
}
view::header("访问用户-" . $userconfig['nick']);
?>
<div>
    <div class="row justify-content-center">
        <div class="col-xl-5 col-lg-6 col-md-8 grid-margin stretch-card">
            <div class="card">
                <div class="card-body descriptionbody">
                    <div class="header">
                        <div class="image">
                            <img src="<?= user::uhead($userconfig) ?>" class="img-fluid rounded-circle" alt="">
                        </div>
                        <div class="username">
                            <span class="desc"><?= user::queryUserNick($uid,1,1) ?></span>
                            <span class="sub-desc">账号 <?= htmlspecialchars($uid) ?></span>
                        </div>
                    </div>
                    <hr>
                    <div class="selfdesc">
                        <div class="desc-row">
                            <span class="title">
                                <span class="icon"><?= view::icon("gender-ambiguous") ?></span>
                                <span class="text">性别</span>
                            </span>
                            <span class="desc"><?= htmlspecialchars($userconfig['sex']) ?: "未填写" ?></span>
                        </div>
                        <div class="desc-row">
                            <span class="title">
                                <span class="icon"><?= view::icon("envelope-fill") ?></span>
                                <span class="text">邮箱</span>
                            </span>
                            <span class="desc"><?= htmlspecialchars($userconfig['email'] ?: "未填写") ?></span>
                        </div>
                        <div class="desc-row">
                            <span class="title">
                                <span class="icon"><?= view::icon("calendar") ?></span>
                                <span class="text">注册时间</span>
                            </span>
                            <span class="desc"><?= getDate_toNow($userconfig['regtime']) ?></span>
                        </div>
                        <div class="desc-row">
                            <span class="title">
                                <span class="icon"><?= view::icon("check2-circle") ?></span>
                                <span class="text">Rating</span>
                            </span>
                            <span class="text-<?=user::NickColor($userconfig)?>"><?= htmlspecialchars($userconfig['rating'] ?: 0) ?></span>
                        </div>
                        <div class="desc-row">
                            <span class="title">
                                <span class="icon"><?= view::icon("file-earmark-text") ?></span>
                                <span class="text">简介</span>
                            </span>
                            <span class="desc"><?= htmlspecialchars($userconfig['about']) ?: "未填写" ?></span>
                        </div>
                    </div>
                    <div class="mb-3 colorful-blockquote">
                        <blockquote class="mt-1 skyblue">
                            TA还没有动态
                        </blockquote>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php view::foot(); ?>
