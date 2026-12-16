<?php
/**
 * AXON Yacht Finishing - proje yönetim paneli
 * Projeleri ../data/projects.json dosyasına, fotoğrafları ../img/projects/ klasörüne kaydeder.
 * İlk açılışta yönetici şifresi belirlenir (config.php oluşturulur).
 */
declare(strict_types=1);

const ROOT      = __DIR__ . '/..';
const DATA_FILE = ROOT . '/data/projects.json';
const IMG_DIR   = ROOT . '/img/projects';
const IMG_URL   = 'img/projects/';
const CONFIG    = __DIR__ . '/config.php';
const MAX_BYTES = 10 * 1024 * 1024;   // fotoğraf başına en fazla 10 MB
const MAX_SIDE  = 2000;               // uzun kenar en fazla 2000 px'e küçültülür

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => $https]);
session_name('axon_admin');
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function check_csrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Oturum süresi doldu. Sayfayı yenileyip tekrar deneyin.'); }
}
function go(string $q = ''): never { header('Location: index.php' . ($q ? "?$q" : '')); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = [$msg, $type]; }

function load(): array {
    if (!is_file(DATA_FILE)) return [];
    $d = json_decode((string)file_get_contents(DATA_FILE), true);
    return is_array($d['projects'] ?? null) ? $d['projects'] : [];
}
function save(array $projects): void {
    if (!is_dir(dirname(DATA_FILE))) mkdir(dirname(DATA_FILE), 0755, true);
    $json = json_encode(['projects' => array_values($projects)], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = DATA_FILE . '.tmp';
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false || !rename($tmp, DATA_FILE)) {
        throw new RuntimeException('Kayıt dosyası yazılamadı. data/ klasörünün yazma iznini kontrol edin.');
    }
}

/** Yüklenen tek bir dosyayı doğrular, gerekirse küçültür ve kaydeder. Göreli yolunu döner. */
/** Dosyayı kaydetmeden doğrular. Boş alan için null, geçerli fotoğraf için getimagesize bilgisini döner. */
function check_upload(array $f): ?array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $n = '"' . basename((string)($f['name'] ?? '')) . '"';
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException("$n yüklenemedi (hata kodu " . (int)$f['error'] . '). Dosya çok büyük olabilir.');
    if ($f['size'] > MAX_BYTES) throw new RuntimeException("$n 10 MB sınırını aşıyor.");
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) throw new RuntimeException("$n geçerli bir fotoğraf değil. Yalnızca JPG, PNG veya WEBP yüklenebilir.");
    return $info;
}
function store_upload(array $f): ?string {
    $info = check_upload($f);
    if ($info === null) return null;
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!is_dir(IMG_DIR)) mkdir(IMG_DIR, 0755, true);
    $name = date('Ymd') . '-' . bin2hex(random_bytes(6));

    // GD varsa: büyük fotoğrafları küçült, JPG'ye çevir, gizli konum bilgilerini (EXIF) temizle
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if ($src) {
            if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
                if ($o === 3) $src = imagerotate($src, 180, 0);
                elseif ($o === 6) $src = imagerotate($src, -90, 0);
                elseif ($o === 8) $src = imagerotate($src, 90, 0);
            }
            $w = imagesx($src); $hgt = imagesy($src);
            $k = min(1, MAX_SIDE / max($w, $hgt));
            $nw = (int)round($w * $k); $nh = (int)round($hgt * $k);
            $dst = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hgt);
            $file = "$name.jpg";
            if (!imagejpeg($dst, IMG_DIR . "/$file", 84)) throw new RuntimeException('Fotoğraf kaydedilemedi. img/projects klasörünün yazma iznini kontrol edin.');
            return IMG_URL . $file;
        }
    }
    $file = "$name." . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], IMG_DIR . "/$file")) throw new RuntimeException('Fotoğraf kaydedilemedi. img/projects klasörünün yazma iznini kontrol edin.');
    return IMG_URL . $file;
}
function files_of(string $field): array {
    if (empty($_FILES[$field]['name'])) return [];
    $F = $_FILES[$field];
    if (!is_array($F['name'])) return [$F];
    $out = [];
    foreach ($F['name'] as $i => $_) $out[] = ['name' => $F['name'][$i], 'type' => $F['type'][$i], 'tmp_name' => $F['tmp_name'][$i], 'error' => $F['error'][$i], 'size' => $F['size'][$i]];
    return $out;
}
function delete_image(string $rel): void {
    if (!str_starts_with($rel, IMG_URL)) return;
    $path = IMG_DIR . '/' . basename($rel);
    if (is_file($path)) @unlink($path);
}
function clean(string $k, int $max): string { return mb_substr(trim(str_replace("\r", '', (string)($_POST[$k] ?? ''))), 0, $max); }

