<?php
require_once 'config.php';
include('header.php');
?>

<div class="space-y-6 md:space-y-8">

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 md:gap-8">
        <!-- ซ้าย: รายการแผนก (3/4 ของจอ) -->
        <div class="lg:col-span-3 space-y-6">
            <?php
            $services = [
                'HR' => ['icon' => 'fas fa-users', 'title' => 'บุคคล', 'items' => ['ลง OT พนักงาน', 'ยื่นใบลาออนไลน์', 'ตารางการทำงาน', 'เบิกสวัสดิการ', 'ประวัติพนักงาน', 'อัปเดตข้อมูลส่วนตัว']],
                'PURCHASING' => ['icon' => 'fas fa-shopping-cart', 'title' => 'จัดซื้อ', 'items' => ['สร้างใบขอซื้อ (PR)', 'ติดตามสถานะอนุมัติ', 'รายงานจัดซื้อ', 'เปรียบเทียบราคา', 'เช็คสถานะ PO']],
                'ACCOUNTING' => ['icon' => 'fas fa-file-invoice-dollar', 'title' => 'บัญชีการเงิน', 'items' => ['ใบแจ้งหนี้', 'ตรวจสอบการชำระเงิน', 'รายงานบัญชี', 'เบิกค่าใช้จ่าย']],
                'CATERING' => ['icon' => 'fas fa-utensils', 'title' => 'จัดเลี้ยง', 'items' => ['จองอาหาร/เครื่องดื่ม', 'รายการเมนู', 'ตารางการจัดเลี้ยง']],
                'MAINTENANCE' => ['icon' => 'fas fa-tools', 'title' => 'ช่าง', 'items' => ['แจ้งซ่อมคอมพิวเตอร์', 'แจ้งซ่อมแอร์/อาคาร', 'แจ้งปัญหา Network', 'เบิกวัสดุอุปกรณ์']],
                'SALES' => ['icon' => 'fas fa-chart-line', 'title' => 'พนักงานขาย', 'items' => ['บันทึกยอดขาย', 'จัดการลูกค้า', 'ใบเสนอราคา']],
                'MARKETING' => ['icon' => 'fas fa-bullhorn', 'title' => 'การตลาด', 'items' => ['โปรโมชั่น', 'แคมเปญ', 'สื่อโฆษณา']],
                'RESTAURANT' => ['icon' => 'fas fa-store', 'title' => 'ร้านอาหาร', 'items' => ['จัดการโต๊ะ', 'สั่งอาหาร', 'สต็อกสินค้า']]
            ];

            foreach ($services as $key => $s): ?>
                <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-200">
                    <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-3 border-b border-slate-200 pb-3">
                        <span class="w-8 h-8 rounded-xl bg-slate-800 text-white flex items-center justify-center text-sm transition-all duration-200 group-hover:scale-110"><i class="<?= $s['icon'] ?>"></i></span>
                        <?= $s['title'] ?>
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                        <?php foreach ($s['items'] as $item): ?>
                            <?php
                            $link = "#";
                            if ($item === 'ยื่นใบลาออนไลน์')
                                $link = "e-service/HR/leave_request_public.php";
                            ?>
                            <a href="<?= $link ?>"
                                class="group block p-3 bg-slate-50 hover:bg-slate-100 hover:pl-4 rounded-xl text-xs font-bold text-slate-600 hover:text-slate-800 transition-all duration-200 hover:shadow-sm active:scale-[0.98]">
                                <i class="fas fa-chevron-right mr-2 text-slate-300 group-hover:text-slate-500 transition-all group-hover:translate-x-0.5"></i> <?= $item ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>        </div>

        <!-- ขวา: รายการสำคัญ (1/4 ของจอ) -->
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm sticky top-6">
                <h3 class="font-black text-slate-800 mb-4 border-b border-slate-200 pb-3 flex items-center gap-2">
                    <i class="fas fa-bullhorn text-slate-600"></i> ประกาศบริษัท
                </h3>
                <div class="space-y-4 text-sm text-slate-600">
                    <?php
                    $announcements = [
                        ['title' => 'ปิดปรับปรุงระบบชั่วคราว', 'date' => '26 เม.ย. 69', 'desc' => 'ระบบจะปิดปรับปรุงเวลา 22:00 - 02:00 น. เพื่ออัปเดตฟีเจอร์ใหม่'],
                        ['title' => 'แจ้งวันหยุดนักขัตฤกษ์', 'date' => '01 พ.ค. 69', 'desc' => 'เนื่องในวันแรงงานแห่งชาติ บริษัทฯ ปิดทำการ 1 วัน'],
                        ['title' => 'นโยบายการเบิกจ่ายใหม่', 'date' => '20 เม.ย. 69', 'desc' => 'ขอแจ้งปรับเปลี่ยนระเบียบการเบิกค่าใช้จ่ายประจำเดือน'],
                        ['title' => 'ต้อนรับพนักงานใหม่', 'date' => '15 เม.ย. 69', 'desc' => 'ยินดีต้อนรับพนักงานใหม่เข้าสู่ทีมฝ่ายจัดซื้อและฝ่ายบัญชี'],
                        ['title' => 'อบรมความปลอดภัย', 'date' => '10 เม.ย. 69', 'desc' => 'เชิญพนักงานทุกท่านเข้าร่วมอบรมความปลอดภัยประจำปี']
                    ];
                    foreach ($announcements as $ann): ?>
                        <div class="border-l-2 border-slate-300 pl-3 py-1 hover:border-slate-600 hover:pl-4 transition-all duration-200">
                            <p class="font-bold text-slate-800"><?= $ann['title'] ?></p>
                            <p class="text-[10px] text-slate-400 uppercase"><?= $ann['date'] ?></p>
                            <p class="text-xs text-slate-500 mt-1"><?= $ann['desc'] ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include('footer.php'); ?>