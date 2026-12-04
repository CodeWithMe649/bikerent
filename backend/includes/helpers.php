<?php
class AppError extends Exception {}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function peso($n): string { return '₱' . number_format((float)$n, 2); }
function redirect(string $to): void { header('Location: ' . $to); exit; }
function post(string $k): string { return trim((string)($_POST[$k] ?? '')); }

function flash($msg = null, string $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('This form expired or is invalid. Go back, refresh the page, and try again.');
    }
}

/**
- Alphanumeric primary keys, e.g. USR20260001, BIK20260105, RNT20260230.
- Must be called INSIDE a transaction: the "FOR UPDATE" read locks the highest existing key
- so two requests cannot be handed the same number at the same time.
- ($table/$col are internal constants, never user input.)
 */
function next_id(PDO $pdo, string $table, string $col, string $prefix): string {
    $year = date('Y');
    $st = $pdo->prepare("SELECT $col FROM $table WHERE $col LIKE ? ORDER BY $col DESC LIMIT 1 FOR UPDATE");
    $st->execute([$prefix . $year . '%']);
    $last = $st->fetchColumn();
    $n = $last ? ((int)substr($last, strlen($prefix) + 4)) + 1 : 1;
    return $prefix . $year . str_pad((string)$n, 4, '0', STR_PAD_LEFT);
}

/**
- Runs $fn inside START TRANSACTION ... COMMIT. Any exception triggers ROLLBACK.
- Deadlocks (1213) and duplicate keys (1062) are retried a few times.
 */
function with_tx(PDO $pdo, callable $fn, int $tries = 3) {
    for ($i = 1; ; $i++) {
        try {
            $pdo->exec('START TRANSACTION');
            $result = $fn($pdo);
            $pdo->exec('COMMIT');
            return $result;
        } catch (Throwable $e) {
            try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {}
            $code = ($e instanceof PDOException) ? (int)($e->errorInfo[1] ?? 0) : 0;
            if ($i < $tries && ($code === 1213 || $code === 1062)) continue;
            throw $e;
        }
    }
}

function page_num(): int { return max(1, (int)($_GET['page'] ?? 1)); }
function pager(int $total, int $per, int $page, string $extra = ''): string {
    $pages = max(1, (int)ceil($total / $per));
    if ($pages < 2) return '';
    $o = '<nav class="pager" aria-label="Pages">';
    for ($i = 1; $i <= $pages; $i++) $o .= '<a class="' . ($i === $page ? 'on' : '') . '" href="?page=' . $i . $extra . '">' . $i . '</a>';
    return $o . '</nav>';
}


/** URL of a bike picture: base64 DB photo > uploaded photo > generated illustration > category placeholder. */
function bike_photo($photo, string $category = 'City'): string {
    if (is_string($photo) && strpos($photo, 'data:image/') === 0) {
        return $photo;
    }
    if (is_string($photo) && preg_match('/^[A-Za-z0-9_]+\.(svg|jpg|png|webp)$/', $photo)) {
        return BASE . (strpos($photo, 'up_') === 0 ? '/uploads/bikes/' : '/assets/img/bikes/') . $photo;
    }
    return BASE . '/assets/img/bikes/default_' . strtolower($category) . '.svg';
}

/** Validates, resizes, and encodes an uploaded bike photo as a permanent base64 data URI for MySQL storage. */
function save_bike_upload(string $field = 'photo_file'): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new AppError('The photo could not be uploaded. Try a smaller file.');
    if ($f['size'] > 2 * 1024 * 1024) throw new AppError('Photo must be 2 MB or smaller.');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']),
        'image/png'  => @imagecreatefrompng($f['tmp_name']),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($f['tmp_name']) : false,
        default      => throw new AppError('Photo must be a JPG, PNG, or WebP image.'),
    };
    if (!$src) throw new AppError('Could not process that image file. Try a standard JPG or PNG.');

    $w = imagesx($src);
    $h = imagesy($src);
    $maxW = 800;
    if ($w > $maxW) {
        $nw = $maxW;
        $nh = (int)round($h * ($maxW / $w));
        $dst = imagecreatetruecolor($nw, $nh);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);
        $src = $dst;
    }

    ob_start();
    imagejpeg($src, null, 82);
    $jpeg = ob_get_clean();
    imagedestroy($src);

    if (!$jpeg) throw new AppError('Could not compress the uploaded photo.');
    return 'data:image/jpeg;base64,' . base64_encode($jpeg);
}

function delete_bike_upload($photo): void {
    if (is_string($photo) && preg_match('/^up_[a-f0-9]{16}\.(jpg|png|webp)$/', $photo)) @unlink(__DIR__ . '/../../frontend/uploads/bikes/' . $photo);
}

/** Validates the personal-detail fields shared by register.php and admin/users.php. Returns clean values. */
function validate_person(array $in): array {
    $o = [];
    foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $k => $label) {
        $o[$k] = trim((string)($in[$k] ?? ''));
        if (!preg_match('/^[\p{L} .\'-]{1,50}$/u', $o[$k])) throw new AppError("Enter a valid $label (letters only).");
    }
    $o['middle_name'] = trim((string)($in['middle_name'] ?? ''));
    if ($o['middle_name'] !== '' && !preg_match('/^[\p{L} .\'-]{1,50}$/u', $o['middle_name'])) throw new AppError('Middle name can only contain letters.');
    $o['birth_date'] = trim((string)($in['birth_date'] ?? ''));
    $d = DateTime::createFromFormat('Y-m-d', $o['birth_date']);
    if (!$d || $d->format('Y-m-d') !== $o['birth_date']) throw new AppError('Enter a valid birth date.');
    if ($d > new DateTime('-16 years')) throw new AppError('Riders must be at least 16 years old.');
    if ($d < new DateTime('-100 years')) throw new AppError('Enter a valid birth date.');
    $o['email'] = strtolower(trim((string)($in['email'] ?? '')));
    if (!filter_var($o['email'], FILTER_VALIDATE_EMAIL) || strlen($o['email']) > 120) throw new AppError('Enter a valid email address.');
    $o['mobile_no'] = trim((string)($in['mobile_no'] ?? ''));
    if (!preg_match('/^(09\d{9}|\+639\d{9})$/', $o['mobile_no'])) throw new AppError('Mobile number must look like 09171234567.');
    $o['id_type'] = trim((string)($in['id_type'] ?? ''));
    if (!in_array($o['id_type'], ID_TYPES, true)) throw new AppError('Choose a valid ID type.');
    $o['id_number'] = trim((string)($in['id_number'] ?? ''));
    if (!preg_match('/^[A-Za-z0-9 \-\/]{5,40}$/', $o['id_number'])) throw new AppError('Enter a valid ID number (5–40 letters/numbers).');
    $o['address'] = trim((string)($in['address'] ?? ''));
    if (strlen($o['address']) < 5 || strlen($o['address']) > 150) throw new AppError('Enter your address (5–150 characters).');
    return $o;
}