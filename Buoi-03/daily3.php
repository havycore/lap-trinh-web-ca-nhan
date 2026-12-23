<?php
// Khởi tạo các biến để giữ lại dữ liệu khi có lỗi (Yêu cầu 4)
$hoTen = '';
$email = '';
$chuDe = 'Hỗ trợ kỹ thuật';
$noiDung = '';

$errors = [];
$successMessage = '';
$uploadedImagePath = '';

// Xử lý khi người dùng bấm nút Gửi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $hoTen   = trim($_POST['ho_ten'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $chuDe   = $_POST['chu_de'] ?? 'Hỗ trợ kỹ thuật';
    $noiDung = trim($_POST['noi_dung'] ?? '');

    // --- YÊU CẦU 2: Kiểm tra họ tên và nội dung không rỗng ---
    if ($hoTen === '') {
        $errors['ho_ten'] = 'Vui lòng nhập họ tên.';
    }
    if ($noiDung === '') {
        $errors['noi_dung'] = 'Vui lòng nhập nội dung.';
    }

    // --- YÊU CẦU 3: Kiểm tra email đúng định dạng ---
    if ($email === '') {
        $errors['email'] = 'Vui lòng nhập email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không đúng định dạng (ví dụ: ten@gmail.com).';
    }

    // --- YÊU CẦU 1: 3 kiểm tra bắt buộc cho Upload ảnh đại diện ---
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
    $maxFileSize = 2 * 1024 * 1024; // Tối đa 2MB

    // Kiểm tra 1: Đã chọn file và quá trình upload không bị lỗi
    if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors['avatar'] = 'Vui lòng chọn ảnh đại diện.';
    } elseif ($_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
        $errors['avatar'] = 'Có lỗi xảy ra trong quá trình tải file lên.';
    } else {
        $fileTmpPath = $_FILES['avatar']['tmp_name'];
        $fileName    = $_FILES['avatar']['name'];
        $fileSize    = $_FILES['avatar']['size'];
        $fileExt     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        // Kiểm tra 2: Đúng định dạng file ảnh cho phép (và đúng cấu trúc ảnh thật)
        if (!in_array($fileExt, $allowedExtensions) || @getimagesize($fileTmpPath) === false) {
            $errors['avatar'] = 'Chỉ chấp nhận file ảnh có định dạng JPG, JPEG, PNG hoặc GIF.';
        }
        // Kiểm tra 3: Dung lượng file không vượt quá giới hạn (2MB)
        elseif ($fileSize > $maxFileSize) {
            $errors['avatar'] = 'Dung lượng ảnh không được vượt quá 2MB.';
        }
    }

    // --- YÊU CẦU 5: Nếu tất cả hợp lệ -> Lưu ảnh và hiển thị thông báo thành công ---
    if (empty($errors)) {
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // Tự tạo thư mục uploads nếu chưa có
        }

        // Đổi tên file để tránh trùng lặp
        $newFileName = uniqid('avatar_', true) . '.' . $fileExt;
        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $uploadedImagePath = $destPath;
            $successMessage = 'Gửi thông tin thành công! Cảm ơn ' . htmlspecialchars($hoTen) . ' đã liên hệ.';

            // Lưu lại dữ liệu để hiển thị xác nhận rồi reset form
            $submittedData = [
                'ho_ten'   => $hoTen,
                'email'    => $email,
                'chu_de'   => $chuDe,
                'noi_dung' => $noiDung
            ];

            // Xóa trắng form sau khi gửi thành công
            $hoTen = '';
            $email = '';
            $chuDe = 'Hỗ trợ kỹ thuật';
            $noiDung = '';
        } else {
            $errors['avatar'] = 'Không thể lưu file ảnh lên máy chủ.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Liên Hệ & Upload Ảnh Đại Diện</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body {
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            padding: 40px 15px;
            margin: 0;
        }
        .form-container {
            background: #fff;
            padding: 28px 32px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            width: 100%;
            max-width: 520px;
        }
        h2 { margin: 0 0 6px; color: #222; }
        .subtitle { margin: 0 0 20px; color: #666; font-size: 14px; }
        .form-group { margin-bottom: 16px; }
        label {
            display: block;
            font-weight: bold;
            margin-bottom: 6px;
            color: #333;
            font-size: 14px;
        }
        input[type="text"],
        input[type="email"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }
        textarea { resize: vertical; min-height: 100px; }
        .error-text {
            color: #d93025;
            font-size: 13px;
            margin-top: 5px;
            display: block;
        }
        .input-error { border-color: #d93025 !important; }
        .alert-success {
            background-color: #e6f4ea;
            border: 1px solid #34a853;
            color: #137333;
            padding: 14px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .preview-box {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px dashed #34a853;
        }
        .preview-box img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 50%;
            margin-top: 8px;
            border: 2px solid #34a853;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #1a73e8;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover { background-color: #1557b0; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Liên hệ</h2>
    <p class="subtitle">Vui lòng nhập đầy đủ thông tin bên dưới.</p>

    <?php if ($successMessage): ?>
        <div class="alert-success">
            <strong><?= $successMessage ?></strong>
            <div class="preview-box">
                <div><strong>Chủ đề:</strong> <?= htmlspecialchars($submittedData['chu_de']) ?></div>
                <div><strong>Email:</strong> <?= htmlspecialchars($submittedData['email']) ?></div>
                <div><strong>Nội dung:</strong> <?= nl2br(htmlspecialchars($submittedData['noi_dung'])) ?></div>
                <?php if ($uploadedImagePath): ?>
                    <div>
                        <strong>Ảnh đại diện:</strong><br>
                        <img src="<?= htmlspecialchars($uploadedImagePath) ?>" alt="Ảnh đại diện">
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Bắt buộc phải có enctype="multipart/form-data" để upload file -->
    <form method="POST" action="" enctype="multipart/form-data" novalidate>
        <div class="form-group">
            <label for="ho_ten">Họ tên *</label>
            <input
                type="text"
                id="ho_ten"
                name="ho_ten"
                placeholder="Nhập họ tên của bạn"
                value="<?= htmlspecialchars($hoTen) ?>"
                class="<?= isset($errors['ho_ten']) ? 'input-error' : '' ?>"
            >
            <?php if (isset($errors['ho_ten'])): ?>
                <span class="error-text"><?= $errors['ho_ten'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Email *</label>
            <input
                type="email"
                id="email"
                name="email"
                placeholder="example@gmail.com"
                value="<?= htmlspecialchars($email) ?>"
                class="<?= isset($errors['email']) ? 'input-error' : '' ?>"
            >
            <?php if (isset($errors['email'])): ?>
                <span class="error-text"><?= $errors['email'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="chu_de">Chủ đề</label>
            <select id="chu_de" name="chu_de">
                <?php
$danhSachChuDe = [
    'Hỗ trợ kỹ thuật',
    'Báo lỗi hệ thống',
    'Tư vấn dịch vụ',
    'Thanh toán / Hóa đơn',
    'Hỗ trợ tài khoản & mật khẩu',
    'Góp ý cải thiện',
    'Khiếu nại / Phản hồi',
    'Yêu cầu tính năng mới',
    'Hợp tác / Đối tác',
    'Hỏi đáp học vụ / Đào tạo',
    'Thông tin tuyển dụng',
    'Khác'
];
foreach ($danhSachChuDe as $item):
?>
    <option value="<?= htmlspecialchars($item) ?>" <?= $chuDe === $item ? 'selected' : '' ?>>
        <?= htmlspecialchars($item) ?>
    </option>
<?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="noi_dung">Nội dung *</label>
            <textarea
                id="noi_dung"
                name="noi_dung"
                placeholder="Nhập nội dung cần hỗ trợ..."
                class="<?= isset($errors['noi_dung']) ? 'input-error' : '' ?>"
            ><?= htmlspecialchars($noiDung) ?></textarea>
            <?php if (isset($errors['noi_dung'])): ?>
                <span class="error-text"><?= $errors['noi_dung'] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="avatar">Ảnh đại diện (JPG, PNG, GIF - tối đa 2MB) *</label>
            <input
                type="file"
                id="avatar"
                name="avatar"
                accept=".jpg,.jpeg,.png,.gif"
                class="<?= isset($errors['avatar']) ? 'input-error' : '' ?>"
            >
            <?php if (isset($errors['avatar'])): ?>
                <span class="error-text"><?= $errors['avatar'] ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Gửi thông tin</button>
    </form>
</div>

</body>
</html>