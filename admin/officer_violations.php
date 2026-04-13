<?php
include '../includes/config.php';
include '../includes/database.php';
include '../includes/auth.php';
include '../includes/functions.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: officers.php");
    exit;
}

$database = new Database();
$db = $database->getConnection();

$officer_id = $_GET['id'];

// جلب بيانات العون
$officer_query = "SELECT * FROM officers WHERE id = :id AND admin_id = :admin_id";
$officer_stmt = $db->prepare($officer_query);
$officer_stmt->bindParam(":id", $officer_id);
$officer_stmt->bindParam(":admin_id", $_SESSION['user_cin']);
$officer_stmt->execute();
$officer = $officer_stmt->fetch(PDO::FETCH_ASSOC);

if (!$officer) {
    header("Location: officers.php");
    exit;
}

// جلب مخالفات العون
$violations_query = "SELECT v.*, u.name as user_name, vt.name as violation_type_name 
                     FROM violations v 
                     JOIN users u ON v.user_cin = u.cin 
                     JOIN violation_types vt ON v.violation_type_id = vt.id 
                     WHERE v.officer_id = :officer_id 
                     ORDER BY v.violation_date DESC";
$violations_stmt = $db->prepare($violations_query);
$violations_stmt->bindParam(":officer_id", $officer_id);
$violations_stmt->execute();
$violations = $violations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مخالفات العون - <?php echo $officer['name']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include 'sidebar_admin.php'; ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div>
                <h1 class="h2">
                    <i class="fas fa-list"></i>
                    مخالفات العون: <?php echo $officer['name']; ?>
                </h1>
                <p class="text-muted mb-0">
                    <i class="fas fa-id-badge"></i> رقم الشارة: <?php echo $officer['badge_number']; ?> | 
                    <i class="fas fa-building"></i> <?php echo $officer['department']; ?>
                </p>
            </div>
            <a href="officers.php" class="btn btn-secondary">
                <i class="fas fa-arrow-right"></i> العودة للأعوان
            </a>
        </div>

        <div class="card main-card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>رقم المخالفة</th>
                                <th>المستخدم</th>
                                <th>نوع المخالفة</th>
                                <th>لوحة المركبة</th>
                                <th>التاريخ</th>
                                <th>المبلغ</th>
                                <th>الحالة</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($violations as $violation): ?>
                            <tr>
                                <td><strong><?php echo $violation['violation_number']; ?></strong></td>
                                <td><?php echo $violation['user_name']; ?></td>
                                <td><?php echo $violation['violation_type_name']; ?></td>
                                <td><span class="badge bg-secondary"><?php echo $violation['vehicle_plate']; ?></span></td>
                                <td><?php echo formatArabicDate($violation['violation_date']); ?></td>
                                <td>
                                    <span class="badge bg-danger">
                                        <?php echo number_format($violation['final_amount'], 2); ?> <?php echo CURRENCY; ?>
                                    </span>
                                </td>
                                <td><?php echo getStatusBadge($violation['status']); ?></td>
                                <td>
                                    <a href="../user/violation_details.php?id=<?php echo $violation['id']; ?>" 
                                       target="_blank" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>