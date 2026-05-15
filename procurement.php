<?php
require_once 'config.php';
include('header.php');

// กรองตามบริษัท
$sup_filter = isset($_GET['sup_id']) && $_GET['sup_id'] > 0 ? "AND supplier_id = " . intval($_GET['sup_id']) : "";

// 1. Stats
$total_po = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(grand_total) as total FROM po WHERE status = 'approved' AND deleted_at IS NULL $sup_filter"))['total'] ?: 0;
$count_po = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM po WHERE deleted_at IS NULL $sup_filter"))['total'] ?: 0;
$status_pr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pr WHERE status = 'pending' AND deleted_at IS NULL $sup_filter"))['total'];
$status_po = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM po WHERE status = 'pending' AND deleted_at IS NULL $sup_filter"))['total'];
$pr_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pr WHERE deleted_at IS NULL $sup_filter"))['total'];

// 2. Data สำหรับกราฟ
$expense_data = mysqli_query($conn, "SELECT c.name, SUM(p.grand_total) as total FROM expense_categories c LEFT JOIN po p ON p.supplier_id = c.sup_id WHERE 1 $sup_filter GROUP BY c.id");
$budget_data = mysqli_query($conn, "SELECT b.name, SUM(p.grand_total) as total FROM budget_types b LEFT JOIN po p ON p.supplier_id = b.sup_id WHERE 1 $sup_filter GROUP BY b.id");

$exp_labels = []; $exp_vals = [];
while($r = mysqli_fetch_assoc($expense_data)) { $exp_labels[] = $r['name']; $exp_vals[] = $r['total'] ?: 0; }
$bud_labels = []; $bud_vals = [];
while($r = mysqli_fetch_assoc($budget_data)) { $bud_labels[] = $r['name']; $bud_vals[] = $r['total'] ?: 0; }

$suppliers = mysqli_query($conn, "SELECT id, company_name FROM suppliers");
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <h2 class="text-xl md:text-2xl font-black text-slate-800">Procurement Dashboard</h2>
        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <select id="supFilter" class="flex-1 sm:flex-none min-w-0 sm:min-w-[140px] bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-slate-600 outline-none" onchange="filterDashboard()">
                <option value="0">ทุกบริษัท</option>
                <?php while($s = mysqli_fetch_assoc($suppliers)) echo "<option value='".$s['id']."' ".(isset($_GET['sup_id']) && $_GET['sup_id']==$s['id']?'selected':'').">".$s['company_name']."</option>"; ?>
            </select>
            <input type="date" id="startDate" class="flex-1 sm:flex-none min-w-0 bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-slate-600 outline-none" value="<?= $_GET['start'] ?? '' ?>">
            <input type="date" id="endDate" class="flex-1 sm:flex-none min-w-0 bg-white border border-slate-200 rounded-xl px-3 py-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-slate-600 outline-none" value="<?= $_GET['end'] ?? '' ?>">
            <button onclick="filterDashboard()" class="flex-1 sm:flex-none bg-slate-800 text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold hover:bg-slate-900 hover:shadow-md active:scale-95 transition-all duration-200 shadow-sm">กรอง</button>
        </div>
    </div>

    <!-- Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6">
        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 cursor-default">
            <p class="text-slate-500 text-[10px] md:text-xs font-bold uppercase tracking-wider">ยอดสั่งซื้อรวม (Approved)</p>
            <h3 class="text-xl md:text-3xl font-black text-slate-800 mt-1 md:mt-2"><?= number_format($total_po, 2) ?></h3>
        </div>
        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 cursor-default">
            <p class="text-slate-500 text-[10px] md:text-xs font-bold uppercase tracking-wider">จำนวน PO ทั้งหมด</p>
            <h3 class="text-xl md:text-3xl font-black text-slate-800 mt-1 md:mt-2"><?= number_format($count_po) ?> ใบ</h3>
        </div>
        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 cursor-default">
            <p class="text-rose-500 text-[10px] md:text-xs font-bold uppercase tracking-wider">PR รออนุมัติ</p>
            <h3 class="text-xl md:text-3xl font-black text-rose-600 mt-1 md:mt-2"><?= number_format($status_pr) ?> รายการ</h3>
        </div>
        <div class="bg-white p-4 md:p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200 cursor-default">
            <p class="text-amber-500 text-[10px] md:text-xs font-bold uppercase tracking-wider">PO รออนุมัติ</p>
            <h3 class="text-xl md:text-3xl font-black text-amber-600 mt-1 md:mt-2"><?= number_format($status_po) ?> รายการ</h3>
        </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-4 gap-3 md:gap-6">
        <div class="bg-white p-3 md:p-4 rounded-2xl border shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
            <h3 class="font-black text-slate-800 text-[11px] md:text-sm">เปรียบเทียบเอกสาร</h3>
            <p class="text-[8px] md:text-[10px] text-slate-500 mb-2">PR vs PO</p>
            <canvas id="barChart"></canvas>
        </div>
        <div class="bg-white p-3 md:p-4 rounded-2xl border shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
            <h3 class="font-black text-slate-800 text-[11px] md:text-sm">แนวโน้มค่าใช้จ่าย</h3>
            <p class="text-[8px] md:text-[10px] text-slate-500 mb-2">ยอดสั่งซื้อรายเดือน</p>
            <canvas id="lineChart"></canvas>
        </div>
        <div class="bg-white p-3 md:p-4 rounded-2xl border shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
            <h3 class="font-black text-slate-800 text-[11px] md:text-sm">หมวดค่าใช้จ่าย</h3>
            <p class="text-[8px] md:text-[10px] text-slate-500 mb-2">แยกตามหมวดหมู่</p>
            <canvas id="expenseChart"></canvas>
        </div>
        <div class="bg-white p-3 md:p-4 rounded-2xl border shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200">
            <h3 class="font-black text-slate-800 text-[11px] md:text-sm">ประเภทงบประมาณ</h3>
            <p class="text-[8px] md:text-[10px] text-slate-500 mb-2">สัดส่วนตามประเภทงบ</p>
            <canvas id="budgetChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const colors = ['#334155', '#475569', '#64748b', '#94a3b8', '#1e293b', '#0f172a'];
    
    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: { labels: ['PR', 'PO'], datasets: [{ label: 'ปริมาณ', data: [<?= $pr_count ?>, <?= $count_po ?>], backgroundColor: [colors[0], colors[2]] }] }
    });

    new Chart(document.getElementById('lineChart'), {
        type: 'line',
        data: { labels: ['Jan', 'Feb', 'Mar', 'Apr'], datasets: [{ label: 'ยอดใช้จ่าย', data: [10, 20, 15, 25], borderColor: colors[0], backgroundColor: 'rgba(51, 65, 85, 0.1)', fill: true }] }
    });

    new Chart(document.getElementById('expenseChart'), {
        type: 'doughnut',
        data: { labels: <?= json_encode($exp_labels) ?>, datasets: [{ data: <?= json_encode($exp_vals) ?>, backgroundColor: colors }] }
    });

    new Chart(document.getElementById('budgetChart'), {
        type: 'pie',
        data: { labels: <?= json_encode($bud_labels) ?>, datasets: [{ data: <?= json_encode($bud_vals) ?>, backgroundColor: colors }] }
    });

    function filterDashboard() {
        const sup = $('#supFilter').val();
        const start = $('#startDate').val();
        const end = $('#endDate').val();
        window.location.href = `procurement.php?sup_id=${sup}&start=${start}&end=${end}`;
    }
</script>

<?php include('footer.php'); ?>