<?php
// เริ่ม Session หากยังไม่ได้เริ่ม
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. เช็ค Login (ใช้ JS แทน header เพื่อกัน Error "Headers already sent")
if (!isset($_SESSION['user'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

$user_role = $_SESSION['role'] ?? 'viewer'; // ดึงค่าจาก Session

$permissions = [
    // 1. Admin: ทำได้ทุกอย่างในระบบ
    'admin' => ['dashboard', 'docs', 'projects', 'compare', 'inventory', 'setup', 'trash'],

    // 2. GM (General Manager): ดูและจัดการได้เกือบหมด ยกเว้นการตั้งค่าระบบ/API/ลบขยะ
    'gm' => ['dashboard', 'docs', 'projects', 'compare', 'inventory'],

    // 3. GMHOK: สิทธิ์ระดับบริหารเฉพาะส่วน (เน้นดูงานและเอกสาร)
    'gmhok' => ['dashboard', 'docs', 'projects', 'compare', 'procure'],

    // 4. HOK: สิทธิ์ระดับหัวหน้าส่วนงาน
    'hok' => ['dashboard', 'docs', 'projects', 'compare'],

    // 5. Staff: พนักงานปฏิบัติการ (เอา projects และ docs ออกตามสั่ง)
    'staff' => ['dashboard', 'compare', 'inventory'],

    // 6. Viewer: ดูได้ทุกอย่าง (ยกเว้นตั้งค่า) แต่จะไปคุมที่ปุ่มห้าม เพิ่ม/แก้ไข/ลบ
    'viewer' => ['dashboard', 'docs', 'projects', 'compare', 'inventory', 'trash'],
    'procure' => ['dashboard', 'docs', 'projects', 'compare', 'setup', 'trash'],
    
    // 7. ฝ่ายบัญชี/บริหาร (acc, mgr, mgr2) - เอา projects และ docs ออก
    'acc' => ['dashboard', 'compare'],
    'mgr' => ['dashboard', 'compare'],
    'mgr2' => ['dashboard', 'compare'],
    
    'fin' => ['dashboard', 'compare']
];

// ฟังก์ชันเช็คสิทธิ์สำหรับใช้ใน Side Bar และปุ่มต่างๆ
function can($module)
{
    global $user_role, $permissions;
    return in_array($module, $permissions[$user_role] ?? []);
}

// ฟังก์ชันช่วยเช็คว่าเป็น Viewer หรือไม่ (เพื่อซ่อนปุ่ม)
function is_viewer() {
    global $user_role;
    return $user_role === 'viewer';
}
// ==========================================
// ==========================================

$current_page = basename($_SERVER['PHP_SELF']);

// 1. กลุ่ม "รายการเอกสาร" (เพื่อให้เมนูหลักกางออก)
$doc_list_pages = [
    'doc_list.php',
    'view_quotation.php',
    'edit_quotation.php',
    'add_quotation.php',
    'quotation_settings.php',
    'pr_list.php',
    'view_pr.php',
    'edit_pr.php',
    'add_pr.php',
    'pr_settings.php',
    'po_list.php',
    'view_po.php',
    'edit_po.php',
    'add_po.php',
    'po_settings.php',
    'invoice_list.php',
    'view_invoice.php',
    'edit_invoice.php',
    'add_invoice.php',
    'invoice_settings.php'

];
$is_list_active = in_array($current_page, $doc_list_pages);

// 2. แยกกลุ่มย่อย เพื่อทำแถบสีไฮไลท์ที่เมนูย่อย
$is_quotation_active = in_array($current_page, ['doc_list.php', 'view_quotation.php', 'edit_quotation.php', 'add_quotation.php', 'quotation_settings.php']);
$is_pr_active = in_array($current_page, ['pr_list.php', 'view_pr.php', 'edit_pr.php', 'add_pr.php', 'pr_settings.php']);
$is_po_active = in_array($current_page, ['po_list.php', 'view_po.php', 'edit_po.php', 'add_po.php', 'po_settings.php']);
$is_invoice_active = in_array($current_page, ['invoice_list.php', 'view_invoice.php', 'edit_invoice.php', 'add_invoice.php', 'invoice_settings.php']);

// 4. กลุ่ม "ก่อสร้าง"
$is_construction_group = in_array($current_page, ['projects.php', 'add_project.php', 'edit_project.php', 'detail_project.php', 'view_milstones.php', 'add_milestone.php', 'edit_milestone.php']);

// 5. กลุ่ม "ตั้งค่า"
$is_setup_active = in_array($current_page, ['settings.php', 'user_settings.php', 'settings_api.php', 'expense_settings.php', 'budget_settings.php', 'objective_settings.php']);

// ==========================================
// [เพิ่มใหม่] บล็อกการเข้าหน้าทางตรง (URL Security)
// ==========================================
if ($is_setup_active && !can('setup')) {
    echo "<script>alert('เฉพาะ Admin หรือ จัดซื้อ เท่านั้นที่เข้าถึงส่วนการตั้งค่าได้'); window.location.href='index.php';</script>";
    exit;
}
if ($is_construction_group && !can('projects')) {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหมวดก่อสร้าง'); window.location.href='index.php';</script>";
    exit;
}
if (($is_list_active || $current_page == 'index.php') && !can('docs')) {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงส่วนจัดการเอกสาร'); window.location.href='index.php';</script>";
    exit;
}
if ($current_page == 'all_trash.php' && !can('trash')) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}
// Check if user is Admin, Viewer, or any type of GM (e.g., gm, gmhok, gmhr, gmacc, etc.)
$is_gm = (strpos($user_role, 'gm') === 0);
$allowed_roles = ['admin', 'procure', 'acc', 'mgr', 'mgr2', 'viewer'];

if ($current_page == 'pending_approval.php' && !$is_gm && !in_array($user_role, $allowed_roles)) {
    echo "<script>alert('คุณไม่มีสิทธิ์เข้าถึงหน้านี้ได้'); window.location.href='index.php';</script>";
    exit;
}
// ==========================================
// [เพิ่มใหม่] จัดกลุ่มหมวดหมู่ใหญ่
// ==========================================
$cat_settings = ['settings.php', 'user_settings.php', 'settings_api.php', 'all_trash.php', 'expense_settings.php', 'budget_settings.php', 'objective_settings.php'];
$cat_construction = ['projects.php', 'add_project.php', 'edit_project.php', 'detail_project.php', 'view_milstones.php', 'add_milestone.php', 'edit_milestone.php'];
// อื่นๆ คือ cat_system

$active_cat = 'system'; 
if (in_array($current_page, $cat_settings)) $active_cat = 'settings';
if (in_array($current_page, $cat_construction)) $active_cat = 'construction';

// Colorful Theme - per-category accent colors
$theme_colors = [
    'system'       => ['nav_active_bg' => 'bg-blue-600/20', 'nav_active_text' => 'text-blue-300', 'nav_active_border' => 'border-blue-500', 'section_title' => 'text-blue-400', 'topnav_active' => 'bg-blue-600 text-white shadow-md shadow-blue-600/30', 'submenu_indicator' => 'bg-blue-400'],
    'construction' => ['nav_active_bg' => 'bg-emerald-600/20', 'nav_active_text' => 'text-emerald-300', 'nav_active_border' => 'border-emerald-500', 'section_title' => 'text-emerald-400', 'topnav_active' => 'bg-emerald-600 text-white shadow-md shadow-emerald-600/30', 'submenu_indicator' => 'bg-emerald-400'],
    'settings'     => ['nav_active_bg' => 'bg-slate-800', 'nav_active_text' => 'text-white', 'nav_active_border' => 'border-slate-500', 'section_title' => 'text-slate-400', 'topnav_active' => 'bg-slate-800 text-white shadow-md shadow-black/20', 'submenu_indicator' => 'bg-slate-500'],
];
$tc = $theme_colors[$active_cat];

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VIPPhone | Management</title>

    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="assets/images/vip-logo.svg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.css">

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.js"></script>

    <style>
        body {
            font-family: 'Sarabun', sans-serif;
        }

        #sidebar {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        #sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }
        #sidebar-nav::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 10px;
        }

        @media (max-width: 768px) {
            #sidebar {
                position: fixed;
                left: -100%;
                z-index: 100;
            }

            #sidebar.open {
                left: 0;
            }
        }

        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }

        .submenu-active {
            color: #94a3b8 !important;
            background: rgba(30, 41, 59, 0.5);
        }

        /* === Premium Micro-interactions === */
        .nav-item {
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .nav-item:hover {
            transform: translateX(2px);
        }
        .nav-item:active {
            transform: scale(0.98);
        }

        .submenu-link {
            transition: all 0.2s ease;
        }
        .submenu-link:hover {
            transform: translateX(3px);
        }

        .sidebar-icon {
            transition: transform 0.2s ease;
        }
        .nav-item:hover .sidebar-icon {
            transform: scale(1.1);
        }

        .topnav-tab {
            position: relative;
            transition: all 0.2s ease;
        }
        .topnav-tab::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: currentColor;
            transition: all 0.2s ease;
            transform: translateX(-50%);
            opacity: 0;
        }
        .topnav-tab:hover::after {
            width: 60%;
            opacity: 0.5;
        }
        .topnav-tab.active::after {
            width: 80%;
            opacity: 1;
        }

        .logo-container {
            transition: all 0.3s ease;
        }
        .logo-container:hover {
            transform: scale(1.05);
        }
        .logo-container:active {
            transform: scale(0.95);
        }

        .avatar-hover {
            transition: all 0.2s ease;
        }
        .avatar-hover:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        }

        @keyframes shimmer {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }
        .btn-logout {
            position: relative;
            overflow: hidden;
        }
        .btn-logout::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s ease;
        }
        .btn-logout:hover::before {
            left: 100%;
        }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-slide-in {
            animation: fadeSlideIn 0.2s ease-out;
        }


    </style>
