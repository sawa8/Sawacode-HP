<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

mb_language('Japanese');
mb_internal_encoding('UTF-8');

/* ===== 設定 ===== */
const MAIL_TO              = 'sawa.designers.office@gmail.com';
const MAIL_FROM            = 'info@sawa-works-design.com';
const MAIL_SUBJECT         = '【お問い合わせ】sawa web design';
const RECAPTCHA_THRESHOLD  = 0.5;
const RATE_LIMIT_SECONDS   = 60;   // 同一IPからの送信間隔（秒）
const LOG_DIR              = __DIR__ . '/logs';

/* ===== ヘルパー ===== */
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function render(string $title, string $heading, string $message, bool $ok): void
{
    $cls = $ok ? 'is-ok' : 'is-error';
    ?><!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex">
  <title><?= h($title) ?> | Sawa IT Create Partner</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@300;400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://use.typekit.net/bdr2aga.css">
  <link rel="stylesheet" href="./css/styles.css">
  <script defer src="./js/script.js"></script>
</head>
<body>
  <header class="header">
    <div class="header__inner">
      <a href="index.html" class="header-logo__inner">
        <img class="header-logo__img" src="./images/logo_sawaworks.svg" alt="ロゴ">
        <span class="header-logo__text">Sawa <span class="name-it">IT</span> Create Partner</span>
      </a>
      <div class="c-hamburger"><span></span><span></span><span></span></div>
      <nav class="p-header__pc-nav">
        <ul class="pc-nav__items">
          <li><a href="index.html" class="pc-nav__item">home</a></li>
          <li><a href="about.html" class="pc-nav__item">about</a></li>
          <li><a href="works.html" class="pc-nav__item">works</a></li>
          <li><a href="price.html" class="pc-nav__item">price</a></li>
          <li><a href="contact.html" class="pc-nav__item">contact</a></li>
        </ul>
      </nav>
      <nav class="p-header__sp-nav">
        <ul class="sp-nav__items">
          <li><a href="index.html" class="sp-nav__item">home</a></li>
          <li><a href="about.html" class="sp-nav__item">about</a></li>
          <li><a href="works.html" class="sp-nav__item">works</a></li>
          <li><a href="price.html" class="sp-nav__item">price</a></li>
          <li><a href="contact.html" class="sp-nav__item">contact</a></li>
        </ul>
      </nav>
    </div>
  </header>
  <div class="drawer-overlay"></div>

  <div class="page-header">
    <h1 class="page-header__title">contact</h1>
    <p class="page-header__subtitle"><?= h($heading) ?></p>
  </div>

  <section class="section">
    <div class="inner">
      <div class="contact__content <?= $cls ?>" style="text-align:center;max-width:680px;margin-inline:auto;">
        <p class="contact__intro" style="white-space:pre-line;"><?= h($message) ?></p>
        <p style="margin-top:2rem;">
          <a class="contact-form__submit" href="index.html" style="display:inline-block;text-decoration:none;">トップへ戻る</a>
        </p>
      </div>
    </div>
  </section>

  <footer class="footer">
    <div class="footer__inner">
      <div class="footer__logo-inner">
        <img class="footer__logo-img" src="./images/logo_sawaworks.svg" alt="ロゴ">
        <span class="footer__logo">Sawa <span class="name-it">IT</span> Create Partner</span>
      </div>
      <nav class="footer__nav">
        <ul class="footer__nav-items">
          <li><a href="index.html" class="footer__nav-item">home</a></li>
          <li><a href="about.html" class="footer__nav-item">about</a></li>
          <li><a href="works.html" class="footer__nav-item">works</a></li>
          <li><a href="price.html" class="footer__nav-item">price</a></li>
          <li><a href="contact.html" class="footer__nav-item">contact</a></li>
        </ul>
      </nav>
      <p class="footer__copyright">Copyright 2026 Sawa IT Create Partner</p>
    </div>
  </footer>

  <div class="pagetop"><div class="pagetop__arrow"></div></div>
</body>
</html><?php
    exit;
}

/* ===== POST のみ受付 ===== */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: contact.html');
    exit;
}

/* ===== ハニーポット検証 ===== */
if (!empty($_POST['website'])) {
    render('送信エラー', 'send error', "不正なアクセスが検出されました。", false);
}

/* ===== CSRF トークン検証 ===== */
$csrfToken   = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['csrf_token'] ?? '';
if ($csrfToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    render('送信エラー', 'send error', "不正なリクエストが検出されました。\nページを再読み込みして、再度お試しください。", false);
}
unset($_SESSION['csrf_token']); // トークン再利用防止

