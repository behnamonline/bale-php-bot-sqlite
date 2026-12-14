<?php
session_start();

$ADMIN_PASS = "123456";

// خروج از پنل
if (isset($_GET["logout"])) {
    unset($_SESSION["admin_logged_in"]);
    header("Location: admin.php");
    exit;
}

// بررسی فرم ورود
$loginError = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["password"])) {
    if ($_POST["password"] === $ADMIN_PASS) {
        $_SESSION["admin_logged_in"] = true;
        header("Location: admin.php");
        exit;
    } else {
        $loginError = "رمز عبور اشتباه است!";
    }
}

// اگر لاگین نکرده باشد، فرم ورود نمایش داده می‌شود
if (empty($_SESSION["admin_logged_in"])):
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>ورود به پنل ادمین</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); width: 280px; }
        input { width: 100%; padding: 8px; margin: 10px 0; box-sizing: border-box; }
        button { width: 100%; padding: 8px; cursor: pointer; }
        .error { color: #b00020; font-size: 13px; margin-bottom: 8px; }
    </style>
</head>
<body>
<div class="login-box">
    <h3>ورود به مدیریت</h3>
    <?php if ($loginError !== ""): ?>
        <div class="error"><?= htmlspecialchars($loginError) ?></div>
    <?php endif; ?>
    <form method="post">
        <label for="pass">رمز عبور:</label>
        <input id="pass" type="password" name="password" autofocus required>
        <button type="submit">ورود</button>
    </form>
</div>
</body>
</html>
<?php
exit;
endif;

// --- بخش مدیریت پیام‌ها پس از لاگین موفق ---
$dbPath = __DIR__ . "/bot.sqlite";

if (!file_exists($dbPath)) {
    die("هنوز دیتابیسی ساخته نشده است. ابتدا یک پیام به ربات بفرستید.");
}

$db = new PDO("sqlite:" . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if (isset($_GET["clear"])) {
    $db->exec("DELETE FROM messages");
    header("Location: admin.php");
    exit;
}

$search = trim($_GET["q"] ?? "");
if ($search !== "") {
    $stmt = $db->prepare("
        SELECT * FROM messages
        WHERE text LIKE :q OR username LIKE :q OR first_name LIKE :q OR CAST(chat_id AS TEXT) LIKE :q
        ORDER BY id DESC
    ");
    $stmt->execute([":q" => "%" . $search . "%"]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $rows = $db->query("SELECT * FROM messages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مدیریت پیام‌های ربات</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #f5f5f5; margin: 20px; }
        .box { background: #fff; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: right; font-size: 13px; vertical-align: top; }
        th { background: #eee; }
        pre { margin: 0; white-space: pre-wrap; word-break: break-all; max-width: 320px; font-size: 11px; }
        .danger { color: #b00020; margin-right: 10px; }
        .logout { float: left; color: #333; }
    </style>
</head>
<body>

<div class="box">
    <a href="?logout=1" class="logout">خروج</a>
    <h3>پیام‌های ذخیره‌شده در SQLite (تعداد: <?= count($rows) ?>)</h3>
    <form method="get">
        <input type="text" name="q" placeholder="جستجو در متن یا کاربر..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit">جستجو</button>
        <a href="admin.php">ریست</a>
        <a href="?clear=1" class="danger" onclick="return confirm('همه پیام‌ها پاک شوند؟')">پاک کردن همه</a>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Chat ID</th>
            <th>نام</th>
            <th>یوزرنیم</th>
            <th>متن پیام</th>
            <th>JSON خام</th>
            <th>زمان</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $row): ?>
        <tr>
            <td><?= htmlspecialchars($row["id"]) ?></td>
            <td><?= htmlspecialchars($row["chat_id"]) ?></td>
            <td><?= htmlspecialchars($row["first_name"]) ?></td>
            <td><?= htmlspecialchars($row["username"]) ?></td>
            <td><?= nl2br(htmlspecialchars($row["text"])) ?></td>
            <td><pre><?= htmlspecialchars($row["raw_update"]) ?></pre></td>
            <td><?= htmlspecialchars($row["created_at"]) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>