$cfg = is_file(CONFIG) ? (include CONFIG) : null;
$action = $_GET['a'] ?? '';

/* ---------- İlk kurulum: şifre belirleme ---------- */
if (!$cfg) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $u = clean('user', 60); $p = (string)($_POST['pass'] ?? ''); $p2 = (string)($_POST['pass2'] ?? '');
        if ($u === '' || mb_strlen($p) < 10) $err = 'Kullanıcı adı gerekli, şifre en az 10 karakter olmalı.';
        elseif ($p !== $p2) $err = 'Şifreler aynı değil.';
        else {
            $php = "<?php\n// Otomatik oluşturuldu. Şifreyi panelden değiştirebilirsiniz.\nreturn " . var_export(['user' => $u, 'hash' => password_hash($p, PASSWORD_DEFAULT)], true) . ";\n";
            if (file_put_contents(CONFIG, $php, LOCK_EX) === false) $err = 'config.php yazılamadı. admin/ klasörünün yazma iznini kontrol edin.';
            else { session_regenerate_id(true); $_SESSION['auth'] = $u; flash('Kurulum tamamlandı. Hoş geldiniz!'); go(); }
        }
    }
    page('Kurulum', function () use ($err) { ?>
      <form method="post" class="card narrow">
        <h1>Panel kurulumu</h1>
        <p class="muted">Bu panel ilk kez açılıyor. Yönetici kullanıcı adını ve şifresini belirleyin.</p>
        <?php if ($err): ?><p class="msg bad"><?= h($err) ?></p><?php endif ?>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label>Kullanıcı adı<input name="user" required autocomplete="username"></label>
        <label>Şifre (en az 10 karakter)<input name="pass" type="password" required minlength="10" autocomplete="new-password"></label>
        <label>Şifre tekrar<input name="pass2" type="password" required minlength="10" autocomplete="new-password"></label>
        <button class="btn">Kurulumu tamamla</button>
      </form>
    <?php });
    exit;
}

/* ---------- Giriş / çıkış ---------- */
if ($action === 'logout') { $_SESSION = []; session_destroy(); go(); }

if (empty($_SESSION['auth'])) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $wait = ($_SESSION['fail_until'] ?? 0) - time();
        if ($wait > 0) $err = "Çok fazla hatalı deneme. $wait saniye sonra tekrar deneyin.";
        elseif (hash_equals($cfg['user'], clean('user', 60)) && password_verify((string)($_POST['pass'] ?? ''), $cfg['hash'])) {
            session_regenerate_id(true); $_SESSION['auth'] = $cfg['user']; unset($_SESSION['fails'], $_SESSION['fail_until']); go();
        } else {
            sleep(1);
            $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;
            if ($_SESSION['fails'] >= 5) { $_SESSION['fail_until'] = time() + 300; $_SESSION['fails'] = 0; }
            $err = 'Kullanıcı adı veya şifre hatalı.';
        }
    }
    page('Giriş', function () use ($err) { ?>
      <form method="post" class="card narrow">
        <h1>Yönetim paneli</h1>
        <?php if ($err): ?><p class="msg bad"><?= h($err) ?></p><?php endif ?>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
        <label>Kullanıcı adı<input name="user" required autocomplete="username" autofocus></label>
        <label>Şifre<input name="pass" type="password" required autocomplete="current-password"></label>
        <button class="btn">Giriş yap</button>
      </form>
    <?php });
    exit;
}

