<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
$auth->redirectIfNotAdmin();

$database = new Database();
$db = $database->getConnection();

// معالجة طلب التصدير
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_type'])) {
    $export_type = sanitizeInput($_POST['export_type'] ?? '');
    $format = sanitizeInput($_POST['format'] ?? '');
    
    $allowed_types = ['all', 'filtered'];
    $allowed_formats = ['excel', 'csv', 'pdf', 'json'];
    
    if (!in_array($export_type, $allowed_types)) {
        http_response_code(400);
        header("Location: export_users.php?error=نوع التصدير غير صالح");
        exit;
    }
    if (!in_array($format, $allowed_formats)) {
        http_response_code(400);
        header("Location: export_users.php?error=صيغة التصدير غير صالحة");
        exit;
    }
    
    // بناء الاستعلام بناءً على نوع التصدير
    $query = "SELECT * FROM users WHERE 1=1";
    $params = [];
    
    if ($export_type === 'filtered') {
        $search = $_POST['search'] ?? '';
        $user_type = $_POST['user_type'] ?? '';
        
        if (!empty($search)) {
            $query .= " AND (name LIKE :search OR cin LIKE :search OR email LIKE :search OR phone LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        if (!empty($user_type)) {
            $query .= " AND user_type = :user_type";
            $params[':user_type'] = $user_type;
        }
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تصدير البيانات حسب الصيغة المطلوبة
    switch ($format) {
        case 'excel':
            exportToExcel($users);
            break;
        case 'csv':
            exportToCSV($users);
            break;
        case 'pdf':
            exportToPDF($users);
            break;
        case 'json':
            exportToJSON($users);
            break;
    }
    exit;
}

// دوال التصدير
function exportToExcel($users) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "<html xmlns:o=\"urn:schemas-microsoft-com:office:office\" xmlns:x=\"urn:schemas-microsoft-com:office:excel\" xmlns=\"http://www.w3.org/TR/REC-html40\">";
    echo "<head>";
    echo "<meta charset=\"UTF-8\">";
    echo "<!--[if gte mso 9]>";
    echo "<xml>";
    echo "<x:ExcelWorkbook>";
    echo "<x:ExcelWorksheets>";
    echo "<x:ExcelWorksheet>";
    echo "<x:Name>المستخدمين</x:Name>";
    echo "<x:WorksheetOptions>";
    echo "<x:DisplayGridlines/>";
    echo "</x:WorksheetOptions>";
    echo "</x:ExcelWorksheet>";
    echo "</x:ExcelWorksheets>";
    echo "</x:ExcelWorkbook>";
    echo "</xml>";
    echo "<![endif]-->";
    echo "</head>";
    echo "<body dir=\"rtl\">";
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background-color: #f8f9fa; font-weight: bold;'>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>الاسم</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>رقم البطاقة</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>رخصة القيادة</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>البريد الإلكتروني</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>الهاتف</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>النوع</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>العنوان</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>المدينة</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>تاريخ التسجيل</th>";
    echo "</tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($user['name']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . $user['cin'] . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['num_driving'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['email'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['phone'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['user_type'] === 'driver' ? 'سائق' : 'مواطن') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['address'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['city'] ?? '-') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . $user['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='margin-top: 20px; padding: 10px; background-color: #f8f9fa;'>";
    echo "<strong>إجمالي المستخدمين:</strong> " . count($users) . " مستخدم<br>";
    echo "<strong>تاريخ التصدير:</strong> " . date('Y-m-d H:i:s') . "<br>";
    echo "<strong>النظام:</strong> نظام المخالفات المرورية";
    echo "</div>";
    
    echo "</body></html>";
}

function exportToCSV($users) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // إضافة BOM للدعم الكامل للعربية في Excel
    fwrite($output, "\xEF\xBB\xBF");
    
    // كتابة رأس الملف
    fputcsv($output, [
        'الاسم',
        'رقم البطاقة',
        'رخصة القيادة', 
        'البريد الإلكتروني',
        'الهاتف',
        'النوع',
        'العنوان',
        'المدينة',
        'تاريخ التسجيل'
    ]);
    
    // كتابة البيانات
    foreach ($users as $user) {
        fputcsv($output, [
            $user['name'],
            $user['cin'],
            $user['num_driving'] ?? '',
            $user['email'] ?? '',
            $user['phone'] ?? '',
            $user['user_type'] === 'driver' ? 'سائق' : 'مواطن',
            $user['address'] ?? '',
            $user['city'] ?? '',
            $user['created_at']
        ]);
    }
    
    fclose($output);
}

