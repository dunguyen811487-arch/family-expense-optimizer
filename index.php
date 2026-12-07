<?php
require_once __DIR__ . '/config/auth.php';

require_login();

$pageTitle = "Tài chính gia đình";
$today = date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> | Happy Home</title>
  <link rel="icon" type="image/png" href="assets/images/logo-happy-home.png">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <img src="assets/images/logo-happy-home.png"
         alt="Logo Happy Home"
         style="width:85px;height:85px;object-fit:contain;flex-shrink:0;">

    <div class="brand-text">
        <b>Happy<br>Home</b>
        <small>QUẢN LÝ CHI TIÊU</small>
    </div>
</div>
  <div class="nav-label">MENU CHÍNH</div>
  <button class="nav-item active" data-page="dashboard"><span>▦</span>Tổng quan</button>
  <button class="nav-item" data-page="transactions"><span>↕</span>Quản lý thu chi</button>
  <button class="nav-item" data-page="categories"><span>▤</span>Danh mục & hạn mức</button>
  <button class="nav-item" data-page="plans"><span>☷</span>Kế hoạch mua sắm</button>
  <button class="nav-item" data-page="optimize"><span>✧</span>Tối ưu hóa</button>
 <div class="sidebar-bottom">
    <div class="family-card">
        <div class="avatar">GĐ</div>

        <div class="family-info">
            <b>Gia đình Nguyễn</b>

            <button type="button"
                    class="view-members-btn"
                    onclick="toggleFamilyMembers()">
                Xem thành viên
            </button>
        </div>
    </div>

    <div id="familyMembersPanel" class="family-members-panel">
        <h4>Thành viên gia đình</h4>
        <div id="familyMembersList"></div>
    </div>
</div>
  