</head>

<body class="bg-slate-100 flex h-screen overflow-hidden">

    <div id="sidebar-overlay"
        class="fixed inset-0 bg-black/50 z-[90] hidden opacity-0 transition-opacity duration-300 md:hidden"
        onclick="toggleSidebar()"></div>

    <aside id="sidebar"
        class="w-60 bg-slate-900 text-slate-300 flex flex-col shrink-0 h-full shadow-lg md:shadow-none">
        <div class="p-6 bg-slate-950 flex items-center justify-between border-b border-slate-800">
            <a href="index.php" class="flex items-center gap-3 logo-container">
                <div class="bg-white p-2 rounded-lg shadow-lg shadow-black/20 transition-all">
                    <img src="assets/images/vip-logo.svg" alt="VIPPhone" class="h-7 w-auto" />
                </div>
                <span class="text-xl font-extrabold text-white tracking-tight">VIPPhone</span>
            </a>
            <button onclick="toggleSidebar()" class="md:hidden text-slate-400 hover:text-white transition-all hover:scale-110 active:scale-90">
                <i class="fas fa-times text-2xl"></i>
            </button>
        </div>

        <nav id="sidebar-nav" class="flex-1 p-4 space-y-1 overflow-y-auto">

            <?php if ($active_cat == 'system'): ?>
                <p class="px-3 text-[10px] font-bold <?= $tc['section_title'] ?> uppercase tracking-[2px] mb-2">Management System</p>
                <a href="index.php"
                    class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo ($current_page == 'index.php') ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] . ' shadow-lg shadow-black/20' : 'hover:bg-slate-800'; ?>">
                    <i class="sidebar-icon fas fa-th-large w-5 <?php echo ($current_page == 'index.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                    <span class="font-medium">จัดการเอกสาร</span>
                </a>

                <?php if (can('docs')): ?>
                    <div class="space-y-1">
                        <button onclick="toggleSubmenu('doc-submenu')"
                            class="nav-item flex items-center justify-between w-full p-3 rounded-xl transition-all <?php echo $is_list_active ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                            <div class="flex items-center gap-3">
                                <i class="sidebar-icon fas fa-list w-5 text-slate-400"></i>
                                <span class="font-medium">รายการเอกสาร</span>
                            </div>
                            <i id="arrow-doc-submenu"
                                class="fas fa-chevron-down text-[10px] transition-all duration-300 <?php echo $is_list_active ? 'rotate-180' : ''; ?>"></i>
                        </button>

                        <div id="doc-submenu"
                            class="<?php echo $is_list_active ? '' : 'hidden'; ?> ml-6 mt-1 border-l-2 border-slate-800 space-y-1">
                            <a href="doc_list.php"
                                class="submenu-link group relative flex items-center gap-3 py-2 px-4 transition-all duration-200 <?php echo $is_quotation_active ? 'text-slate-400 bg-slate-500/10' : 'text-slate-500 hover:text-slate-200'; ?>">
                                <span class="absolute -left-[2px] w-[2px] h-6 <?= $tc['submenu_indicator'] ?> transition-all duration-200 <?php echo $is_quotation_active ? 'opacity-100' : 'opacity-0 group-hover:opacity-50'; ?>"></span>
                                <i class="fas fa-file-invoice text-[10px]"></i>
                                <span class="text-sm font-medium">ใบเสนอราคา</span>
                            </a>
                            <a href="pr_list.php"
                                class="submenu-link group relative flex items-center gap-3 py-2 px-4 transition-all duration-200 <?php echo $is_pr_active ? 'text-slate-400 bg-slate-500/10' : 'text-slate-500 hover:text-slate-200'; ?>">
                                <span class="absolute -left-[2px] w-[2px] h-6 <?= $tc['submenu_indicator'] ?> transition-all duration-200 <?php echo $is_pr_active ? 'opacity-100' : 'opacity-0 group-hover:opacity-50'; ?>"></span>
                                <i class="fas fa-cart-plus text-[10px]"></i>
                                <span class="text-sm font-medium">ใบขอซื้อ</span>
                            </a>
                            <a href="po_list.php"
                                class="submenu-link group relative flex items-center gap-3 py-2 px-4 transition-all duration-200 <?php echo $is_po_active ? 'text-slate-400 bg-slate-500/10' : 'text-slate-500 hover:text-slate-200'; ?>">
                                <span class="absolute -left-[2px] w-[2px] h-6 <?= $tc['submenu_indicator'] ?> transition-all duration-200 <?php echo $is_po_active ? 'opacity-100' : 'opacity-0 group-hover:opacity-50'; ?>"></span>
                                <i class="fas fa-file-signature text-[10px]"></i>
                                <span class="text-sm font-medium">ใบสั่งซื้อ (PO)</span>
                            </a>
                            <a href="invoice_list.php"
                                class="submenu-link group relative flex items-center gap-3 py-2 px-4 transition-all duration-200 <?php echo $is_invoice_active ? 'text-slate-400 bg-slate-500/10' : 'text-slate-500 hover:text-slate-200'; ?>">
                                <span class="absolute -left-[2px] w-[2px] h-6 <?= $tc['submenu_indicator'] ?> transition-all duration-200 <?php echo $is_invoice_active ? 'opacity-100' : 'opacity-0 group-hover:opacity-50'; ?>"></span>
                                <i class="fas fa-file-invoice text-[10px]"></i>
                                <span class="text-sm font-medium">ใบแจ้งหนี้</span>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (can('compare')): ?>
                    <a href="compare.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'compare.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] . ' shadow-lg shadow-black/20' : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-exchange-alt w-5 <?php echo ($current_page == 'compare.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">เปรียบเทียบราคา</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($active_cat == 'construction'): ?>
                <p class="px-3 text-[10px] font-bold <?= $tc['section_title'] ?> uppercase tracking-[2px] mb-2">Construction</p>
                <?php if (can('projects')): ?>
                    <a href="projects.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $is_construction_group ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] . ' shadow-lg shadow-black/20' : 'hover:bg-slate-800'; ?>">                            <i class="sidebar-icon fas fa-tasks w-5 <?php echo $is_construction_group ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">จัดการงวดงาน</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($active_cat == 'settings'): ?>
                <p class="px-3 text-[10px] font-bold <?= $tc['section_title'] ?> uppercase tracking-[2px] mb-2">Settings</p>
                <?php if (can('setup')): ?>
                    <a href="settings.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'settings.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-cog w-5 <?php echo ($current_page == 'settings.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่าระบบ</span>
                    </a>
                    <a href="user_settings.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'user_settings.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-user-shield w-5 <?php echo ($current_page == 'user_settings.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่าผู้ใช้งาน</span>
                    </a>
                    <a href="settings_api.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'settings_api.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-code w-5 <?php echo ($current_page == 'settings_api.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่า API</span>
                    </a>
                    <a href="expense_settings.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'expense_settings.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-file-invoice-dollar w-5 <?php echo ($current_page == 'expense_settings.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่าหมวดค่าใช้จ่าย</span>
                    </a>
                    <a href="budget_settings.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'budget_settings.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-coins w-5 <?php echo ($current_page == 'budget_settings.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่าประเภทงบประมาณ</span>
                    </a>
                     <a href="objective_settings.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'objective_settings.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-bullseye w-5 <?php echo ($current_page == 'objective_settings.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ตั้งค่าวัตถุประสงค์</span>
                    </a>
                <?php endif; ?>

                <?php if (can('trash')): ?>
                    <a href="all_trash.php"
                        class="nav-item flex items-center gap-3 p-3 rounded-xl transition-all <?php echo $current_page == 'all_trash.php' ? $tc['nav_active_bg'] . ' ' . $tc['nav_active_text'] : 'hover:bg-slate-800'; ?>">
                        <i class="sidebar-icon fas fa-trash-alt w-5 <?php echo ($current_page == 'all_trash.php') ? 'text-white' : 'text-slate-400'; ?>"></i>
                        <span class="font-medium">ถังขยะ</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="p-4 bg-slate-950 border-t border-slate-800">
            <div class="flex items-center gap-3 mb-4 px-2">
                <div
                    class="avatar-hover w-10 h-10 bg-slate-700 rounded-xl flex items-center justify-center text-sm font-bold text-white shadow-inner uppercase">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-bold truncate text-white">
                        <?php echo $_SESSION['username'] ?? 'Administrator'; ?>
                    </p>
                    <p class="text-[10px] text-slate-400 uppercase font-bold"><?php echo $user_role; ?></p>
                </div>
            </div>
            <a href="logout.php"
                class="btn-logout flex items-center justify-center gap-2 w-full py-2.5 bg-red-500/10 text-red-500 rounded-xl text-sm font-bold hover:bg-red-500 hover:text-white transition-all active:scale-[0.98]">
                <i class="fas fa-power-off text-xs"></i> ออกจากระบบ
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col min-w-0 overflow-hidden">
        <header class="bg-white border-b border-slate-200 h-16 flex items-center justify-between px-4 md:px-8 shrink-0">
            <div class="flex items-center gap-4">
                <button onclick="toggleSidebar()"
                    class="md:hidden w-10 h-10 flex items-center justify-center text-slate-600 hover:bg-slate-100 rounded-lg active:scale-95 transition-all">
                    <i class="fas fa-bars text-xl"></i>
                </button>
                <div class="flex h-16 items-center bg-white border-b border-slate-200 overflow-x-auto overflow-y-hidden scrollbar-none">
                    
                    <?php if ($user_role !== 'staff' && (can('docs') || $user_role == 'admin')): ?>
                    <a href="index.php" class="topnav-tab h-full flex items-center px-4 md:px-8 text-[12px] md:text-sm font-bold border-r border-slate-200 transition-all whitespace-nowrap <?php echo $active_cat == 'system' ? $theme_colors['system']['topnav_active'] . ' active' : 'bg-white text-slate-600 hover:bg-slate-50'; ?>">
                        <i class="fas fa-th-large mr-2"></i>จัดการเอกสาร
                    </a>
                    <?php endif; ?>

                    <?php if (can('projects')): ?>
                    <a href="projects.php" class="topnav-tab h-full flex items-center px-4 md:px-8 text-[12px] md:text-sm font-bold border-r border-slate-200 transition-all whitespace-nowrap <?php echo $active_cat == 'construction' ? $theme_colors['construction']['topnav_active'] . ' active' : 'bg-white text-slate-600 hover:bg-slate-50'; ?>">
                        <i class="fas fa-hammer mr-2"></i>หมวดก่อสร้าง
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($user_role !== 'staff' && can('setup')): ?>
                    <a href="settings.php" class="topnav-tab h-full flex items-center px-4 md:px-8 text-[12px] md:text-sm font-bold border-r border-slate-200 transition-all whitespace-nowrap <?php echo $active_cat == 'settings' ? $theme_colors['settings']['topnav_active'] . ' active' : 'bg-white text-slate-600 hover:bg-slate-50'; ?>">
                        <i class="fas fa-cog mr-2"></i>ตั้งค่า
                    </a>
                    <?php endif; ?>
                </div>            </div>

            <div class="flex items-center gap-3">
    <div class="hidden md:block text-right">
        <div class="flex items-center justify-end gap-2 mb-0.5">
            <span class="text-[10px] bg-slate-700/50 text-slate-300 px-1.5 py-0.5 rounded font-black uppercase">
                <?= $_SESSION['role'] ?? 'Guest'; ?>
            </span>
            <p class="text-sm font-black text-slate-700">
                <?= $_SESSION['user_name'] ?? 'Guest User'; ?>
            </p>
        </div>

        <div class="flex items-center justify-end gap-2 text-[10px] text-slate-400 font-medium">
            <span>@<?= $_SESSION['user'] ?? '-'; ?></span>
            <span class="text-slate-300">|</span>
            <span>UID: <span class="text-slate-500 font-bold"><?= $_SESSION['user_id'] ?? '-'; ?></span></span>
            
            <?php if (!empty($_SESSION['sup_id'])): ?>
                <span class="text-slate-300">|</span>
                <span class="text-emerald-500 font-bold">SUP: <?= $_SESSION['sup_id']; ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>
        </header>

        <div class="flex-1 overflow-y-auto p-4 md:p-6 bg-slate-50">