function exportToPDF($users) {
    // بدلاً من TCPDF، سنقوم بإنشاء HTML يمكن تحويله لـ PDF لاحقاً
    // أو يمكنك تثبيت TCPDF يدوياً
    
    header('Content-Type: text/html; charset=utf-8');
    
    $html = '
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <title>تقرير المستخدمين</title>
        <style>
            body { font-family: "DejaVu Sans", "Arial", sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 10px; }
            .header h1 { color: #2c3e50; margin: 0; }
            .header p { color: #7f8c8d; margin: 5px 0; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background-color: #34495e; color: white; padding: 12px; text-align: right; border: 1px solid #ddd; }
            td { padding: 10px; border: 1px solid #ddd; text-align: right; }
            tr:nth-child(even) { background-color: #f8f9fa; }
            .summary { background-color: #ecf0f1; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
            .footer { text-align: center; margin-top: 30px; padding-top: 10px; border-top: 1px solid #ddd; color: #7f8c8d; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>تقرير المستخدمين</h1>
            <p>نظام المخالفات المرورية</p>
            <p>تاريخ التصدير: ' . date('Y-m-d H:i:s') . '</p>
        </div>
        
        <div class="summary">
            <strong>إجمالي المستخدمين:</strong> ' . count($users) . ' مستخدم
        </div>
        
        <table>
            <tr>
                <th>الاسم</th>
                <th>رقم البطاقة</th>
                <th>رخصة القيادة</th>
                <th>البريد الإلكتروني</th>
                <th>الهاتف</th>
                <th>النوع</th>
                <th>تاريخ التسجيل</th>
            </tr>';
    
    foreach ($users as $user) {
        $html .= '
            <tr>
                <td>' . htmlspecialchars($user['name']) . '</td>
                <td>' . $user['cin'] . '</td>
                <td>' . ($user['num_driving'] ?? '-') . '</td>
                <td>' . ($user['email'] ?? '-') . '</td>
                <td>' . ($user['phone'] ?? '-') . '</td>
                <td>' . ($user['user_type'] === 'driver' ? 'سائق' : 'مواطن') . '</td>
                <td>' . $user['created_at'] . '</td>
            </tr>';
    }
    
    $html .= '
        </table>
        
        <div class="footer">
            <p>تم إنشاء هذا التقرير تلقائياً من قبل نظام المخالفات المرورية</p>
        </div>
    </body>
    </html>';
    
    // يمكنك حفظ هذا HTML كملف أو استخدام خدمة تحويل HTML إلى PDF
    // في هذه الحالة سنعرضه للمستخدم مع رسالة توضيحية
    echo $html;
    echo '<script>
        setTimeout(function() {
            alert("لتصدير كملف PDF، يرجى استخدام خاصية الطباعة في المتصفح واختيار حفظ كـ PDF");
            window.print();
        }, 1000);
    </script>';
}

function exportToJSON($users) {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="users_' . date('Y-m-d') . '.json"');
    
    $export_data = [
        'export_info' => [
            'system' => 'نظام المخالفات المرورية',
            'export_date' => date('Y-m-d H:i:s'),
            'total_users' => count($users),
            'version' => '1.0'
        ],
        'users' => $users
    ];
    
    echo json_encode($export_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

// جلب بيانات المستخدمين للعرض
$search = $_GET['search'] ?? '';
$user_type = $_GET['user_type'] ?? '';

$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (name LIKE :search OR cin LIKE :search OR email LIKE :search OR phone LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($user_type)) {
    $query .= " AND user_type = :user_type";
    $params[':user_type'] = $user_type;
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تصدير المستخدمين - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/admin-style.css" rel="stylesheet">
    <style>
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            right: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: #2c3e50;
            color: white;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar.hidden {
            right: -280px;
        }

        .sidebar-header {
            padding: 25px 20px;
            background: #34495e;
            border-bottom: 1px solid #4a6572;
        }

        .user-info {
            text-align: center;
        }

        .user-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            font-size: 1.8rem;
            color: white;
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            background-size: cover;
            background-position: center;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .nav-item {
            margin-bottom: 5px;
        }

        .nav-link {
            color: #bdc3c7;
            padding: 12px 25px;
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            position: relative;
        }

        .nav-link:hover, .nav-link.active {
            background: linear-gradient(90deg, rgba(52, 152, 219, 0.1) 0%, rgba(52, 152, 219, 0.2) 100%);
            color: white;
            border-right: 3px solid #3498db;
            transform: translateX(-5px);
        }

        .nav-link i {
            margin-left: 10px;
            width: 20px;
            text-align: center;
            transition: transform 0.3s ease;
        }

        .nav-link:hover i {
            transform: scale(1.1);
        }

        .main-content {
            margin-right: 280px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }

        .main-content.expanded {
            margin-right: 0;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                right: -100%;
            }
            .sidebar.open {
                right: 0;
            }
            .main-content {
                margin-right: 0;
            }
        }

        .main-header {
            background: white;
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .menu-toggle {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #2c3e50;
            cursor: pointer;
            display: flex !important;
            align-items: center;
            transition: color 0.3s ease;
        }

        .menu-toggle:hover {
            color: #3498db;
        }

        .dashboard-content {
            padding: 30px;
            min-height: calc(100vh - 80px);
        }

        /* Custom Styles for Export Page */
        .export-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .export-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            border: none;
            padding: 20px;
            font-weight: bold;
        }

        .format-option {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
            height: 100%;
        }

        .format-option:hover {
            border-color: #3498db;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.2);
        }

        .format-option.selected {
            border-color: #3498db;
            background: rgba(52, 152, 219, 0.1);
        }

        .format-icon {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #3498db;
        }

        .format-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .format-desc {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .preview-card {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            background: #f8f9fa;
        }

        .preview-table {
            width: 100%;
            font-size: 0.9rem;
        }

        .preview-table th {
            background: #e9ecef;
            padding: 10px;
            text-align: right;
            border: 1px solid #dee2e6;
        }

        .preview-table td {
            padding: 8px;
            border: 1px solid #dee2e6;
            text-align: right;
        }

        .stats-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
        }

        .export-type-btn {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
            height: 100%;
        }

        .export-type-btn:hover {
            border-color: #3498db;
        }

        .export-type-btn.selected {
            border-color: #3498db;
            background: rgba(52, 152, 219, 0.1);
        }

        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .loading-spinner {
            color: white;
            text-align: center;
        }

        .pdf-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            padding: 10px;
            margin-top: 10px;
            font-size: 0.85rem;
            color: #856404;
        }
    </style>
</head>
<body class="admin-body">
    <?php include 'sidebar_admin.php'; ?>

    <div class="main-content" id="mainContent">
        <header class="main-header">
            <div class="d-flex justify-content-between align-items-center">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="fas fa-bars me-2"></i>
                    <span>القائمة</span>
                </button>
                <div>
                    <h4 class="mb-0">تصدير المستخدمين</h4>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="dashboard.php">لوحة التحكم</a></li>
                            <li class="breadcrumb-item"><a href="users.php">المستخدمين</a></li>
                            <li class="breadcrumb-item active">تصدير المستخدمين</li>
                        </ol>
                    </nav>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <!-- Export Options -->
            <div class="export-card">
                <div class="card-header">
                    <i class="fas fa-download me-2"></i>خيارات التصدير
                </div>
                <div class="card-body">
                    <form id="exportForm" method="POST">
                        <!-- Export Type Selection -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="mb-3">نوع البيانات المراد تصديرها:</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="export-type-btn" onclick="selectExportType('all')">
                                            <input type="radio" name="export_type" value="all" id="all_data" checked hidden>
                                            <i class="fas fa-database fa-2x text-primary mb-2"></i>
                                            <div class="format-name">جميع البيانات</div>
                                            <div class="format-desc">تصدير جميع المستخدمين</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="export-type-btn" onclick="selectExportType('filtered')">
                                            <input type="radio" name="export_type" value="filtered" id="filtered_data" hidden>
                                            <i class="fas fa-filter fa-2x text-warning mb-2"></i>
                                            <div class="format-name">بيانات مصفاة</div>
                                            <div class="format-desc">تصدير المستخدمين المصفاة</div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="export-type-btn" onclick="selectExportType('current')">
                                            <input type="radio" name="export_type" value="current" id="current_data" hidden>
                                            <i class="fas fa-list fa-2x text-success mb-2"></i>
                                            <div class="format-name">القائمة الحالية</div>
                                            <div class="format-desc">تصدير المستخدمين المعروضين</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filters (Hidden by Default) -->
                        <div id="filtersSection" class="row mb-4" style="display: none;">
                            <div class="col-12">
                                <h6 class="mb-3">تصفية البيانات:</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <input type="text" name="search" class="form-control" 
                                               placeholder="ابحث بالاسم، CIN، البريد الإلكتروني، أو الهاتف..."
                                               value="<?php echo htmlspecialchars($search); ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <select name="user_type" class="form-select">
                                            <option value="">جميع الأنواع</option>
                                            <option value="citizen" <?php echo $user_type == 'citizen' ? 'selected' : ''; ?>>مواطن</option>
                                            <option value="driver" <?php echo $user_type == 'driver' ? 'selected' : ''; ?>>سائق</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-outline-primary w-100" onclick="applyFilters()">
                                            <i class="fas fa-filter me-1"></i>تطبيق
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Format Selection -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h6 class="mb-3">اختر صيغة التصدير:</h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="format-option" onclick="selectFormat('excel')">
                                            <input type="radio" name="format" value="excel" id="excel_format" checked hidden>
                                            <div class="format-icon">
                                                <i class="fas fa-file-excel"></i>
                                            </div>
                                            <div class="format-name">Excel</div>
                                            <div class="format-desc">ملف جدول بيانات</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="format-option" onclick="selectFormat('csv')">
                                            <input type="radio" name="format" value="csv" id="csv_format" hidden>
                                            <div class="format-icon">
                                                <i class="fas fa-file-csv"></i>
                                            </div>
                                            <div class="format-name">CSV</div>
                                            <div class="format-desc">ملف نصي مفصول بفواصل</div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="format-option" onclick="selectFormat('pdf')">
                                            <input type="radio" name="format" value="pdf" id="pdf_format" hidden>
                                            <div class="format-icon">
                                                <i class="fas fa-file-pdf"></i>
                                            </div>
                                            <div class="format-name">PDF</div>
                                            <div class="format-desc">ملف مستند محمول</div>
                                            <div class="pdf-warning">
                                                <small><i class="fas fa-info-circle me-1"></i>سيتم فتح التقرير في نافذة جديدة</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="format-option" onclick="selectFormat('json')">
                                            <input type="radio" name="format" value="json" id="json_format" hidden>
                                            <div class="format-icon">
                                                <i class="fas fa-file-code"></i>
                                            </div>
                                            <div class="format-name">JSON</div>
                                            <div class="format-desc">ملف بيانات منظم</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Export Button -->
                        <div class="row">
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-success btn-lg px-5">
                                    <i class="fas fa-download me-2"></i>بدء التصدير
                                </button>
                                <a href="users.php" class="btn btn-outline-secondary btn-lg px-5 ms-2">
                                    <i class="fas fa-arrow-right me-2"></i>العودة
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Data Preview -->
            <div class="export-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-eye me-2"></i>معاينة البيانات
                    </div>
                    <div class="stats-badge">
                        <i class="fas fa-users me-1"></i>
                        <?php echo count($users); ?> مستخدم
                    </div>
                </div>
                <div class="card-body">
                    <div class="preview-card">
                        <?php if (empty($users)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">لا توجد بيانات</h5>
                                <p class="text-muted">لم يتم العثور على مستخدمين مطابقين لمعايير البحث.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="preview-table">
                                    <thead>
                                        <tr>
                                            <th>الاسم</th>
                                            <th>رقم البطاقة</th>
                                            <th>رخصة القيادة</th>
                                            <th>البريد الإلكتروني</th>
                                            <th>الهاتف</th>
                                            <th>النوع</th>
                                            <th>تاريخ التسجيل</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (array_slice($users, 0, 5) as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                                            <td><?php echo $user['cin']; ?></td>
                                            <td><?php echo $user['num_driving'] ?? '-'; ?></td>
                                            <td><?php echo $user['email'] ?? '-'; ?></td>
                                            <td><?php echo $user['phone'] ?? '-'; ?></td>
                                            <td>
                                                <span class="badge <?php echo $user['user_type'] === 'driver' ? 'bg-primary' : 'bg-success'; ?>">
                                                    <?php echo $user['user_type'] === 'driver' ? 'سائق' : 'مواطن'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatArabicDate($user['created_at']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (count($users) > 5): ?>
                                <div class="text-center mt-3">
                                    <span class="text-muted">
                                        عرض 5 من <?php echo count($users); ?> مستخدم
                                    </span>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner">
            <i class="fas fa-spinner fa-spin fa-3x mb-3"></i>
            <h4 class="text-white">جاري التصدير...</h4>
            <p class="text-white">يرجى الانتظار أثناء تجهيز الملف</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let isSidebarHidden = false;
        let hideTimeout;
        let isMouseOverSidebar = false;

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            
            isSidebarHidden = !isSidebarHidden;
            
            if (isSidebarHidden) {
                sidebar.classList.add('hidden');
                mainContent.classList.add('expanded');
            } else {
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
            }
        }

        // تتبع إذا كان المؤشر فوق الشريط
        document.getElementById('sidebar').addEventListener('mouseenter', function() {
            isMouseOverSidebar = true;
            clearTimeout(hideTimeout);
        });

        document.getElementById('sidebar').addEventListener('mouseleave', function() {
            isMouseOverSidebar = false;
            hideTimeout = setTimeout(() => {
                if (!isMouseOverSidebar) {
                    const sidebar = document.getElementById('sidebar');
                    const mainContent = document.getElementById('mainContent');
                    sidebar.classList.add('hidden');
                    mainContent.classList.add('expanded');
                    isSidebarHidden = true;
                }
            }, 500);
        });

        // إظهار الشريط عند الاقتراب من الحافة اليمنى
        document.addEventListener('mousemove', function(event) {
            if (isSidebarHidden && event.clientX > window.innerWidth - 50) {
                const sidebar = document.getElementById('sidebar');
                const mainContent = document.getElementById('mainContent');
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
                isSidebarHidden = false;
                clearTimeout(hideTimeout);
            }
        });

        // دوال التصدير
        function selectExportType(type) {
            // تحديث زر الراديو
            document.getElementById(type + '_data').checked = true;
            
            // تحديث المظهر
            document.querySelectorAll('.export-type-btn').forEach(btn => {
                btn.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // إظهار/إخفاء الفلاتر
            const filtersSection = document.getElementById('filtersSection');
            if (type === 'filtered') {
                filtersSection.style.display = 'block';
            } else {
                filtersSection.style.display = 'none';
            }
        }

        function selectFormat(format) {
            // تحديث زر الراديو
            document.getElementById(format + '_format').checked = true;
            
            // تحديث المظهر
            document.querySelectorAll('.format-option').forEach(option => {
                option.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }

        function applyFilters() {
            // إعادة تحميل الصفحة مع الفلاتر المطبقة
            const search = document.querySelector('input[name="search"]').value;
            const userType = document.querySelector('select[name="user_type"]').value;
            
            let url = 'export_users.php?';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (userType) url += 'user_type=' + encodeURIComponent(userType);
            
            window.location.href = url;
        }

        // معالجة نموذج التصدير
        document.getElementById('exportForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const format = document.querySelector('input[name="format"]:checked').value;
            
            // إظهار شاشة التحميل
            document.getElementById('loadingOverlay').style.display = 'flex';
            
            // إرسال النموذج
            setTimeout(() => {
                this.submit();
            }, 1000);
        });

        // تهيئة الصفحة
        document.addEventListener('DOMContentLoaded', function() {
            // تحديد الخيارات الافتراضية
            selectExportType('all');
            selectFormat('excel');
            
            // إضافة تأثيرات تفاعلية
            document.querySelectorAll('.format-option, .export-type-btn').forEach(element => {
                element.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                element.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('selected')) {
                        this.style.transform = 'translateY(0)';
                    }
                });
            });
        });
    </script>
</body>
</html>