</aside>
<div class="main">
  <header class="topbar">
    <button class="menu-toggle" id="menuToggle" aria-label="Mở menu">☰</button>
    <div class="crumb">Gia đình Nguyễn <span>/</span> <b id="pageCrumb">Tổng quan</b></div>
    <div class="top-right">
      
    <span class="role-sel">
        Vai trò:
        <?= $_SESSION['user']['vai_tro'] === 'chu_ho'
            ? 'Chủ hộ'
            : 'Thành viên' ?>
    </span>

      <button class="bell" id="bellBtn" aria-label="Cảnh báo">🔔<i id="bellBadge" hidden>0</i></button>
      <div class="notif-panel" id="notifPanel">
        <div class="notif-head"><b>Cảnh báo</b><button class="text-btn" id="readAll">Đánh dấu tất cả đã đọc</button></div>
        <ul id="notifList"></ul>
      </div>
      
      <div class="user">
          <div class="avatar small">
              <?= htmlspecialchars(
                  mb_substr($_SESSION['user']['ho_ten'], 0, 1, 'UTF-8')
              ) ?>
          </div>

          <div>
              <b>
                  <?= htmlspecialchars($_SESSION['user']['ho_ten']) ?>
              </b>

              <small>
                  <?= $_SESSION['user']['vai_tro'] === 'chu_ho'
                      ? 'Chủ hộ'
                      : 'Thành viên' ?>
              </small>
          </div>
      </div>

      <a class="btn secondary" href="logout.php">
          Đăng xuất
      </a>

    </div>

  </header>
  <main class="content">

    <!-- TỔNG QUAN -->
    <section class="page active" id="page-dashboard">
      <div class="page-heading">
        <div><p class="eyebrow"><?= strtoupper($today) ?></p><h1>Tình hình tháng này</h1><p class="sub">Những con số quan trọng nhất của gia đình bạn.</p></div>
        <?php if ($_SESSION['user']['vai_tro'] === 'chu_ho'): ?>
    <button type="button" class="btn primary" onclick="showInviteCode()">
    Xem mã mời gia đình
    </button>
    <?php endif; ?>
      </div>
      <div class="hero">
        <article class="hero-main">
            <small>Số dư lũy kế đã chốt</small>
            <div class="big" id="balanceValue">0đ</div>
            <div class="foot" id="balanceNote">
                Số dư được chốt đến hết tháng trước
            </div>
        </article>

        

        <article class="card stat">
            <small>Thu tháng này</small>
            <div class="val in-c" id="incomeValue">0đ</div>
            <div class="delta" id="incomeDelta"></div>
        </article>

        <article class="card stat">
            <small>Chi tháng này</small>
            <div class="val out-c" id="expenseValue">0đ</div>
            <div class="delta" id="expenseDelta"></div>
        </article>
      </div>

      <div class="card stat" style="margin-top: 16px;">
          <small>Số dư tạm tính tháng này</small>
          <div class="val" id="temporaryBalanceValue">0đ</div>
          <div class="delta">
              Số dư đã chốt + thu tháng này - chi tháng này
          </div>
          <span class="status">Chưa chốt</span>
      </div>
            <div id="notice"></div>
            <div class="dash-grid">
              <article class="panel"><div class="panel-head"><div><h3>Thu và chi 6 tháng gần nhất</h3><p>Đơn vị: triệu đồng</p></div></div><div class="chart-wrap"><canvas id="financeChart"></canvas></div></article>
              <article class="panel"><div class="panel-head"><div><h3>Chi tiêu theo danh mục</h3><p>Tháng này</p></div></div><div class="donut-wrap"><canvas id="categoryChart"></canvas><div class="donut-center"><div><b id="donutTotal">0</b><br><small>Tổng chi</small></div></div></div><div class="legend" id="legend"></div></article>
            </div>
            <div class="dash-grid2">
              <article class="panel"><div class="panel-head"><div><h3>Giao dịch gần đây</h3></div><button class="text-btn" data-page="transactions">Xem tất cả →</button></div><div class="table-wrap"><table><thead><tr><th>NỘI DUNG</th><th>NGÀY</th><th class="right">SỐ TIỀN</th></tr></thead><tbody id="recentRows"></tbody></table></div></article>
              <article class="panel"><div class="panel-head"><div><h3>Kế hoạch sắp tới</h3></div><button class="text-btn" data-page="plans">Tất cả →</button></div><div id="miniPlans"></div></article>
            </div>

    </section>

    <!-- QUẢN LÝ THU CHI -->
    <section class="page" id="page-transactions">
      <div class="page-heading">
        <div><p class="eyebrow">THEO DÕI TÀI CHÍNH</p><h1>Quản lý thu chi</h1><p class="sub">Ghi lại, tìm kiếm và chỉnh sửa mọi khoản thu, khoản chi theo tháng.</p></div>
        <div class="head-actions"><button class="btn secondary" id="exportCsv">⇩ Xuất CSV</button><button class="btn primary" data-add>＋ Thêm giao dịch</button></div>
      </div>
      <div class="month-bar"><button id="prevMonth" aria-label="Tháng trước">‹</button><b id="monthLabel"></b><button id="nextMonth" aria-label="Tháng sau">›</button></div>
      <div class="sum-grid">
        <article class="card sum"><small>Tổng thu</small><b class="in-c" id="txIn">0đ</b><span id="txInCount"></span></article>
        <article class="card sum"><small>Tổng chi</small><b class="out-c" id="txOut">0đ</b><span id="txOutCount"></span></article>
        <article class="card sum net"><small>Còn lại trong tháng (thu − chi)</small><b id="txNet">0đ</b><span id="txNetNote"></span></article>
      </div>
      <div class="tx-layout">
        <div class="panel">
          <div class="filters">
            <div class="tabs" id="txTabs"><button class="selected" data-f="all">Tất cả</button><button data-f="income">Thu</button><button data-f="expense">Chi</button></div>
            <select id="fCategory" aria-label="Lọc danh mục"></select>
            <select id="fKind" aria-label="Lọc loại chi"><option value="">Mọi loại chi</option><option value="co_dinh">Cố định</option><option value="dot_xuat">Đột xuất</option><option value="dinh_ky">Định kỳ</option></select>
            <input class="search" id="txSearch" placeholder="Tìm theo nội dung hoặc ghi chú…">
          </div>
          <div class="table-wrap"><table><thead><tr><th>NỘI DUNG</th><th>DANH MỤC</th><th>NGÀY</th><th class="right">SỐ TIỀN</th><th class="right">THAO TÁC</th></tr></thead><tbody id="txRows"></tbody></table></div>
          <p class="mini-note" id="txCount"></p>
        </div>
        <aside class="panel"><div class="panel-head"><div><h3>Chi theo danh mục</h3><p>So với hạn mức tháng</p></div></div><div id="catBars"></div></aside>
      </div>
    </section>

    <!-- DANH MỤC -->
    <section class="page" id="page-categories">
      <div class="page-heading"><div><p class="eyebrow">PHÂN LOẠI NGÂN SÁCH</p><h1>Danh mục & hạn mức</h1><p class="sub">Mức đã chi so với hạn mức của từng nhóm trong tháng này.</p></div><div class="head-actions"><button class="btn primary" id="addCategory">＋ Thêm danh mục</button></div></div>
      <h3 class="sec">Danh mục chi và hạn mức</h3><div class="grid3" id="categoryCards"></div><h3 class="sec">Danh mục thu</h3><div class="chips" id="incomeCats"></div>
    </section>

    <!-- KẾ HOẠCH -->
    <section class="page" id="page-plans">
      <div class="page-heading"><div><p class="eyebrow">DỰ ĐỊNH CỦA GIA ĐÌNH</p><h1>Kế hoạch mua sắm</h1><p class="sub">Lưu lại dự định và sắp xếp mức độ ưu tiên.</p></div><div class="head-actions"><button class="btn primary" id="addPlan">＋ Tạo kế hoạch</button></div></div>
      <div class="sum-row"><div class="card sum"><small>Tổng chi phí dự kiến</small><b id="totalPlanCost"></b></div><div class="card sum"><small>Đang chờ thực hiện</small><b id="pendingPlans"></b></div><div class="card sum"><small>Ưu tiên cao</small><b id="highPlans"></b></div></div>
      <div class="tabs plan-tabs" id="planTabs"><button data-s="wait" class="selected"></button><button data-s="done"></button><button data-s="cancel"></button></div><div class="grid2" id="planCards"></div>
    </section>

    <!-- TỐI ƯU -->
    <section class="page" id="page-optimize">
      <div class="page-heading"><div><p class="eyebrow">HỖ TRỢ RA QUYẾT ĐỊNH</p><h1>Tối ưu hóa chi tiêu</h1><p class="sub">Gợi ý thứ tự thực hiện các kế hoạch mua sắm.</p></div></div>
      <div class="opt-intro"><h2>Lập kế hoạch chi tiêu thông minh hơn</h2><p>Hệ thống dùng số dư hiện tại, chi phí dự kiến và mức ưu tiên để đưa ra phương án tham khảo.</p><button class="btn" id="runOptimize">✧ Phân tích kế hoạch</button></div>
      <div class="sum-row" id="optSummary"></div>
      <div class="panel"><div class="panel-head"><div><h3>Phương án đề xuất</h3><p>Kết quả minh họa cho dữ liệu demo</p></div><span class="pill" id="resultStatus">Chưa phân tích</span></div><div id="optimizationResult" class="empty">Nhấn “Phân tích kế hoạch” để xem kết quả.</div></div>
      
    </section>
  </main>