/* ---------- İşlemler (giriş yapılmış) ---------- */
$projects = load();
$find = function (string $id) use ($projects): ?int { foreach ($projects as $i => $p) if (($p['id'] ?? '') === $id) return $i; return null; };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'save') {
            $id = (string)($_POST['id'] ?? '');
            $i = $id !== '' ? $find($id) : null;
            $p = $i !== null ? $projects[$i] : ['id' => bin2hex(random_bytes(5)), 'images' => [], 'cover' => ''];
            $p['title']       = clean('title', 120);
            $p['vessel']      = clean('vessel', 80);
            $p['location']    = clean('location', 80);
            $p['year']        = clean('year', 12);
            $p['summary']     = clean('summary', 300);
            $p['description'] = clean('description', 5000);
            $p['published']   = !empty($_POST['published']);
            $_SESSION['draft'] = $p;   // hata olursa yazılanlar kaybolmasın
            if ($p['title'] === '') throw new RuntimeException('Proje başlığı boş olamaz.');
            // Önce tüm dosyaları kontrol et; biri hatalıysa hiçbir şey kaydedilmez
            foreach (array_merge(files_of('cover'), files_of('images')) as $f) check_upload($f);

            foreach ((array)($_POST['remove'] ?? []) as $rel) {
                $rel = (string)$rel;
                if (in_array($rel, $p['images'], true)) { $p['images'] = array_values(array_diff($p['images'], [$rel])); delete_image($rel); }
                if ($rel === $p['cover']) { delete_image($rel); $p['cover'] = ''; }
            }
            foreach (files_of('cover') as $f) if ($new = store_upload($f)) { if ($p['cover']) delete_image($p['cover']); $p['cover'] = $new; }
            foreach (files_of('images') as $f) if ($new = store_upload($f)) $p['images'][] = $new;
            if ($p['cover'] === '' && $p['images']) $p['cover'] = array_shift($p['images']);

            if ($i !== null) $projects[$i] = $p; else array_unshift($projects, $p);
            save($projects);
            unset($_SESSION['draft']);
            flash($i !== null ? 'Proje güncellendi.' : 'Proje eklendi.');
            go();
        }
        if ($do === 'delete' && ($i = $find((string)($_POST['id'] ?? ''))) !== null) {
            $p = $projects[$i];
            foreach (array_merge([$p['cover'] ?? ''], $p['images'] ?? []) as $rel) if ($rel) delete_image($rel);
            array_splice($projects, $i, 1); save($projects); flash('Proje silindi.'); go();
        }
        if ($do === 'move' && ($i = $find((string)($_POST['id'] ?? ''))) !== null) {
            $j = $i + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
            if (isset($projects[$j])) { [$projects[$i], $projects[$j]] = [$projects[$j], $projects[$i]]; save($projects); }
            go();
        }
        if ($do === 'toggle' && ($i = $find((string)($_POST['id'] ?? ''))) !== null) {
            $projects[$i]['published'] = !($projects[$i]['published'] ?? true); save($projects);
            flash($projects[$i]['published'] ? 'Proje yayına alındı.' : 'Proje gizlendi.'); go();
        }
        if ($do === 'password') {
            $p = (string)($_POST['pass'] ?? '');
            if (!password_verify((string)($_POST['old'] ?? ''), $cfg['hash'])) throw new RuntimeException('Mevcut şifre hatalı.');
            if (mb_strlen($p) < 10 || $p !== ($_POST['pass2'] ?? '')) throw new RuntimeException('Yeni şifre en az 10 karakter olmalı ve iki kez aynı yazılmalı.');
            $php = "<?php\n// Otomatik oluşturuldu.\nreturn " . var_export(['user' => $cfg['user'], 'hash' => password_hash($p, PASSWORD_DEFAULT)], true) . ";\n";
            if (file_put_contents(CONFIG, $php, LOCK_EX) === false) throw new RuntimeException('Şifre kaydedilemedi.');
            flash('Şifre değiştirildi.'); go();
        }
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'bad');
        go($action === 'edit' || $do === 'save' ? 'a=edit' . (!empty($_POST['id']) ? '&id=' . urlencode((string)$_POST['id']) : '') : '');
    }
    go();
}

