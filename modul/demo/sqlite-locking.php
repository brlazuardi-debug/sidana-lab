<?php
// Demo P11: perilaku penguncian SQLite (mode WAL, transaksi DEFERRED).
// Jalankan dari folder sidana-lab:
//   podman run --rm -v ./modul/demo:/w:Z docker.io/library/php:8.3-cli-alpine php /w/sqlite-locking.php
@unlink('/w/t.db');
$mk = function () { $p = new PDO('sqlite:/w/t.db'); $p->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $p->exec('PRAGMA busy_timeout=3000'); $p->exec('PRAGMA journal_mode=WAL'); return $p; };
$a = $mk(); $b = $mk();
$a->exec('CREATE TABLE d(id INTEGER PRIMARY KEY, saldo INT)'); $a->exec('INSERT INTO d VALUES (1, 500000)');

echo "Skenario 1: DEFERRED, baca dulu lalu tulis\n";
$a->beginTransaction(); $s = $a->query('SELECT saldo FROM d WHERE id=1')->fetchColumn();
echo "  A membaca saldo=$s\n";
$b->beginTransaction(); $b->exec('UPDATE d SET saldo=saldo-200000 WHERE id=1'); $b->commit();
echo "  B mengurangi 200000 & commit\n";
$t = microtime(true);
try { $a->exec('UPDATE d SET saldo=' . ($s - 200000) . ' WHERE id=1'); $a->commit(); echo "  A berhasil menulis (lost update!)\n"; }
catch (PDOException $e) { $a->rollBack(); printf("  A GAGAL setelah %.2fs: %s\n", microtime(true)-$t, $e->getMessage()); }

echo "Skenario 2: UPDATE atomik bersyarat lebih dulu\n";
$a->beginTransaction(); $n = $a->exec('UPDATE d SET saldo=saldo-200000 WHERE id=1 AND saldo>=200000'); $a->commit();
echo "  A: baris ter-update=$n, saldo=" . $a->query('SELECT saldo FROM d')->fetchColumn() . "\n";
$n = $b->exec('UPDATE d SET saldo=saldo-200000 WHERE id=1 AND saldo>=200000');
echo "  B: baris ter-update=$n (ditolak karena saldo kurang), saldo=" . $b->query('SELECT saldo FROM d')->fetchColumn() . "\n";
