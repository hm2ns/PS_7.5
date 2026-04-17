<?php
view::header('数据库状态-管理员');
?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <div class="d-flex justify-content-between flex-wrap">
            <div class="d-flex align-items-end flex-wrap">
                <div class="me-md-3 me-xl-5">
                    <h2>数据库状态</h2>
                    <p class="mb-md-0">管理员页面</p>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-end flex-wrap">
                <a class="btn btn-light mt-2 mt-xl-0" href="/"></a>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-3">
                <p class="card-title">
                    根
                </p>
                <?php
                foreach (remote::get("http://127.0.0.1:8118/") as $key => $value) {
                    echo "<p class='mb-2'>$key : $value</p>";
                }
                ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-3">
                <p class="card-title">
                    基本状态
                </p>
                <?php
                foreach ($GLOBALS["baseServerStatus"]['data'] as $key => $value) {
                    echo "<p class='mb-2'>$key : $value</p>";
                }
                ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-3">
                <p class="card-title">
                    社团统计信息
                </p>
                <?php
                foreach (GlobalStats()['clubs'] as $key => $value) {
                    echo "<p class='mb-2'>$key : $value</p>";
                }
                ?>
            </div>
        </div>
    </div>
    <div class="col-md-6 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-3">
                <p class="card-title">
                    活动统计信息
                </p>
                <?php
                foreach (GlobalStats()['activities'] as $key => $value) {
                    echo "<p class='mb-2'>$key : $value</p>";
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php
view::foot();
?>