/* ---------- Sayfalar ---------- */
if ($action === 'edit') {
    $id = (string)($_GET['id'] ?? '');
    $i = $id !== '' ? $find($id) : null;
    $p = $i !== null ? $projects[$i] : ['id' => '', 'title' => '', 'vessel' => '', 'location' => '', 'year' => '', 'summary' => '', 'description' => '', 'cover' => '', 'images' => [], 'published' => true];
    $d = $_SESSION['draft'] ?? null; unset($_SESSION['draft']);
    if (is_array($d) && ($i === null ? true : ($d['id'] ?? '') === $p['id'])) foreach (['title', 'vessel', 'location', 'year', 'summary', 'description', 'published'] as $k) $p[$k] = $d[$k] ?? $p[$k];
    page($i !== null ? 'Projeyi düzenle' : 'Yeni proje', function () use ($p, $i) { ?>
      <a class="back" href="index.php">← Projelere dön</a>
      <form method="post" enctype="multipart/form-data" class="card">
        <h1><?= $i !== null ? 'Projeyi düzenle' : 'Yeni proje' ?></h1>
        <p class="muted">Sitedeki metinler İngilizce olduğu için başlık ve açıklamaları İngilizce yazın.</p>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= h($p['id']) ?>">
        <label>Proje başlığı *<input name="title" required maxlength="120" value="<?= h($p['title']) ?>" placeholder="ör. Full exterior refit, 48 m motor yacht"></label>
        <div class="row">
          <label>Tekne / proje türü<input name="vessel" maxlength="80" value="<?= h($p['vessel']) ?>" placeholder="ör. 48 m motor yacht"></label>
          <label>Konum<input name="location" maxlength="80" value="<?= h($p['location']) ?>" placeholder="ör. Viareggio, Italy"></label>
          <label>Yıl<input name="year" maxlength="12" inputmode="numeric" value="<?= h($p['year']) ?>" placeholder="<?= date('Y') ?>"></label>
        </div>
        <label>Kısa özet <small>(kartta görünür, en fazla 300 karakter)</small><textarea name="summary" maxlength="300" rows="2"><?= h($p['summary']) ?></textarea></label>
        <label>Detaylı açıklama <small>(projeye tıklanınca açılan pencerede görünür)</small><textarea name="description" maxlength="5000" rows="6"><?= h($p['description']) ?></textarea></label>

        <fieldset>
          <legend>Kapak fotoğrafı</legend>
          <?php if ($p['cover']): ?>
            <div class="thumbs"><figure><img src="../<?= h($p['cover']) ?>" alt=""><label class="chk"><input type="checkbox" name="remove[]" value="<?= h($p['cover']) ?>"> Kaldır</label></figure></div>
          <?php endif ?>
          <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
          <small class="muted">Kartlarda 4:3 oranında görünür. JPG, PNG veya WEBP, en fazla 10 MB.</small>
        </fieldset>

        <fieldset>
          <legend>Galeri fotoğrafları</legend>
          <?php if ($p['images']): ?><div class="thumbs">
            <?php foreach ($p['images'] as $rel): ?><figure><img src="../<?= h($rel) ?>" alt=""><label class="chk"><input type="checkbox" name="remove[]" value="<?= h($rel) ?>"> Kaldır</label></figure><?php endforeach ?>
          </div><?php endif ?>
          <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
          <small class="muted">Birden fazla fotoğraf seçebilirsiniz. Büyük fotoğraflar otomatik küçültülür.</small>
        </fieldset>

        <label class="chk big"><input type="checkbox" name="published" value="1" <?= ($p['published'] ?? true) ? 'checked' : '' ?>> Sitede yayınla</label>
        <div class="acts"><button class="btn">Kaydet</button><a class="btn line" href="index.php">Vazgeç</a></div>
      </form>
    <?php });
    exit;
}

if ($action === 'password') {
    page('Şifre değiştir', function () { ?>
      <a class="back" href="index.php">← Projelere dön</a>
      <form method="post" class="card narrow">
        <h1>Şifre değiştir</h1>
        <input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="do" value="password">
        <label>Mevcut şifre<input name="old" type="password" required autocomplete="current-password"></label>
        <label>Yeni şifre (en az 10 karakter)<input name="pass" type="password" required minlength="10" autocomplete="new-password"></label>
        <label>Yeni şifre tekrar<input name="pass2" type="password" required minlength="10" autocomplete="new-password"></label>
        <button class="btn">Şifreyi kaydet</button>
      </form>
    <?php });
    exit;
}

