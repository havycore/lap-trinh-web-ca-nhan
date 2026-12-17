
<?php
$students = [
    [
        "name" => "Luong Bao Ngoc",
        "class" => "CNTTA",
        "A11" => 8.5,
        "A12" => 7.5,
        "A2" => 9
    ],
    [
        "name" => "Nguyen Thao My",
        "class" => "CNTTA",
        "A11" => 7,
        "A12" => 8.5,
        "A2" => 8
    ],
    [
        "name" => "Hoang Minh Quan",
        "class" => "CNTTA",
        "A11" => 9,
        "A12" => 8,
        "A2" => 9.5
    ],
    [
        "name" => "Phan Tuong Vy",
        "class" => "CNTTA",
        "A11" => 6,
        "A12" => 5.5,
        "A2" => 6
    ],
    [
        "name" => "Trinh Gia Huy",
        "class" => "CNTTA",
        "A11" => 7.5,
        "A12" => 6.5,
        "A2" => 7
    ]
];
function calculateTotal($A11, $A12, $A2) {
    return $A11 * 0.3 + $A12 * 0.3 + $A2 * 0.4;
}
function classifyStudent($total) {
    if ($total >= 8) {
        return "Giỏi";
    } elseif ($total >= 6.5) {
        return "Khá";
    } elseif ($total >= 5) {
        return "Trung bình";
    } else {
        return "Không đạt";
    }
}

$inputStudent = null;
$error = "";
if (isset($_POST["submit"])) {
    $name = trim($_POST["name"] ?? "");
    $class = trim($_POST["class"] ?? "");
    $A11 = $_POST["A11"] ?? "";
    $A12 = $_POST["A12"] ?? "";
    $A2 = $_POST["A2"] ?? "";

    if ($name == "" || $class == "") {
        $error = "Họ tên và lớp không được để trống!";
    } elseif (
        !is_numeric($A11) || !is_numeric($A12) || !is_numeric($A2) ||
        $A11 < 0 || $A11 > 10 ||
        $A12 < 0 || $A12 > 10 ||
        $A2 < 0 || $A2 > 10
    ) {
        $error = "Điểm phải là số và nằm trong khoảng từ 0 đến 10!";
    } else {
        $total = calculateTotal($A11, $A12, $A2);
        $classification = classifyStudent($total);

        $inputStudent = [
            "name" => $name,
            "total" => $total,
            "classification" => $classification
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bảng điểm sinh viên</title>
</head>
<body>

    <h2 style="text-align: center;">BẢNG ĐIỂM SINH VIÊN LỚP CNTTA</h2>

    <center>
        <table border="1" cellpadding="10" cellspacing="0">
            <tr>
                <th>Họ tên</th>
                <th>Lớp</th>
                <th>A11</th>
                <th>A12</th>
                <th>A2</th>
                <th>Điểm tổng kết</th>
                <th>Xếp loại</th>
            </tr>

            <?php foreach ($students as $student): ?>
                <?php
                    $total = calculateTotal(
                        $student["A11"],
                        $student["A12"],
                        $student["A2"]
                    );

                    $classification = classifyStudent($total);
                ?>

                <tr>
                    <td><?= htmlspecialchars($student["name"]) ?></td>
                    <td><?= htmlspecialchars($student["class"]) ?></td>
                    <td><?= $student["A11"] ?></td>
                    <td><?= $student["A12"] ?></td>
                    <td><?= $student["A2"] ?></td>
                    <td><?= number_format($total, 2) ?></td>
                    <td><?= $classification ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h3>NHẬP THÔNG TIN SINH VIÊN</h3>

        <form method="POST" action="">
            <p>
                Họ tên:
                <input type="text" name="name" required>
            </p>

            <p>
                Lớp:
                <input type="text" name="class" required>
            </p>

            <p>
                Điểm A11:
                <input type="number" name="A11" min="0" max="10" step="0.1" required>
            </p>

            <p>
                Điểm A12:
                <input type="number" name="A12" min="0" max="10" step="0.1" required>
            </p>

            <p>
                Điểm A2:
                <input type="number" name="A2" min="0" max="10" step="0.1" required>
            </p>

            <button type="submit" name="submit">Tính điểm</button>
        </form>

        <?php if ($error != ""): ?>
            <p style="color: red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($inputStudent != null): ?>
            <fieldset style="display: inline-block; margin-top: 15px;">
                <legend>Kết quả tính điểm</legend>

                <p>Họ tên: <?= htmlspecialchars($inputStudent["name"]) ?></p>
                <p>Điểm tổng kết: <?= number_format($inputStudent["total"], 2) ?></p>
                <p>Xếp loại: <?= htmlspecialchars($inputStudent["classification"]) ?></p>
            </fieldset>
        <?php endif; ?>
    </center>

</body>
</html>