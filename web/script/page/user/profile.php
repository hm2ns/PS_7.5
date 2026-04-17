<?php
view::header("我的账户");
$userconfig = user::read()['profile'];
?>
<div class="">
    <div class="row justify-content-center">
        <div class="col-xl-5 col-lg-6 col-md-8 grid-margin stretch-card">
            <div class="card">
                <div class="card-body descriptionbody">
                    <div class="header">
                        <div class="image">
                            <img src="<?= user::uhead($userconfig) ?>" class="img-fluid rounded-circle" alt="">
                        </div>
                        <div class="username">
                            <span class="desc"><?= $userconfig['nick'] ?></span>
                            <span class="sub-desc">账号 <?= htmlspecialchars(user::read()['name']) ?></span>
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
                            <span class="text-<?= user::NickColor($userconfig) ?>"><?= htmlspecialchars($userconfig['rating'] ?: 0) ?></span>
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
                    <div class="buttons">
                        <button onclick='location.href="/change"' class="btn btn-icon btn-inverse-primary" data-bs-toggle="tooltip" data-bs-placement="bottom" title="修改个人信息"><?= view::icon('pencil-fill') ?></button>
                        <button onclick='location.href="/profile/safety"' class="btn btn-icon btn-inverse-success" data-bs-toggle="tooltip" data-bs-placement="bottom" title="账号安全"><?= view::icon('shield-fill-plus') ?></button>
                        <button onclick='location.href="/logout"' class="btn btn-icon btn-inverse-danger" data-bs-toggle="tooltip" data-bs-placement="bottom" title="退出登录"><?= view::icon('box-arrow-right') ?></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php view::foot(); ?>