</div>

<div class="modal-backdrop" id="transactionModal"><div class="modal">
  <div class="modal-head"><div><h2 id="txModalTitle">Thêm giao dịch</h2><p>Nhập thông tin khoản thu hoặc khoản chi.</p></div><button class="close" data-close aria-label="Đóng">×</button></div>
  <form id="transactionForm">
    <div class="type-switch"><label><input type="radio" name="type" value="income" checked><span>＋ Khoản thu</span></label><label><input type="radio" name="type" value="expense"><span>− Khoản chi</span></label></div>
    <label class="f" for="fTitle">Nội dung</label><input id="fTitle" name="title" required maxlength="150" placeholder="Ví dụ: Lương tháng 11">
    <div class="form-row"><div><label class="f" for="fAmount">Số tiền (VNĐ)</label><input id="fAmount" name="amount" type="number" min="1" required placeholder="0"></div><div><label class="f" for="fDate">Ngày phát sinh</label><input id="fDate" name="date" type="date" required></div></div>
    <label class="f" for="fCat">Danh mục</label><select id="fCat" name="category"></select>
    <div id="expenseOnly" class="hide">
      <label class="f" for="fKindSel">Loại chi</label><select id="fKindSel" name="kind"><option value="dot_xuat">Đột xuất</option><option value="co_dinh">Cố định</option><option value="dinh_ky">Định kỳ</option></select>
      <div class="form-row hide" id="cycleRow"><div><label class="f" for="fCycle">Chu kỳ</label><select id="fCycle" name="cycle"><option value="Hàng tháng">Hàng tháng</option><option value="Hàng quý">Hàng quý</option><option value="Hàng năm">Hàng năm</option></select></div><div><label class="f" for="fEnd">Ngày kết thúc</label><input id="fEnd" name="endDate" type="date"></div></div>
    </div>
    <label class="f" for="fNote">Ghi chú (không bắt buộc)</label><textarea id="fNote" name="note" rows="2" maxlength="300"></textarea>
    <div class="modal-actions"><button type="button" class="btn secondary" data-close>Hủy</button><button class="btn primary">Lưu giao dịch</button></div>
  </form>
