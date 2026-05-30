<?php
include 'includes/config.php';
include 'includes/database.php';
include 'includes/functions.php';

$violations = [];
$search_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cin = sanitizeInput($_POST['cin'] ?? '');
    $num_driving = sanitizeInput($_POST['num_driving'] ?? '');

    if (empty($cin) || empty($num_driving)) {
        $search_error = "يرجى إدخال رقم CIN ورقم رخصة القيادة";
    } elseif (!isValidCIN($cin)) {
        $search_error = "رقم CIN غير صالح (يجب أن يكون 8 أرقام)";
    } else {
        $database = new Database();
        $db = $database->getConnection();

        // البحث عن المستخدم والمخالفات
        $query = "SELECT v.*, u.name as user_name, vt.name as violation_type_name 
                  FROM violations v 
                  INNER JOIN users u ON v.user_cin = u.cin 
                  INNER JOIN violation_types vt ON v.violation_type_id = vt.id 
                  WHERE u.cin = :cin AND u.num_driving = :num_driving";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(":cin", $cin);
        $stmt->bindParam(":num_driving", $num_driving);
        $stmt->execute();
        $violations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    http_response_code(405);
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نتائج البحث - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🚦 <?php echo SITE_NAME; ?></a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">نتائج البحث عن المخالفات</h4>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($search_error)): ?>
                            <div class="alert alert-danger text-center">
                                <h4><i class="fas fa-exclamation-triangle"></i> خطأ</h4>
                                <p class="mb-0"><?php echo $search_error; ?></p>
                            </div>
                        <?php elseif (empty($violations)): ?>
                            <div class="alert alert-info text-center">
                                <h4>🎉 لا توجد مخالفات</h4>
                                <p class="mb-0">لم يتم العثور على أي مخالفات مرورية مرتبطة برقم CIN ورقم رخصة القيادة هذه.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>رقم المخالفة</th>
                                            <th>نوع المخالفة</th>
                                            <th>لوحة المركبة</th>
                                            <th>التاريخ</th>
                                            <th>المبلغ</th>
                                            <th>الحالة</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($violations as $violation): ?>
                                        <tr>
                                            <td><strong><?php echo $violation['violation_number']; ?></strong></td>
                                            <td><?php echo $violation['violation_type_name']; ?></td>
                                            <td><span class="badge bg-secondary"><?php echo $violation['vehicle_plate']; ?></span></td>
                                            <td><?php echo formatDate($violation['violation_date']); ?></td>
                                            <td>
                                                <span class="badge bg-danger fs-6">
                                                    <?php echo number_format($violation['final_amount'], 2); ?> <?php echo CURRENCY; ?>
                                                </span>
                                            </td>
                                            <td><?php echo getStatusBadge($violation['status']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-info-circle"></i>
                                لتسجيل الدخول وإدارة مخالفاتك، يرجى <a href="login.php" class="alert-link">النقر هنا</a>
                            </div>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4">
                            <a href="index.php" class="btn btn-primary btn-lg">🔍 بحث جديد</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>