<?php
header("Content-Type: text/plain; charset=utf-8");

$BOT_TOKEN = "your-bot-token";
$BOT_ID    = "@your_bot_id";

// ساخت HOOK مشابه کد قبلی
$parts = explode(":", $BOT_TOKEN);
$HOOK  = md5($parts[1]);

// اتصال به SQLite و ساخت جدول در صورت نبودن
try {
    $db = new PDO("sqlite:" . __DIR__ . "/bot.sqlite");
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $db->exec("
        CREATE TABLE IF NOT EXISTS messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            chat_id INTEGER,
            username TEXT,
            first_name TEXT,
            text TEXT,
            raw_update TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");
} catch (Throwable $e) {
    http_response_code(500);
    die("DB Error: " . $e->getMessage());
}

// تابع ارسال درخواست به API بله
function req($method, $data = null) {
    global $BOT_TOKEN;
    $url = "https://tapi.bale.ai/bot{$BOT_TOKEN}/{$method}";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    if ($data !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    $result = curl_exec($ch);
    curl_close($ch);

    return json_decode($result, true);
}

$rawUri       = $_SERVER["REQUEST_URI"] ?? "";
$path         = parse_url($rawUri, PHP_URL_PATH) ?? "";
$incomingHook = $_GET["hook"] ?? "";
$suffix       = "/" . $HOOK;
$isValidHook  = (
    $HOOK !== "" &&
    (
        $incomingHook === $HOOK ||
        (strlen($path) >= strlen($suffix) && substr($path, -strlen($suffix)) === $suffix)
    )
);

// دریافت آپدیت از وبهوک
if ($_SERVER["REQUEST_METHOD"] === "POST" && $isValidHook) {
    $rawBody = file_get_contents("php://input");
    $update  = json_decode($rawBody, true);

    if (!is_array($update)) {
        echo "ok";
        exit;
    }

    // قسمت message
    if (isset($update["message"])) {
        $msg       = $update["message"];
        $from      = $msg["from"] ?? [];
        $chat_id   = $from["id"] ?? null;
        $username  = $from["username"] ?? "";
        $firstName = $from["first_name"] ?? "";
        $text      = $msg["text"] ?? ($msg["caption"] ?? "[غیرمتنی]");

        // ذخیره پیام در دیتابیس SQLite
        if ($chat_id !== null) {
            $stmt = $db->prepare("
                INSERT INTO messages (chat_id, username, first_name, text, raw_update)
                VALUES (:chat_id, :username, :first_name, :text, :raw_update)
            ");
            $stmt->execute([
                ":chat_id"    => $chat_id,
                ":username"   => $username,
                ":first_name" => $firstName,
                ":text"       => $text,
                ":raw_update" => json_encode($update, JSON_UNESCAPED_UNICODE),
            ]);

            req("sendMessage", [
                "chat_id" => $chat_id,
                "text"    => json_encode($update, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    // قسمت callback
    if (isset($update["callback_query"])) {
        $cb      = $update["callback_query"];
        $chat_id = $cb["from"]["id"] ?? null;

        if (isset($cb["id"])) {
            req("answerCallbackQuery", [
                "callback_query_id" => $cb["id"],
                "text"              => "دکمه کلیک شد!",
            ]);
        }

        if ($chat_id !== null) {
            req("sendMessage", [
                "chat_id" => $chat_id,
                "text"    => json_encode($update, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    echo "ok";
    exit;
}

// ست شدن وبهوک با درخواست GET
if ($_SERVER["REQUEST_METHOD"] === "GET" && isset($_GET["set_webhook"])) {
    if (!empty($_SERVER["SCRIPT_URI"])) {
        $baseUrl = explode("?", $_SERVER["SCRIPT_URI"], 2)[0];
    } else {
        $scheme  = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") ? "https" : "http";
        $host    = $_SERVER["HTTP_HOST"] ?? "";
        $baseUrl = "{$scheme}://{$host}{$path}";
    }

    $webhookUrl = $baseUrl . "?hook=" . $HOOK;

    echo json_encode(req("setWebhook", ["url" => $webhookUrl]), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

echo "ok";