</div></div>

<div class="modal-backdrop" id="planModal"><div class="modal">
  <div class="modal-head"><div><h2 id="planModalTitle">Tạo kế hoạch mua sắm</h2><p>Ghi lại dự định của gia đình.</p></div><button class="close" data-close aria-label="Đóng">×</button></div>
  <form id="planForm">
    <label class="f">Tên kế hoạch</label><input name="title" required placeholder="Ví dụ: Mua máy giặt">
    <div class="form-row"><div><label class="f">Chi phí dự kiến (VNĐ)</label><input name="cost" type="number" min="1" required></div><div><label class="f">Hạn mong muốn</label><input name="deadline" type="date" required></div></div>
    <label class="f">Mức độ ưu tiên</label><select name="priority"><option>Cao</option><option selected>Trung bình</option><option>Thấp</option></select>
    <div class="modal-actions"><button type="button" class="btn secondary" data-close>Hủy</button><button class="btn primary">Lưu kế hoạch</button></div>
  </form>
</div></div>
<div class="modal-backdrop" id="catModal"><div class="modal">
  <div class="modal-head"><div><h2 id="catModalTitle">Thêm danh mục</h2><p>Đặt tên và hạn mức chi theo tháng.</p></div><button class="close" data-close aria-label="Đóng">×</button></div>
  <form id="catForm">
    <div class="type-switch" id="ctypeRow"><label><input type="radio" name="ctype" value="income"><span>＋ Danh mục thu</span></label><label><input type="radio" name="ctype" value="expense" checked><span>− Danh mục chi</span></label></div>
    <label class="f" for="cName">Tên danh mục</label><input id="cName" name="cname" required maxlength="100" placeholder="Ví dụ: Giải trí">
    <div id="limitRow"><label class="f" for="cLimit">Hạn mức mỗi tháng (VNĐ)</label><input id="cLimit" name="limit" type="number" min="0" placeholder="Để trống nếu không đặt"></div>
    <div class="modal-actions"><button type="button" class="btn secondary" data-close>Hủy</button><button class="btn primary">Lưu danh mục</button></div>
  </form>
</div></div>
<script src="assets/js/app.js"></script>

<!-- HỘP THOẠI MÃ MỜI GIA ĐÌNH -->
<div id="inviteModal" class="invite-modal-overlay">
    <div class="invite-modal-content">

        <h3>Mã mời gia đình</h3>

        <p>Chia sẻ mã này cho người thân để họ tham gia gia đình.</p>

        <h2 id="inviteCode">Đang tải...</h2>

        <button type="button" onclick="copyInviteCode()">
            Sao chép mã
        </button>

        <button type="button" onclick="closeInviteCode()">
            Đóng
        </button>

    </div>
</div>

</body>
</html>


