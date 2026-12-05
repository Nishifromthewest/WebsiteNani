<?php
/**
 * paths.php — where the site keeps its data (orders, menu edits, event requests, staff records).
 *
 * Safest: a folder called "nani-data" NEXT TO the web root (e.g. next to public_html on Hostinger),
 * so no web request can ever reach it, even if .htaccess is ignored. Create it once, writable by PHP:
 *     domains/naniantwerp.be/public_html      <- the site
 *     domains/naniantwerp.be/nani-data        <- create this (empty) folder
 * If that folder does not exist, the site falls back to site/data and site/staff/data inside the
 * web root, protected only by .htaccess (Admin → Overzicht then shows a warning).
 */
if (!defined('NANI_DATA')) {
    $__out = dirname(__DIR__, 2) . '/nani-data';
    define('NANI_DATA_OUTSIDE', is_dir($__out) && is_writable($__out));
    define('NANI_DATA', NANI_DATA_OUTSIDE ? $__out . '/site' : dirname(__DIR__) . '/data');
    define('NANI_STAFF_DATA', NANI_DATA_OUTSIDE ? $__out . '/staff' : dirname(__DIR__) . '/staff/data');
    foreach ([NANI_DATA, NANI_STAFF_DATA] as $__d) if (NANI_DATA_OUTSIDE && !is_dir($__d)) @mkdir($__d, 0750, true);
    unset($__out, $__d);
    if (NANI_DATA_OUTSIDE) nani_data_migrate();
}

/**
 * Exclusive lock for a data file, held on a separate "<file>.lock" so that the file itself can be
 * replaced atomically (write temp + rename) without losing an append that was waiting for the lock.
 * Returns the handle; release with nani_unlock().
 */
function nani_lock($file)
{
    $h = fopen($file . '.lock', 'c');
    if ($h) flock($h, LOCK_EX);
    return $h;
}
function nani_unlock($h) { if ($h) { flock($h, LOCK_UN); fclose($h); } }

/** Replace a file's contents atomically (temp file in the same folder, then rename). */
function nani_write_atomic($file, $data)
{
    $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $data) !== strlen($data)) { @unlink($tmp); return false; }
    @chmod($tmp, 0640);
    if (!rename($tmp, $file)) { @unlink($tmp); return false; }
    return true;
}

/**
 * First run after "nani-data" was created next to the web root (QA PR2-1): copy the data that is still
 * in site/data and site/staff/data into it, so no orders, users or records disappear and the admin
 * setup does not reopen. Existing files in nani-data are never overwritten. The old copies stay where
 * they were (still blocked by .htaccess); the admin is told to delete them after checking.
 */
function nani_data_migrate()
{
    $base = dirname(NANI_DATA);
    if (is_file($base . '/.migrated')) return;
    $lk = fopen($base . '/.migrate.lock', 'c'); if (!$lk) return;
    flock($lk, LOCK_EX);
    if (!is_file($base . '/.migrated')) {
        $ok = true; $n = 0;
        foreach ([dirname(__DIR__) . '/data' => NANI_DATA, dirname(__DIR__) . '/staff/data' => NANI_STAFF_DATA] as $from => $to) {
            if (!is_dir($from)) continue;
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
            foreach ($it as $f) {
                $rel = substr($f->getPathname(), strlen($from) + 1);
                if (in_array($rel, ['index.html', '.htaccess'], true)) continue;
                $dest = $to . '/' . $rel;
                if ($f->isDir()) { if (!is_dir($dest)) $ok = @mkdir($dest, 0750, true) && $ok; continue; }
                if (is_file($dest)) continue;
                if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0750, true);
                if (@copy($f->getPathname(), $dest)) $n++; else $ok = false;
            }
        }
        if ($ok) file_put_contents($base . '/.migrated', json_encode(['at' => date('c'), 'files' => $n]));
    }
    flock($lk, LOCK_UN); fclose($lk);
}

/** Files left in the old in-web-root data folders (after a migration they can be deleted). */
function nani_data_leftovers()
{
    $n = 0;
    foreach ([dirname(__DIR__) . '/data', dirname(__DIR__) . '/staff/data'] as $d)
        foreach ((array)@scandir($d) as $f) if ($f && $f[0] !== '.' && $f !== 'index.html') $n++;
    return $n;
}
