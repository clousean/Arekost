<?php
require_once 'config.php';

$db = getDB();

// ============================================================
//  Ambil parameter filter dari URL
// ============================================================
$filter_jenis = $_GET['jenis']  ?? 'semua';
$filter_harga = $_GET['harga']  ?? 'semua';
$filter_kampus= $_GET['kampus'] ?? 'semua';
$keyword      = trim($_GET['q'] ?? '');

// ============================================================
//  Build Query dengan filter
// ============================================================
$where   = ["k.status_aktif = 1"];
$params  = [];

if ($filter_jenis !== 'semua') {
    $where[]  = "k.jenis_kost = ?";
    $params[] = $filter_jenis;
}
if ($filter_kampus !== 'semua') {
    $where[]  = "k.id_kampus_terdekat = ?";
    $params[] = (int)$filter_kampus;
}
if ($keyword !== '') {
    $where[]  = "(k.nama_kost LIKE ? OR a.kecamatan LIKE ? OR a.jalan LIKE ?)";
    $kw = "%$keyword%";
    $params[] = $kw; $params[] = $kw; $params[] = $kw;
}

// Filter harga via subquery
$hargaJoin = "";
$hargaWhere = "";
if ($filter_harga === 'murah') {
    $hargaWhere = "AND harga_min <= 500000";
} elseif ($filter_harga === 'sedang') {
    $hargaWhere = "AND harga_min BETWEEN 500001 AND 1000000";
} elseif ($filter_harga === 'mahal') {
    $hargaWhere = "AND harga_min > 1000000";
}

$whereStr = "WHERE " . implode(" AND ", $where);

$sql = "
    SELECT
        k.id_kost,
        k.nama_kost,
        k.jenis_kost,
        k.jarak_kampus_terdekat,
        a.kecamatan,
        a.jalan,
        kp.nama_kampus,
        kp.singkatan,
        (SELECT MIN(harga_kamar) FROM kamar WHERE id_kost = k.id_kost AND status_kamar = 'tersedia') AS harga_min,
        (SELECT SUM(jumlah_unit) FROM kamar WHERE id_kost = k.id_kost AND status_kamar = 'tersedia') AS unit_tersedia,
        (SELECT url_foto FROM foto WHERE id_kost = k.id_kost AND is_cover = 1 LIMIT 1) AS foto_cover
    FROM kost k
    JOIN alamat a ON k.id_alamat = a.id_alamat
    LEFT JOIN kampus kp ON k.id_kampus_terdekat = kp.id_kampus
    $whereStr
    HAVING harga_min IS NOT NULL $hargaWhere
    ORDER BY k.created_at DESC
";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$kosts = $stmt->fetchAll();

// Ambil daftar kampus untuk filter dropdown & navbar
$kampusList = $db->query("SELECT id_kampus, nama_kampus, singkatan, COALESCE(logo_url, '') as logo_url FROM kampus ORDER BY nama_kampus")->fetchAll();

// Ambil daftar kecamatan/lokasi unik dari tabel alamat (yang punya kost aktif)
$lokasiList = $db->query("
    SELECT DISTINCT a.kecamatan, COUNT(k.id_kost) as jumlah_kost
    FROM alamat a
    JOIN kost k ON k.id_alamat = a.id_alamat
    WHERE k.status_aktif = 1
    GROUP BY a.kecamatan
    ORDER BY jumlah_kost DESC, a.kecamatan ASC
")->fetchAll();

// Ambil desa/kelurahan populer untuk dropdown lokasi
$desaList = $db->query("
    SELECT DISTINCT a.desa, a.kecamatan, COUNT(k.id_kost) as jumlah_kost
    FROM alamat a
    JOIN kost k ON k.id_alamat = a.id_alamat
    WHERE k.status_aktif = 1 AND a.desa IS NOT NULL AND a.desa != ''
    GROUP BY a.desa, a.kecamatan
    ORDER BY jumlah_kost DESC, a.desa ASC
    LIMIT 12
")->fetchAll();

$totalKost = count($kosts);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Arekost — Temukan Kost Nyaman di Malang</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{
  --blue:    #085AA1;
  --cyan:    #0CC4F2;
  --yellow:  #F2E231;
  --bg:      #f0f4fa;
  --text:    #1a1a2e;
  --muted:   #6b7280;
  --border:  #e2eaf5;
  --white:   #ffffff;
  --shadow:  0 4px 20px rgba(8,90,161,0.10);
  --radius:  16px;
}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);}