page('Projeler', function () use ($projects) { ?>
  <div class="top"><h1>Projeler</h1><a class="btn" href="?a=edit">+ Yeni proje ekle</a></div>
  <?php if (!$projects): ?>
    <div class="card empty"><p><b>Henüz proje yok.</b></p><p class="muted">İlk projeyi eklediğinizde sitede "Projects" bölümü ve menü linki otomatik olarak görünür.</p></div>
  <?php else: ?>
    <ul class="list">
    <?php foreach ($projects as $k => $p): $meta = implode(' · ', array_filter([$p['vessel'] ?? '', $p['location'] ?? '', $p['year'] ?? ''])); ?>
      <li class="card item<?= ($p['published'] ?? true) ? '' : ' off' ?>">
        <div class="ph"><?php if (!empty($p['cover'])): ?><img src="../<?= h($p['cover']) ?>" alt=""><?php endif ?></div>
        <div class="tx">
          <b><?= h($p['title']) ?></b>
          <span class="muted"><?= h($meta) ?></span>
          <span class="tag"><?= ($p['published'] ?? true) ? 'Yayında' : 'Gizli' ?> · <?= count($p['images'] ?? []) + (empty($p['cover']) ? 0 : 1) ?> fotoğraf</span>
        </div>
        <div class="ops">
          <a class="btn sm" href="?a=edit&amp;id=<?= h($p['id']) ?>">Düzenle</a>
          <?php foreach ([['toggle', ($p['published'] ?? true) ? 'Gizle' : 'Yayınla', ''], ['move', '↑', 'up'], ['move', '↓', 'down']] as [$do, $lbl, $dir]):
            if ($do === 'move' && (($dir === 'up' && $k === 0) || ($dir === 'down' && $k === count($projects) - 1))) continue; ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="do" value="<?= $do ?>"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn line sm" <?= $do === 'move' ? 'aria-label="' . ($dir === 'up' ? 'Yukarı taşı' : 'Aşağı taşı') . '"' : '' ?>><?= $lbl ?></button></form>
          <?php endforeach ?>
          <form method="post" onsubmit="return confirm('Bu proje ve fotoğrafları kalıcı olarak silinecek. Emin misiniz?')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= h($p['id']) ?>"><button class="btn danger sm">Sil</button></form>
        </div>
      </li>
    <?php endforeach ?>
    </ul>
  <?php endif ?>
<?php });