/* ===== reCAPTCHA v3 検証 ===== */
$recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
if ($recaptchaToken === '') {
    render('送信エラー', 'send error', "不正なアクセスが検出されました。\nお手数ですが、再度お試しください。", false);
}

$recaptchaContext = stream_context_create(['http' => ['timeout' => 5]]);
$recaptchaResponse = file_get_contents(
    'https://www.google.com/recaptcha/api/siteverify?' . http_build_query([
        'secret'   => RECAPTCHA_SECRET,
        'response' => $recaptchaToken,
        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
    ]),
    false,
    $recaptchaContext
);

$recaptchaResult = json_decode($recaptchaResponse, true);

if (
    !$recaptchaResult
    || empty($recaptchaResult['success'])
    || ($recaptchaResult['score'] ?? 0) < RECAPTCHA_THRESHOLD
    || ($recaptchaResult['action'] ?? '') !== 'contact'
) {
    render('送信エラー', 'send error', "スパム判定により送信がブロックされました。\nお手数ですが、時間をおいて再度お試しください。", false);
}

/* ===== レート制限（同一IPの連続送信防止） ===== */
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$rateLimitFile = sys_get_temp_dir() . '/contact_rate_' . md5($ip);
if (file_exists($rateLimitFile)) {
    $lastSubmit = (int)file_get_contents($rateLimitFile);
    if (time() - $lastSubmit < RATE_LIMIT_SECONDS) {
        render('送信エラー', 'send error', "連続送信が検出されました。\n1分後に再度お試しください。", false);
    }
}
file_put_contents($rateLimitFile, (string)time());

/* ===== 入力取得 ===== */
$name    = trim((string)($_POST['name'] ?? ''));
$email   = trim((string)($_POST['email'] ?? ''));
$tel     = trim((string)($_POST['tel'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

/* ===== バリデーション（強化版） ===== */
$errors = [];
if ($name === '') {
    $errors[] = 'お名前をご入力ください。';
} elseif (mb_strlen($name) > 100) {
    $errors[] = 'お名前は100文字以内でご入力ください。';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = '正しいメールアドレスをご入力ください。';
}
if ($tel !== '' && !preg_match('/\A[0-9\-+()\s]{0,20}\z/', $tel)) {
    $errors[] = '電話番号の形式が正しくありません。';
}
if ($message === '') {
    $errors[] = 'お問い合わせ内容をご入力ください。';
} elseif (mb_strlen($message) > 5000) {
    $errors[] = 'お問い合わせ内容は5000文字以内でご入力ください。';
}
// ヘッダーインジェクション対策（改行を含む入力は拒否）
foreach ([$name, $email, $tel] as $oneLine) {
    if (preg_match('/[\r\n]/', $oneLine)) {
        $errors[] = '不正な入力が検出されました。';
        break;
    }
}

if ($errors) {
    render('送信エラー', 'send error', implode("\n", $errors) . "\n\nお手数ですが、入力内容をご確認のうえ再度お試しください。", false);
}

/* ===== メール組み立て ===== */
$body = <<<TXT
sawa web design のお問い合わせフォームから送信がありました。

────────────────────
お名前　　：{$name}
メール　　：{$email}
電話番号　：{$tel}
────────────────────
【お問い合わせ内容】
{$message}
────────────────────
送信日時　：%s
送信元IP　：%s
TXT;

$body = sprintf($body, date('Y-m-d H:i:s'), (string)($_SERVER['REMOTE_ADDR'] ?? '不明'));

$headers  = 'From: sawa web design <' . MAIL_FROM . '>' . "\r\n";
$headers .= 'Reply-To: ' . $email . "\r\n";

$sent = mb_send_mail(MAIL_TO, MAIL_SUBJECT, $body, $headers, '-f' . MAIL_FROM);

/* ===== 送信ログ記録 ===== */
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0700, true);
}
$logEntry = sprintf(
    "[%s] IP=%s | Name=%s | Email=%s | Score=%.1f | Result=%s\n",
    date('Y-m-d H:i:s'),
    $ip,
    $name,
    $email,
    $recaptchaResult['score'] ?? 0,
    $sent ? 'OK' : 'FAIL'
);
file_put_contents(LOG_DIR . '/contact.log', $logEntry, FILE_APPEND | LOCK_EX);

if ($sent) {
    render(
        '送信完了',
        'thank you',
        "お問い合わせありがとうございます。\n内容を確認の上、折り返しご連絡いたします。",
        true
    );
} else {
    render(
        '送信エラー',
        'send error',
        "申し訳ございません。送信処理に失敗しました。\nお手数ですが、時間をおいて再度お試しください。",
        false
    );
}
