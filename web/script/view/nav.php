<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
	<div class="navbar-brand-wrapper d-flex justify-content-center">
		<div class="navbar-brand-inner-wrapper d-flex justify-content-between align-items-center w-100">
			<a class="navbar-brand brand-logo" href="/"><img style="width: calc(257px - 80px);" src="<?= $GLOBALS['logo_long'] ?>" alt="logo" /></a>
			<a class="navbar-brand brand-logo-mini" href="/"><img src="<?= $GLOBALS['logo'] ?>" alt="logo" /></a>
			<button class="navbar-toggler navbar-toggler align-self-center" type="button" data-toggle="minimize">
				<span class="bi bi-filter-left"></span>
			</button>
		</div>
	</div>
	<div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
		<ul class="navbar-nav mr-lg-4 w-100">
			<li class="nav-item nav-search d-none d-lg-block w-100">
				<div class="input-group">
					<div class="input-group-prepend">
						<span class="input-group-text" id="search">
							<i class="bi bi-search"></i>
						</span>
					</div>
					<form action="/search">
						<input type="text" class="form-control" placeholder="搜索社团、活动..." name="q" aria-label="search" aria-describedby="search">
					</form>
				</div>
			</li>
		</ul>
		<ul class="navbar-nav navbar-nav-right">
			<!-- 消息 Dropdown -->
			<li class="nav-item dropdown me-1">
				<a class="nav-link count-indicator dropdown-toggle d-flex justify-content-center align-items-center" id="messageDropdown" href="#" onclick="readALL()" data-bs-toggle="dropdown">
					<i class="bi bi-bell-fill mx-0"></i>
					<?= $GLOBALS['activeMB'] ? '<span class="count"></span>' : "" ?>
				</a>
				<div class="dropdown-menu dropdown-menu-right navbar-dropdown" id="messageDrop" aria-labelledby="messageDropdown">
					<p class="mb-0 font-weight-normal float-left dropdown-header">消息通知 <a onclick="clearAN()" href="#">清除全部</a></p>
					<?php
					foreach ($GLOBALS['messages'] as $message) {

					?>
						<a class="dropdown-item" href="<?php echo $message['url']; ?>">
							<div class="item-thumbnail">
								<div class="item-icon bg-success">
									<i class="bi bi-<?php echo $message['icon'] ?: "bell-fill"; ?> mx-0"></i>
								</div>
							</div>
							<div class="item-content flex-grow">
								<h6 class="ellipsis font-weight-normal">
									<?php echo $message['title']; ?>
								</h6>
								<p class="font-weight-light small-text text-muted mb-0">
									<?php echo $message['content']; ?>
								</p>
							</div>
						</a>
					<?php } ?>
				</div>
			</li>

			<!-- User Dropdown -->
			<?php if (user::read()["profile"] != null): ?>
				<li class="nav-item nav-profile dropdown">
					<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" id="profileDropdown">
						<img src="<?= user::uhead() ?>" alt="profile" />
						<span class="nav-profile-name"><?= user::queryUserNick(user::read()['name'], 1, 0) ?></span>
					</a>
					<div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="profileDropdown">
						<a class="dropdown-item" href="/profile">
							<i class="bi bi-person-lines-fill text-primary"></i>
							个人主页
						</a>
						<a class="dropdown-item" href="/myclub">
							<i class="bi bi-collection-fill text-primary"></i>
							我的社团
						</a>
						<a class="dropdown-item" href="/logout">
							<i class="bi bi-box-arrow-right text-primary"></i>
							退出登录
						</a>
					</div>
				</li>
			<?php else: ?>
				<li class="nav-item nav-profile dropdown">
					<a class="nav-link" href="/login">
						<?= view::icon("account-convert") ?>
						<span class="nav-profile-name">登录</span>
					</a>
				</li>
			<?php endif; ?>
		</ul>
		<button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas">
			<span class="bi bi-list"></span>
		</button>
	</div>
</nav>
<div class="container-fluid page-body-wrapper">
	<nav class="sidebar sidebar-offcanvas" id="sidebar">
		<ul class="nav">
			<li class="nav-item">
				<a class="nav-link" href="/">
					<i class="bi bi-house menu-icon"></i>
					<span class="menu-title">主页</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" href="/clubs">
					<i class="bi bi-collection menu-icon"></i>
					<span class="menu-title">社团</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" href="/activities">
					<i class="bi bi-activity menu-icon"></i>
					<span class="menu-title">活动</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" href="/com">
					<i class="bi bi-people menu-icon"></i>
					<span class="menu-title">广场</span>
				</a>
			</li>
			<li class="nav-item">
				<a class="nav-link" href="/com/system">
					<i class="bi bi-eye menu-icon"></i>
					<span class="menu-title">公示&公告</span>
				</a>
			</li>
			<?php
			if (user::is_superuser()) {
			?>
				<li class="nav-item dropdown">
					<a class="nav-link" data-bs-toggle="collapse" href="#adminf" aria-expanded="false" aria-controls="adminf">
						<i class="bi bi-gear menu-icon"></i>
						<span class="menu-title">管理</span>
						<i class="menu-arrow bi-caret-down-fill"></i>
					</a>
					<div class="collapse" id="adminf">
						<ul class="nav flex-column sub-menu">
							<li class="nav-item"><a class="nav-link" href="/user_manage">用户管理</a></li>
							<li class="nav-item"><a class="nav-link" href="/root/club_manage">社团管理</a></li>
							<li class="nav-item"><a class="nav-link" href="/root/activitiesmanage">活动管理</a></li>
							<li class="nav-item"><a class="nav-link" href="/root/status">数据库状态</a></li>
						</ul>
					</div>
				</li>
			<?php
			} ?>
		</ul>
	</nav>
	<?php
	$GLOBALS['navviewed'] = 1;
	if (user::is_superuser()) {
		$GLOBALS['baseServerStatus'] = BaseStatus();
		if (empty($GLOBALS['baseServerStatus'])) {
			view::alert("无法连接到数据库，请检查基础服务是否正常运行！", "danger");
		}
	}
	?>
	<script>
		function clearAN() {
			fetch("/api/message/clear").then(res => res.text()).then(res => {
				document.getElementById("messageDrop").innerHTML = '<p class="mb-0 font-weight-normal float-left dropdown-header">消息通知</p>';
				//删除<span class="count">
				document.getElementById("messageDropdown").innerHTML = document.getElementById("messageDropdown").innerHTML.replace(/<span class="count">.*<\/span>/, "");
			});
		}
		function readALL() {
			fetch("/api/message/readall").then(res => res.text()).then(res => {
				//删除<span class="count">
				document.getElementById("messageDropdown").innerHTML = document.getElementById("messageDropdown").innerHTML.replace(/<span class="count">.*<\/span>/, "");
			});
		}
	</script>