/* ---------- Sayfa şablonu ---------- */
function page(string $title, callable $body): void {
    $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?> · AXON panel</title>
<link rel="icon" href="../img/logo.png">
<style>
@font-face{font-family:"Montserrat";font-weight:300 700;font-display:swap;src:url(../fonts/montserrat-latin-ext.woff2) format("woff2");unicode-range:U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1E00-1E9F,U+20A0-20AB,U+20AD-20C4,U+2C60-2C7F,U+A720-A7FF}
@font-face{font-family:"Montserrat";font-weight:300 700;font-display:swap;src:url(../fonts/montserrat-latin.woff2) format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+2000-206F,U+20AC,U+2122,U+2212,U+FEFF,U+FFFD}
:root{--navy:#0d1b2e;--teal:#139ea3;--tealink:#0a7479;--teal-d:#085e62;--alt:#f3f6f8;--soft:#4f5d6c;--line:#e1e6eb;--bad:#b42318}
*{box-sizing:border-box;min-width:0}
html{-webkit-tap-highlight-color:transparent}
body{margin:0;background:var(--alt);color:var(--navy);font:16px/1.6 Montserrat,"Segoe UI",Helvetica,Arial,sans-serif}
header{background:#fff;border-bottom:1px solid var(--line)}
header div{max-width:1000px;margin:0 auto;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
header img{height:46px;display:block}
header nav{display:flex;gap:18px;font-size:15px;font-weight:500}
header nav a{color:var(--navy);text-decoration:none;padding:10px 0}
main{max-width:1000px;margin:0 auto;padding:28px 20px 60px}
h1{font-size:28px;font-weight:600;margin:0 0 12px;line-height:1.2}
.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:24px}
.narrow{max-width:440px;margin:40px auto}
form.card{display:grid;gap:16px}
label{display:grid;gap:6px;font-size:14.5px;font-weight:500}
small{font-weight:400}
input:not([type=checkbox]):not([type=file]),textarea{font:inherit;font-size:16px;color:var(--navy);border:1px solid #cfd7de;border-radius:8px;padding:11px 13px;width:100%;background:#fff}
input:focus,textarea:focus{outline:none;border-color:var(--teal);box-shadow:0 0 0 3px rgba(19,158,163,.18)}
input[type=file]{font:inherit;font-size:15px}
textarea{resize:vertical}
fieldset{border:1px solid var(--line);border-radius:10px;padding:14px 16px;display:grid;gap:10px}
legend{font-weight:600;padding:0 6px}
.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 22px;border-radius:6px;border:0;background:var(--tealink);color:#fff;font:inherit;font-weight:600;font-size:15px;text-decoration:none;cursor:pointer;touch-action:manipulation}
.btn:active{transform:scale(.97)}
.btn.line{background:#fff;color:var(--navy);box-shadow:inset 0 0 0 1.5px var(--navy)}
.btn.danger{background:#fff;color:var(--bad);box-shadow:inset 0 0 0 1.5px #f1c4bf}
.btn.sm{min-height:40px;padding:0 14px;font-size:14px}
@media(hover:hover){.btn:hover{background:var(--teal-d)}.btn.line:hover{background:var(--navy);color:#fff}.btn.danger:hover{background:var(--bad);color:#fff}}
:focus-visible{outline:3px solid var(--teal);outline-offset:2px}
.muted{color:var(--soft);font-weight:400}
.msg{padding:12px 16px;border-radius:8px;margin:0 0 18px;font-weight:500}
.msg.ok{background:#e3f5f3;color:var(--teal-d)}.msg.bad{background:#fdecea;color:var(--bad)}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.top h1{margin:0}
.back{display:inline-block;margin-bottom:14px;color:var(--tealink);font-weight:500;text-decoration:none;padding:8px 0}
.list{list-style:none;margin:0;padding:0;display:grid;gap:12px}
.item{display:grid;grid-template-columns:120px minmax(0,1fr) auto;gap:18px;align-items:center;padding:14px}
.item.off{opacity:.65}
.item .ph{aspect-ratio:4/3;border-radius:8px;background:var(--alt);overflow:hidden}
.item .ph img{width:100%;height:100%;object-fit:cover;display:block}
.tx{display:grid;gap:2px}
.tag{font-size:13px;color:var(--tealink);font-weight:500}
.ops{display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end}
.ops form{margin:0}
@media(max-width:700px){.item{grid-template-columns:88px minmax(0,1fr)}.ops{grid-column:1/-1;justify-content:flex-start}}
.thumbs{display:flex;flex-wrap:wrap;gap:10px}
.thumbs figure{margin:0;width:120px;display:grid;gap:4px}
.thumbs img{width:120px;height:90px;object-fit:cover;border-radius:6px;display:block}
.chk{display:flex;align-items:center;gap:8px;font-weight:500}
.chk input{width:20px;height:20px;accent-color:var(--tealink)}
.chk.big{font-size:16px}
.acts{display:flex;gap:10px;flex-wrap:wrap}
.empty{text-align:center;padding:40px 24px}
</style>
</head>
<body>
<header><div>
  <a href="../" target="_blank" rel="noopener" title="Siteyi aç"><img src="../img/logo.png" alt="AXON Yacht Finishing"></a>
  <?php if (!empty($_SESSION['auth'])): ?>
  <nav><a href="index.php">Projeler</a><a href="../" target="_blank" rel="noopener">Siteyi görüntüle</a><a href="?a=password">Şifre</a><a href="?a=logout">Çıkış</a></nav>
  <?php endif ?>
</div></header>
<main>
  <?php if ($flash): ?><p class="msg <?= h($flash[1]) ?>" role="status"><?= h($flash[0]) ?></p><?php endif ?>
  <?php $body(); ?>
</main>
</body>
</html>
<?php }
