```php
<?php
header("Content-Type: application/json; charset=UTF-8");

// Chỉ nhận POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Phương thức không hợp lệ."
    ]);
    exit;
}

// Nhận dữ liệu
$data = json_decode(file_get_contents("php://input"), true);

if (
    !is_array($data) ||
    !isset($data["questionIds"]) ||
    !isset($data["answers"]) ||
    !is_array($data["questionIds"]) ||
    !is_array($data["answers"])
) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Dữ liệu gửi lên không hợp lệ."
    ]);
    exit;
}

// Kiểm tra số lượng câu hỏi
$questionIds = $data["questionIds"];
$answers = $data["answers"];

$total = count($questionIds);

if ($total === 0 || $total > 5) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Số lượng câu hỏi không hợp lệ."
    ]);
    exit;
}

// Kiểm tra mã câu hỏi trùng
if (count($questionIds) !== count(array_unique($questionIds))) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Mã câu hỏi không được trùng."
    ]);
    exit;
}

// Đọc ngân hàng câu hỏi trên máy chủ
$file = __DIR__ . "/question_bank.json";

if (!file_exists($file)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Chưa có ngân hàng câu hỏi trên máy chủ."
    ]);
    exit;
}

$questions = json_decode(file_get_contents($file), true);

if (!is_array($questions)) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Ngân hàng câu hỏi bị lỗi."
    ]);
    exit;
}

// Tạo bảng đáp án từ dữ liệu máy chủ
$answerKey = [];

foreach ($questions as $q) {
    if (isset($q["id"], $q["ans"])) {
        $answerKey[$q["id"]] = $q["ans"];
    }
}

$correct = 0;
$details = [];

// Kiểm tra và chấm từng câu
foreach ($questionIds as $id) {

    if (
        !is_int($id) ||
        !isset($answerKey[$id]) ||
        !array_key_exists($id, $answers)
    ) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Mã câu hỏi không hợp lệ."
        ]);
        exit;
    }

    $choice = $answers[$id];

    if (!is_string($choice) || $choice === "") {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Vui lòng trả lời đầy đủ câu hỏi."
        ]);
        exit;
    }

    if (!in_array($choice, ["A", "B", "C", "D"], true)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Đáp án không hợp lệ."
        ]);
        exit;
    }

    $isCorrect = ($choice === $answerKey[$id]);

    if ($isCorrect) {
        $correct++;
    }

    $details[$id] = $isCorrect;
}

// Tính kết quả
$wrong = $total - $correct;
$percent = round($correct / $total * 100);

// Trả kết quả về JavaScript
echo json_encode([
    "success" => true,
    "total" => $total,
    "correct" => $correct,
    "wrong" => $wrong,
    "percent" => $percent,
    "details" => $details
], JSON_UNESCAPED_UNICODE);
?>
```