/* ── NAVBAR ── */
nav{
  position:sticky;top:0;z-index:200;
  background:var(--blue);height:68px;
  display:flex;align-items:center;padding:0 32px;gap:16px;
  box-shadow:0 2px 16px rgba(8,90,161,0.3);
}
.nav-logo{
  display:flex;align-items:center;
  text-decoration:none;flex-shrink:0;
}
.nav-logo img{
  height:80px;width:auto;
  object-fit:contain;
}
.search-wrap{
  flex:1;max-width:460px;display:flex;
  background:rgba(255,255,255,0.13);border:1.5px solid rgba(255,255,255,0.25);
  border-radius:10px;overflow:hidden;
}
.search-wrap input{
  flex:1;border:none;background:transparent;padding:10px 16px;
  font-size:13px;color:white;font-family:'Plus Jakarta Sans',sans-serif;outline:none;
}
.search-wrap input::placeholder{color:rgba(255,255,255,0.55);}
.search-wrap button{
  background:var(--yellow);border:none;padding:10px 18px;
  cursor:pointer;font-size:15px;font-weight:800;color:var(--blue);
  transition:background 0.2s;
}
.search-wrap button:hover{background:#e8d800;}

/* ── NAV MENU (kiri — kosong, dipertahankan untuk kompatibilitas) ── */
.nav-menu{
  display:flex;align-items:center;gap:4px;flex-shrink:0;
}
.nav-dropdown{
  position:relative;
}
.nav-dropdown-btn{
  display:flex;align-items:center;gap:6px;
  background:rgba(255,255,255,0.12);
  border:1.5px solid rgba(255,255,255,0.22);
  border-radius:8px;padding:8px 14px;
  color:white;font-family:Montserrat,sans-serif;
  font-weight:700;font-size:12px;cursor:pointer;
  transition:all 0.2s;white-space:nowrap;
  letter-spacing:.3px;
}
.nav-dropdown-btn:hover,
.nav-dropdown.open .nav-dropdown-btn{
  background:rgba(255,255,255,0.22);
  border-color:var(--yellow);
  color:var(--yellow);
}
.nav-dropdown-btn .arrow{
  font-size:9px;transition:transform 0.25s;display:inline-block;
}
.nav-dropdown.open .nav-dropdown-btn .arrow{
  transform:rotate(180deg);
}

/* Panel dropdown */
.nav-dropdown-panel{
  display:none;
  position:absolute;top:calc(100% + 10px);left:0;
  background:white;border-radius:14px;
  box-shadow:0 8px 40px rgba(8,90,161,0.18);
  border:1.5px solid var(--border);
  min-width:280px;z-index:300;
  overflow:hidden;
  animation:dropIn 0.2s ease;
}
@keyframes dropIn{
  from{opacity:0;transform:translateY(-8px);}
  to{opacity:1;transform:translateY(0);}
}
.nav-dropdown.open .nav-dropdown-panel{display:block;}

/* Header panel */
.panel-header{
  background:linear-gradient(135deg,var(--blue),#0a7bc4);
  padding:14px 18px;
  font-family:Montserrat,sans-serif;font-weight:800;
  font-size:11px;color:white;letter-spacing:.5px;
  display:flex;align-items:center;gap:8px;
}
.panel-header-icon{font-size:16px;}

/* Grup lokasi */
.panel-group{padding:10px 0;}
.panel-group-title{
  font-family:Montserrat,sans-serif;font-weight:700;
  font-size:9px;color:#94a3b8;letter-spacing:.8px;
  padding:6px 18px 4px;text-transform:uppercase;
}
.panel-item{
  display:flex;align-items:center;justify-content:space-between;
  padding:9px 18px;text-decoration:none;color:var(--text);
  font-size:13px;font-weight:500;transition:background 0.15s;
  gap:8px;
}
.panel-item:hover{background:#f0f6ff;color:var(--blue);}
.panel-item-left{display:flex;align-items:center;gap:8px;}
.panel-item-icon{font-size:15px;flex-shrink:0;width:20px;text-align:center;}
.panel-item-name{font-weight:600;font-size:13px;}
.panel-item-sub{font-size:11px;color:var(--muted);margin-top:1px;}
.panel-badge{
  background:#f0f6ff;color:var(--blue);
  font-family:Montserrat,sans-serif;font-weight:700;
  font-size:10px;padding:2px 8px;border-radius:10px;
  flex-shrink:0;
}
.panel-divider{height:1px;background:var(--border);margin:4px 18px;}

/* Panel kampus — 2 kolom */
.panel-kampus-grid{
  display:grid;grid-template-columns:1fr 1fr;
  gap:2px;padding:8px 10px 10px;
}
.panel-kampus-item{
  display:flex;align-items:center;gap:8px;
  padding:9px 10px;border-radius:8px;
  text-decoration:none;color:var(--text);
  transition:background 0.15s;
}
.panel-kampus-item:hover{background:#f0f6ff;}
.panel-kampus-badge{
  width:34px;height:34px;border-radius:8px;
  background:linear-gradient(135deg,var(--blue),var(--cyan));
  display:flex;align-items:center;justify-content:center;
  font-family:Montserrat,sans-serif;font-weight:900;
  font-size:9px;color:white;flex-shrink:0;
  letter-spacing:-.3px;text-align:center;line-height:1.1;
  overflow:hidden;
}
.panel-kampus-info{}
.panel-kampus-singkat{
  font-family:Montserrat,sans-serif;font-weight:800;
  font-size:12px;color:var(--blue);
}
.panel-kampus-nama{
  font-size:10px;color:var(--muted);
  white-space:nowrap;overflow:hidden;
  text-overflow:ellipsis;max-width:100px;
}

/* Panel harga — dihapus */

.nav-right{
  margin-left:auto;
  display:flex;align-items:center;gap:10px;flex-shrink:0;
}
.nav-menu-right{
  display:flex;align-items:center;gap:4px;margin-left:0;
}
.nav-stat{
  color:rgba(255,255,255,0.75);
  font-size:12px;font-weight:600;white-space:nowrap;
}
.nav-stat b{color:var(--yellow);}

/* ── HERO (Banner sebagai Hero) ── */
.hero{
  position:relative;overflow:hidden;
  background:#085AA1;
}
/* Slider container */
.hero-track-wrap{
  position:relative;overflow:hidden;
  height:240px;
}
.hero-track{
  display:flex;
  transition:transform 0.6s cubic-bezier(.77,0,.18,1);
  height:100%;
}
.hero-slide{
  min-width:100%;height:100%;
  position:relative;overflow:hidden;flex-shrink:0;
}
.hero-slide img{
  width:100%;height:100%;
  object-fit:cover;object-position:center;
  display:block;
}
/* gradient overlay — dimatikan agar gambar tampil bersih */
.hero-slide-overlay{display:none;}
/* teks di dalam slide */
.hero-inner{
  position:absolute;top:50%;left:48px;
  transform:translateY(-50%);
  z-index:5;max-width:560px;
}
.hero h1{
  font-family:Montserrat,sans-serif;font-weight:900;font-size:36px;
  color:white;line-height:1.15;margin-bottom:10px;
  text-shadow:0 2px 12px rgba(0,0,0,0.25);
}
.hero h1 span{color:var(--yellow);}
.hero p{
  color:rgba(255,255,255,0.88);font-size:14px;line-height:1.65;
  text-shadow:0 1px 6px rgba(0,0,0,0.2);
}
/* dots */
.hero-dots{
  position:absolute;bottom:14px;left:50%;
  transform:translateX(-50%);
  display:flex;gap:7px;z-index:10;
}
.hero-dot{
  width:7px;height:7px;border-radius:50%;
  background:rgba(255,255,255,0.45);
  border:none;cursor:pointer;padding:0;
  transition:all 0.25s;
}
.hero-dot.active{
  background:var(--yellow);
  width:22px;border-radius:4px;
}
/* arrows */
.hero-arrow{
  position:absolute;top:50%;transform:translateY(-50%);
  width:36px;height:36px;z-index:10;
  background:rgba(255,255,255,0.18);
  backdrop-filter:blur(6px);
  border:1.5px solid rgba(255,255,255,0.35);
  border-radius:50%;color:white;font-size:18px;
  cursor:pointer;display:flex;align-items:center;
  justify-content:center;transition:all 0.2s;line-height:1;
}
.hero-arrow:hover{background:rgba(255,255,255,0.32);}
.hero-arrow.prev{left:16px;}
.hero-arrow.next{right:16px;}

/* ── FILTER BAR ── */
.filter-bar{
  background:white;padding:14px 32px;
  display:flex;align-items:center;gap:8px;flex-wrap:wrap;
  border-bottom:2px solid var(--border);
  position:sticky;top:68px;z-index:100;
  box-shadow:0 2px 8px rgba(0,0,0,0.04);
}
.filter-label{
  font-family:Montserrat,sans-serif;font-weight:700;font-size:10px;
  color:#94a3b8;letter-spacing:.5px;flex-shrink:0;
}
.fsep{width:1px;height:22px;background:var(--border);margin:0 4px;}
.chip{
  padding:6px 14px;border-radius:30px;border:1.5px solid var(--border);
  background:white;color:var(--blue);
  font-family:Montserrat,sans-serif;font-weight:700;font-size:11px;
  cursor:pointer;transition:all 0.18s;white-space:nowrap;text-decoration:none;
  display:inline-block;
}
.chip:hover{border-color:var(--blue);background:#f0f6ff;}
.chip.act{background:var(--blue);color:white;border-color:var(--blue);}
.chip.act-green{background:#22c55e;color:white;border-color:#22c55e;}
.chip.act-orange{background:#f97316;color:white;border-color:#f97316;}
.chip.act-red{background:#ef4444;color:white;border-color:#ef4444;}

/* ── MAIN CONTENT ── */
.main-wrap{max-width:1280px;margin:0 auto;padding:32px 32px 64px;}
.results-header{
  display:flex;align-items:center;justify-content:space-between;
  margin-bottom:24px;
}
.results-title{
  font-family:Montserrat,sans-serif;font-weight:800;font-size:18px;color:var(--blue);
}
.results-count{font-size:13px;color:var(--muted);}

/* ── KOST GRID ── */
.kost-grid{
  display:grid;
  grid-template-columns:repeat(auto-fill, minmax(300px, 1fr));
  gap:24px;
}

/* ── KOST CARD ── */
.kcard{
  background:white;border-radius:var(--radius);
  box-shadow:var(--shadow);overflow:hidden;
  transition:transform 0.25s,box-shadow 0.25s;
  cursor:pointer;border:1.5px solid transparent;
  text-decoration:none;color:inherit;display:block;
}
.kcard:hover{
  transform:translateY(-6px);
  box-shadow:0 16px 40px rgba(8,90,161,0.18);
  border-color:var(--cyan);
}
.kcard-img{
  height:185px;overflow:hidden;position:relative;
}
.kcard-img img{
  width:100%;height:100%;object-fit:cover;
  transition:transform 0.4s;display:block;
}
.kcard:hover .kcard-img img{transform:scale(1.06);}
.kcard-badge{
  position:absolute;top:12px;left:12px;
  padding:4px 12px;border-radius:20px;
  font-family:Montserrat,sans-serif;font-weight:800;font-size:10px;
  letter-spacing:.5px;text-transform:uppercase;
  backdrop-filter:blur(8px);
}
.badge-putra {background:rgba(8,90,161,0.85);color:white;}
.badge-putri {background:rgba(194,24,91,0.85);color:white;}
.badge-campur{background:rgba(12,196,242,0.85);color:white;}
.kcard-unit{
  position:absolute;top:12px;right:12px;
  background:rgba(34,197,94,0.9);color:white;
  font-size:10px;font-weight:700;padding:4px 10px;border-radius:20px;
  backdrop-filter:blur(8px);
}
.kcard-unit.penuh{background:rgba(239,68,68,0.9);}
.kcard-body{padding:18px 20px;}
.kcard-name{
  font-family:Montserrat,sans-serif;font-weight:700;font-size:15px;
  color:var(--blue);margin-bottom:5px;
  white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
}
.kcard-loc{
  display:flex;align-items:center;gap:5px;
  font-size:12px;color:var(--muted);margin-bottom:10px;
}
.kcard-loc::before{content:'📍';font-size:11px;}
.kcard-kampus{
  display:flex;align-items:center;gap:5px;
  font-size:11px;color:#7c3aed;font-weight:600;margin-bottom:10px;
}
.kcard-kampus::before{content:'🎓';}
.kcard-fas{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px;}
.fas-tag{
  background:#f0f6ff;color:var(--blue);
  font-size:10px;font-weight:600;padding:3px 9px;border-radius:6px;
}
.kcard-footer{
  display:flex;align-items:center;justify-content:space-between;
  padding-top:12px;border-top:1.5px solid var(--border);
}
.kcard-price{
  font-family:Montserrat,sans-serif;font-weight:900;font-size:17px;color:var(--blue);
}
.kcard-price small{font-size:11px;font-weight:400;color:var(--muted);}
.btn-detail{
  background:var(--blue);color:white;border:none;
  padding:8px 16px;border-radius:8px;font-size:12px;
  font-family:Montserrat,sans-serif;font-weight:700;cursor:pointer;
  transition:background 0.2s;
}
.btn-detail:hover{background:#0a7bc4;}

/* ── EMPTY STATE ── */
.empty{
  text-align:center;padding:80px 20px;
  grid-column:1/-1;
}
.empty-icon{font-size:56px;margin-bottom:16px;display:block;}
.empty h3{
  font-family:Montserrat,sans-serif;font-weight:700;font-size:18px;
  color:var(--blue);margin-bottom:8px;
}
.empty p{font-size:14px;color:var(--muted);}



/* ── FOOTER ── */
footer{
  background:#03254d;color:rgba(255,255,255,0.45);
  text-align:center;padding:24px;font-size:12px;
}
footer b{color:var(--yellow);}

/* ── RESPONSIVE ── */
@media(max-width:768px){
  nav{padding:0 16px;gap:10px;}
  .nav-menu{display:none;}
  .hero-track-wrap{height:160px;}
  .hero-inner{left:16px;max-width:80%;}
  .hero h1{font-size:20px;}
  .hero p{font-size:12px;}
  .filter-bar{padding:12px 16px;}
  .main-wrap{padding:20px 16px 48px;}
}
</style>
</head>
<body>

<!-- ══ NAVBAR ══ -->
<nav>
  <a class="nav-logo" href="index.php">
    <img src="assets/logo_arekost.png" alt="Arekost">
  </a>

  <form class="search-wrap" method="GET" action="index.php">
    <?php if($filter_jenis!=='semua'): ?>
      <input type="hidden" name="jenis" value="<?= htmlspecialchars($filter_jenis) ?>">
    <?php endif; ?>
    <input type="text" name="q"
           placeholder="Cari nama kost, lokasi, kecamatan..."
           value="<?= htmlspecialchars($keyword) ?>">
    <button type="submit">🔍</button>
  </form>

  <!-- MENU KANAN (Lokasi & Kampus) -->
  <div class="nav-right">
    <div class="nav-stat">
      <b><?= $totalKost ?></b> kost ditemukan
    </div>
    <div class="nav-menu nav-menu-right">

      <!-- DROPDOWN: LOKASI (kanan) -->
      <div class="nav-dropdown" id="ddLokasiR">
        <button class="nav-dropdown-btn" onclick="toggleDD('ddLokasiR')">
          📍 LOKASI <span class="arrow">▼</span>
        </button>
        <div class="nav-dropdown-panel" style="right:0;left:auto;">
          <div class="panel-header">
            <span class="panel-header-icon">🗺️</span>
            DAERAH SEKITAR KOST
          </div>
          <div class="panel-group">
            <div class="panel-group-title">Kecamatan</div>
            <?php foreach ($lokasiList as $lok): ?>
            <a class="panel-item"
               href="?<?= http_build_query(['q'=>$lok['kecamatan'],'jenis'=>$filter_jenis,'harga'=>$filter_harga,'kampus'=>$filter_kampus]) ?>">
              <div class="panel-item-left">
                <span class="panel-item-icon">🏘️</span>
                <div><div class="panel-item-name"><?= htmlspecialchars($lok['kecamatan']) ?></div></div>
              </div>
              <span class="panel-badge"><?= $lok['jumlah_kost'] ?> kost</span>
            </a>
            <?php endforeach; ?>
            <?php if (!empty($desaList)): ?>
            <div class="panel-divider"></div>
            <div class="panel-group-title">Kelurahan / Area Populer</div>
            <?php foreach ($desaList as $desa): if (!$desa['desa']) continue; ?>
            <a class="panel-item"
               href="?<?= http_build_query(['q'=>$desa['desa'],'jenis'=>$filter_jenis,'harga'=>$filter_harga,'kampus'=>$filter_kampus]) ?>">
              <div class="panel-item-left">
                <span class="panel-item-icon">📌</span>
                <div>
                  <div class="panel-item-name"><?= htmlspecialchars($desa['desa']) ?></div>
                  <div class="panel-item-sub"><?= htmlspecialchars($desa['kecamatan']) ?></div>
                </div>
              </div>
              <span class="panel-badge"><?= $desa['jumlah_kost'] ?> kost</span>
            </a>
            <?php endforeach; endif; ?>
            <?php if (empty($lokasiList)): ?>
            <?php $areaPop2=[
              ['nama'=>'Sigura-gura','ket'=>'Lowokwaru','q'=>'Sigura-gura'],
              ['nama'=>'Dinoyo','ket'=>'Lowokwaru','q'=>'Dinoyo'],
              ['nama'=>'Sumbersari','ket'=>'Lowokwaru','q'=>'Sumbersari'],
              ['nama'=>'Ketawanggede','ket'=>'Lowokwaru','q'=>'Ketawanggede'],
              ['nama'=>'Tlogomas','ket'=>'Lowokwaru','q'=>'Tlogomas'],
            ]; foreach($areaPop2 as $a): ?>
            <a class="panel-item" href="?q=<?= urlencode($a['q']) ?>">
              <div class="panel-item-left">
                <span class="panel-item-icon">📌</span>
                <div>
                  <div class="panel-item-name"><?= $a['nama'] ?></div>
                  <div class="panel-item-sub"><?= $a['ket'] ?></div>
                </div>
              </div>
            </a>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

      <!-- DROPDOWN: KAMPUS (kanan) -->
      <div class="nav-dropdown" id="ddKampusR">
        <button class="nav-dropdown-btn" onclick="toggleDD('ddKampusR')">
          🎓 KAMPUS <span class="arrow">▼</span>
        </button>
        <div class="nav-dropdown-panel" style="right:0;left:auto;min-width:340px;">
          <div class="panel-header">
            <span class="panel-header-icon">🏫</span>
            KOST DEKAT KAMPUS
          </div>
          <div class="panel-kampus-grid">
            <?php foreach ($kampusList as $kp):
              $words = explode(' ', $kp['singkatan'] ?? $kp['nama_kampus']);
              $initials = implode('', array_map(fn($w)=>strtoupper(substr($w,0,1)), array_slice($words,0,2)));
            ?>
            <a class="panel-kampus-item"
               href="?<?= http_build_query(['kampus'=>$kp['id_kampus'],'jenis'=>$filter_jenis,'harga'=>$filter_harga,'q'=>$keyword]) ?>">
              <div class="panel-kampus-badge">
                <?php if (!empty($kp['logo_url'])): ?>
                  <img src="<?= htmlspecialchars($kp['logo_url']) ?>"
                       alt="<?= htmlspecialchars($kp['singkatan']) ?>"
                       style="width:34px;height:34px;object-fit:contain;border-radius:6px;"
                       onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                  <span style="display:none;width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,var(--blue),var(--cyan));align-items:center;justify-content:center;font-family:Montserrat,sans-serif;font-weight:900;font-size:9px;color:white;">
                    <?= htmlspecialchars($kp['singkatan'] ?? $initials) ?>
                  </span>
                <?php else: ?>
                  <?= htmlspecialchars($kp['singkatan'] ?? $initials) ?>
                <?php endif; ?>
              </div>
              <div class="panel-kampus-info">
                <div class="panel-kampus-singkat"><?= htmlspecialchars($kp['singkatan'] ?? '-') ?></div>
                <div class="panel-kampus-nama"><?= htmlspecialchars($kp['nama_kampus']) ?></div>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
          <div style="padding:0 14px 12px;">
            <a href="?kampus=semua&jenis=<?= urlencode($filter_jenis) ?>"
               style="display:block;text-align:center;background:#f0f6ff;color:var(--blue);
                      font-family:Montserrat,sans-serif;font-weight:700;font-size:11px;
                      padding:9px;border-radius:8px;text-decoration:none;
                      border:1.5px solid var(--border);transition:all 0.2s;"
               onmouseover="this.style.background='#dbeafe'"
               onmouseout="this.style.background='#f0f6ff'">
              Lihat Semua Kampus →
            </a>
          </div>
        </div>
      </div>

    </div><!-- end nav-menu-right -->
  </div><!-- end nav-right -->
</nav>

<script>
// Toggle dropdown + tutup saat klik luar
function toggleDD(id) {
  const all = document.querySelectorAll('.nav-dropdown');
  all.forEach(el => {
    if (el.id !== id) el.classList.remove('open');
  });
  document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click', function(e) {
  if (!e.target.closest('.nav-dropdown')) {
    document.querySelectorAll('.nav-dropdown').forEach(el => el.classList.remove('open'));
  }
});
</script>

<!-- ══ HERO = BANNER SLIDER ══ -->
<?php
$banners = [];
try {
    $today = date('Y-m-d');
    $bStmt = $db->prepare("
        SELECT * FROM banner_iklan
        WHERE status_aktif = 1
          AND posisi = 'top'
          AND (tanggal_mulai IS NULL OR tanggal_mulai <= ?)
          AND (tanggal_selesai IS NULL OR tanggal_selesai >= ?)
        ORDER BY urutan ASC LIMIT 5
    ");
    $bStmt->execute([$today, $today]);
    $banners = $bStmt->fetchAll();
} catch (Exception $e) { $banners = []; }

// Fallback: tampilkan hero statis jika tidak ada banner
$hasBanner = !empty($banners);
?>

<div class="hero">
  <?php if ($hasBanner): ?>
  <div class="hero-track-wrap">
    <div class="hero-track" id="heroTrack">
      <?php foreach ($banners as $b): ?>
      <div class="hero-slide">
        <a href="<?= htmlspecialchars($b['url_tujuan']) ?>" target="_blank" style="display:block;height:100%;">
          <img src="<?= htmlspecialchars($b['url_gambar']) ?>"
               alt="<?= htmlspecialchars($b['judul']) ?>"
               onerror="this.src='https://images.unsplash.com/photo-1555854877-bab0e564b8d5?w=1200&q=80'">
        </a>
        <div class="hero-slide-overlay"></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (count($banners) > 1): ?>
    <button class="hero-arrow prev" id="heroPrev">&#8249;</button>
    <button class="hero-arrow next" id="heroNext">&#8250;</button>
    <div class="hero-dots">
      <?php foreach ($banners as $i => $b): ?>
        <button class="hero-dot <?= $i===0?'active':'' ?>" data-idx="<?= $i ?>"></button>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <script>
  (function(){
    const track = document.getElementById('heroTrack');
    const dots  = document.querySelectorAll('.hero-dot');
    const total = <?= count($banners) ?>;
    let cur = 0, timer;
    function goTo(idx){
      cur = (idx + total) % total;
      track.style.transform = 'translateX(-'+(cur*100)+'%)';
      dots.forEach((d,i) => d.classList.toggle('active', i===cur));
    }
    function startAuto(){ clearInterval(timer); timer = setInterval(()=>goTo(cur+1), 4500); }
    document.getElementById('heroNext')?.addEventListener('click',()=>{goTo(cur+1);startAuto();});
    document.getElementById('heroPrev')?.addEventListener('click',()=>{goTo(cur-1);startAuto();});
    dots.forEach(d=>d.addEventListener('click',()=>{goTo(+d.dataset.idx);startAuto();}));
    if(total>1) startAuto();
  })();
  </script>
  <?php else: ?>
  <!-- Hero statis jika banner kosong -->
  <div style="background:linear-gradient(135deg,#085AA1 0%,#0a7bc4 50%,#0CC4F2 100%);padding:52px 48px 56px;position:relative;overflow:hidden;">
    <div style="position:absolute;inset:0;background:url('data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E');"></div>
    <div style="position:relative;max-width:640px;">
      <h1 style="font-family:Montserrat,sans-serif;font-weight:900;font-size:38px;color:white;line-height:1.15;margin-bottom:12px;">
        Temukan Kost <span style="color:#F2E231;">Impianmu</span><br>di Malang 🏠
      </h1>
      <p style="color:rgba(255,255,255,0.82);font-size:15px;line-height:1.65;">
        Ribuan pilihan kost putra, putri, dan campur di seluruh Malang.<br>
        Dekat kampus, harga terjangkau, fasilitas lengkap.
      </p>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- ══ FILTER BAR ══ -->
<div class="filter-bar">
  <span class="filter-label">JENIS</span>
  <?php
    $jenisOpts = ['semua'=>'Semua','putra'=>'🧑 Putra','putri'=>'👩 Putri','campur'=>'👥 Campur'];
    foreach ($jenisOpts as $val => $label):
      $active = $filter_jenis === $val ? 'act' : '';
      $url = http_build_query(['jenis'=>$val,'harga'=>$filter_harga,'kampus'=>$filter_kampus,'q'=>$keyword]);
  ?>
    <a href="?<?= $url ?>" class="chip <?= $active ?>"><?= $label ?></a>
  <?php endforeach; ?>

  <div class="fsep"></div>
  <span class="filter-label">HARGA</span>
  <?php
    $hargaOpts = ['semua'=>'Semua','murah'=>'< 500rb','sedang'=>'500rb–1jt','mahal'=>'> 1jt'];
    $hargaClass = ['murah'=>'act-green','sedang'=>'act-orange','mahal'=>'act-red'];
    foreach ($hargaOpts as $val => $label):
      $active = $filter_harga === $val ? ($hargaClass[$val] ?? 'act') : '';
      $url = http_build_query(['jenis'=>$filter_jenis,'harga'=>$val,'kampus'=>$filter_kampus,'q'=>$keyword]);
  ?>
    <a href="?<?= $url ?>" class="chip <?= $active ?>"><?= $label ?></a>
  <?php endforeach; ?>

</div>

<!-- ══ MAIN CONTENT ══ -->
<div class="main-wrap">
  <div class="results-header">
    <div>
      <div class="results-title">
        <?php if($keyword): ?>Hasil pencarian "<?= htmlspecialchars($keyword) ?>"
        <?php elseif($filter_jenis!=='semua'): ?>Kost <?= ucfirst($filter_jenis) ?>
        <?php else: ?>Semua Kost di Malang
        <?php endif; ?>
      </div>
      <div class="results-count"><?= $totalKost ?> kost tersedia</div>
    </div>
  </div>

  <div class="kost-grid">
    <?php if (empty($kosts)): ?>
      <div class="empty">
        <span class="empty-icon">🔍</span>
        <h3>Kost tidak ditemukan</h3>
        <p>Coba ubah filter atau kata kunci pencarianmu</p>
      </div>
    <?php else: ?>
      <?php foreach ($kosts as $k):
        $foto    = $k['foto_cover'] ?: 'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?w=600&q=80';
        $harga   = formatHarga((int)$k['harga_min']);
        $fasilitas = getFasilitasKost((int)$k['id_kost'], 4);
        $unitLabel = $k['unit_tersedia'] > 0 ? $k['unit_tersedia'].' Unit' : 'Penuh';
        $unitClass = $k['unit_tersedia'] > 0 ? '' : 'penuh';
        $badgeClass= 'badge-'.$k['jenis_kost'];
        $jenisLabel = ['putra'=>'Putra','putri'=>'Putri','campur'=>'Campur'][$k['jenis_kost']] ?? '';
        $alamat  = $k['jalan'] ? $k['jalan'].', '.$k['kecamatan'] : $k['kecamatan'];
      ?>
      <a class="kcard" href="detail.php?id=<?= $k['id_kost'] ?>" target="_blank">
        <div class="kcard-img">
          <img src="<?= htmlspecialchars($foto) ?>"
               alt="<?= htmlspecialchars($k['nama_kost']) ?>"
               loading="lazy">
          <span class="kcard-badge <?= $badgeClass ?>"><?= $jenisLabel ?></span>
          <span class="kcard-unit <?= $unitClass ?>"><?= $unitLabel ?></span>
        </div>
        <div class="kcard-body">
          <div class="kcard-name"><?= htmlspecialchars($k['nama_kost']) ?></div>
          <div class="kcard-loc"><?= htmlspecialchars($alamat) ?></div>
          <?php if ($k['nama_kampus']): ?>
          <div class="kcard-kampus">
            Dekat <?= htmlspecialchars($k['nama_kampus']) ?>
            <?php if ($k['jarak_kampus_terdekat']): ?>
              · <?= $k['jarak_kampus_terdekat'] ?> km
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <div class="kcard-fas">
            <?php foreach ($fasilitas as $f): ?>
              <span class="fas-tag"><?= $f['icon'] ?> <?= htmlspecialchars($f['nama_fasilitas']) ?></span>
            <?php endforeach; ?>
          </div>
          <div class="kcard-footer">
            <div class="kcard-price">
              <?= $harga ?> <small>/ bulan</small>
            </div>
            <button class="btn-detail" onclick="return false;">Lihat Detail →</button>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<footer>
  &copy; 2025 <b>Arekost</b> — Platform Pencari Kost di Malang
</footer>

</body>
</html>
