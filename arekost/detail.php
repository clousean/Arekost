<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Kost — Arekost</title>
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
:root{--blue:#085AA1;--cyan:#0CC4F2;--yellow:#F2E231;--bg:#f0f4fa;}
body{font-family:'Inter',sans-serif;background:var(--bg);color:#1a1a2e;}

/* ===== NAVBAR ===== */
nav{background:var(--blue);height:60px;display:flex;align-items:center;
    padding:0 24px;gap:14px;box-shadow:0 2px 12px rgba(8,90,161,0.3);
    position:sticky;top:0;z-index:100;}
.nav-logo{font-family:Montserrat,sans-serif;font-weight:900;font-size:20px;
          color:white;text-decoration:none;}
.nav-logo span{color:var(--yellow);}
.nav-back{margin-left:auto;color:rgba(255,255,255,0.75);font-size:13px;font-weight:600;
          text-decoration:none;border:1px solid rgba(255,255,255,0.3);
          padding:6px 14px;border-radius:6px;transition:all 0.2s;}
.nav-back:hover{background:rgba(255,255,255,0.1);}

/* ===== LOADING / ERROR ===== */
.center-state{display:flex;flex-direction:column;align-items:center;
              justify-content:center;min-height:60vh;gap:16px;color:#aaa;}
.spinner{width:44px;height:44px;border:3px solid #e0eaf5;border-top-color:var(--blue);
         border-radius:50%;animation:spin 0.8s linear infinite;}
@keyframes spin{to{transform:rotate(360deg)}}

/* ===== LAYOUT ===== */
.container{max-width:1000px;margin:0 auto;padding:28px 20px 60px;}

/* ===== FOTO GALLERY ===== */
.gallery{display:grid;grid-template-columns:2fr 1fr;gap:10px;border-radius:16px;
         overflow:hidden;height:360px;margin-bottom:28px;background:#e2eaf5;}
.gallery-main{height:100%;overflow:hidden;position:relative;}
.gallery-main img{width:100%;height:100%;object-fit:cover;}
.gallery-side{display:grid;grid-template-rows:1fr 1fr;gap:10px;}
.gallery-side img{width:100%;height:100%;object-fit:cover;cursor:pointer;transition:opacity 0.2s;}
.gallery-side img:hover{opacity:0.85;}
.gallery-more{position:relative;}
.gallery-more::after{content:attr(data-more);position:absolute;inset:0;
                     background:rgba(8,90,161,0.65);color:white;
                     font-family:Montserrat,sans-serif;font-weight:800;font-size:18px;
                     display:flex;align-items:center;justify-content:center;cursor:pointer;}

/* ===== CONTENT GRID ===== */
.content-grid{display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;}

/* ===== LEFT COLUMN ===== */
.card{background:white;border-radius:16px;padding:24px;
      box-shadow:0 2px 12px rgba(8,90,161,0.07);margin-bottom:20px;}
.kost-header{display:flex;justify-content:space-between;align-items:flex-start;
             margin-bottom:12px;flex-wrap:wrap;gap:12px;}
.kost-name{font-family:Montserrat,sans-serif;font-weight:900;font-size:26px;color:var(--blue);}
.badge-jenis{font-family:Montserrat,sans-serif;font-weight:700;font-size:11px;
             padding:5px 14px;border-radius:20px;flex-shrink:0;}
.badge-putra{background:#085AA1;color:white;}
.badge-putri{background:#c2185b;color:white;}
.badge-campur{background:#0090b5;color:white;}
.kost-loc{display:flex;align-items:center;gap:8px;color:#777;font-size:14px;margin-bottom:6px;}
.kost-kampus{display:inline-flex;align-items:center;gap:6px;font-size:13px;
             color:var(--blue);background:#f0f6ff;padding:5px 12px;border-radius:20px;
             font-weight:600;margin-bottom:16px;}
.kost-desc{color:#555;font-size:14px;line-height:1.8;}

/* Seksi dalam card */
.sec-title{font-family:Montserrat,sans-serif;font-weight:800;font-size:15px;
           color:var(--blue);margin-bottom:16px;padding-bottom:8px;
           border-bottom:2px solid #f0f4f8;}

/* ===== FASILITAS ===== */
.fas-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px;}
.fas-item{display:flex;align-items:center;gap:8px;background:#f5f9ff;
          border-radius:8px;padding:9px 12px;font-size:13px;font-weight:500;color:#333;}
.fas-icon{font-size:18px;flex-shrink:0;}

/* ===== KAMAR ===== */
.kamar-list{display:flex;flex-direction:column;gap:14px;}
.kamar-card{border:1.5px solid #e0eaf5;border-radius:12px;padding:16px 18px;}
.kamar-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;}
.kamar-tipe{font-family:Montserrat,sans-serif;font-weight:700;font-size:14px;color:var(--blue);}
.kamar-status{font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;}
.status-tersedia{background:#e8f8ef;color:#22a55a;}
.status-penuh{background:#fde8e8;color:#e53e3e;}
.kamar-info{display:flex;gap:16px;font-size:12px;color:#888;margin-bottom:10px;}
.kamar-harga{font-family:Montserrat,sans-serif;font-weight:900;font-size:18px;color:var(--blue);}
.kamar-harga small{font-size:12px;font-weight:400;color:#aaa;}
.kamar-fas{display:flex;flex-wrap:wrap;gap:5px;margin-top:10px;}
.kamar-fas span{background:#f0f6ff;color:var(--blue);font-size:10px;
                font-weight:600;padding:3px 8px;border-radius:6px;}

/* ===== PERATURAN ===== */
.peraturan-list{display:flex;flex-direction:column;gap:8px;}
.peraturan-item{display:flex;align-items:flex-start;gap:10px;font-size:13px;
                color:#555;padding:8px 12px;background:#fff8f0;border-radius:8px;}
.peraturan-item::before{content:'⚠️';flex-shrink:0;font-size:14px;}

/* ===== RIGHT COLUMN (CTA) ===== */
.cta-card{background:white;border-radius:16px;padding:24px;
          box-shadow:0 2px 12px rgba(8,90,161,0.07);position:sticky;top:80px;}
.cta-price{font-family:Montserrat,sans-serif;font-weight:900;font-size:30px;
           color:var(--blue);margin-bottom:4px;}
.cta-price small{font-size:14px;font-weight:400;color:#aaa;}
.cta-from{font-size:12px;color:#aaa;margin-bottom:20px;}
.btn-wa{display:flex;align-items:center;justify-content:center;gap:10px;
        width:100%;padding:14px;border-radius:10px;background:#25d366;color:white;
        font-family:Montserrat,sans-serif;font-weight:800;font-size:14px;
        border:none;cursor:pointer;text-decoration:none;transition:all 0.2s;margin-bottom:10px;}
.btn-wa:hover{background:#1db954;transform:translateY(-1px);}
.btn-wa svg{width:20px;height:20px;fill:white;}
.btn-back{display:flex;align-items:center;justify-content:center;gap:8px;
          width:100%;padding:12px;border-radius:10px;background:var(--bg);color:var(--blue);
          font-family:Montserrat,sans-serif;font-weight:700;font-size:13px;
          border:1.5px solid #cdd9ea;cursor:pointer;text-decoration:none;transition:all 0.2s;}
.btn-back:hover{background:#e4eef8;}
.cta-divider{height:1px;background:#f0f4f8;margin:16px 0;}
.cta-info{display:flex;flex-direction:column;gap:10px;}
.cta-info-item{display:flex;align-items:center;gap:10px;font-size:13px;color:#555;}
.cta-info-item span:first-child{font-size:18px;width:24px;text-align:center;flex-shrink:0;}

/* ===== MAP PLACEHOLDER ===== */
.map-wrap{height:200px;background:linear-gradient(135deg,#e8f0fe,#d0e4f8);
          border-radius:10px;display:flex;align-items:center;justify-content:center;
          flex-direction:column;gap:8px;color:var(--blue);font-size:13px;
          font-weight:600;margin-top:16px;cursor:pointer;transition:opacity 0.2s;}
.map-wrap:hover{opacity:0.85;}
.map-wrap span:first-child{font-size:32px;}

/* ===== LIGHTBOX ===== */
#lightbox{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.9);z-index:9999;
          align-items:center;justify-content:center;}
#lightbox.open{display:flex;}
#lightbox img{max-width:90vw;max-height:85vh;border-radius:8px;object-fit:contain;}
#lightbox-close{position:absolute;top:20px;right:24px;color:white;font-size:32px;
                cursor:pointer;background:none;border:none;line-height:1;}

@media(max-width:768px){
  .content-grid{grid-template-columns:1fr;}
  .cta-card{position:static;}
  .gallery{grid-template-columns:1fr;height:220px;}
  .gallery-side{display:none;}
}
</style>
</head>
<body>

<!-- NAVBAR -->
<nav>
  <a class="nav-logo" href="index.php">Arek<span>ost</span></a>
  <a class="nav-back" href="javascript:window.close()" onclick="window.close();window.history.back();">← Kembali</a>
</nav>

<!-- LIGHTBOX -->
<div id="lightbox" onclick="closeLightbox()">
  <button id="lightbox-close" onclick="closeLightbox()">✕</button>
  <img id="lightbox-img" src="" alt="">
</div>

<!-- KONTEN UTAMA -->
<div class="container" id="app">
  <div class="center-state"><div class="spinner"></div><p>Memuat detail kost...</p></div>
</div>

<script>
// ============================================================
//  Ambil ID dari URL
// ============================================================
const urlParams = new URLSearchParams(window.location.search);
const kostId    = urlParams.get('id');

if (!kostId) {
  document.getElementById('app').innerHTML = `
    <div class="center-state">
      <span style="font-size:48px">❌</span>
      <h3 style="color:var(--blue);font-family:Montserrat,sans-serif">ID Kost Tidak Valid</h3>
      <a href="index.php" style="color:var(--blue);font-weight:600;">← Kembali ke daftar kost</a>
    </div>`;
} else {
  loadDetail(kostId);
}

// ============================================================
//  Load detail dari API
// ============================================================
async function loadDetail(id) {
  try {
    const res  = await fetch(`api/kost_detail.php?id=${id}`);
    const json = await res.json();
    if (json.error) throw new Error(json.error);
    render(json.data);
  } catch(e) {
    document.getElementById('app').innerHTML = `
      <div class="center-state">
        <span style="font-size:48px">⚠️</span>
        <h3 style="color:var(--blue);font-family:Montserrat,sans-serif">Kost Tidak Ditemukan</h3>
        <p style="color:#aaa">${e.message}</p>
        <a href="index.php" style="color:var(--blue);font-weight:600;">← Kembali ke daftar kost</a>
      </div>`;
  }
}

// ============================================================
//  Render halaman detail
// ============================================================
function render(k) {
  document.title = `${k.nama_kost} — Arekost`;

  const badgeClass = k.jenis_kost==='putra' ? 'badge-putra' :
                     k.jenis_kost==='putri' ? 'badge-putri' : 'badge-campur';
  const badgeLabel = k.jenis_kost==='putra' ? '🧑 Kost Putra' :
                     k.jenis_kost==='putri' ? '👩 Kost Putri' : '👥 Kost Campur';

  // Harga minimum dari kamar
  const hargaMin = k.kamar.length
    ? Math.min(...k.kamar.map(km => km.harga_kamar))
    : null;
  const hargaFmt = hargaMin
    ? 'Rp ' + hargaMin.toLocaleString('id-ID')
    : 'Hubungi Kami';

  // Foto
  const fotos = k.foto.length ? k.foto : [
    {url_foto:'https://images.unsplash.com/photo-1555854877-bab0e564b8d5?w=800&q=80'},
    {url_foto:'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=400&q=80'},
    {url_foto:'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?w=400&q=80'},
  ];
  const fotoCover = fotos[0].url_foto;
  const foto1     = fotos[1]?.url_foto || fotoCover;
  const foto2     = fotos[2]?.url_foto || fotoCover;
  const extraMore = fotos.length > 3 ? fotos.length - 3 : 0;

  document.getElementById('app').innerHTML = `
    <!-- FOTO GALLERY -->
    <div class="gallery">
      <div class="gallery-main">
        <img src="${fotoCover}" alt="${k.nama_kost}" onclick="openLightbox('${fotoCover}')">
      </div>
      <div class="gallery-side">
        <img src="${foto1}" onclick="openLightbox('${foto1}')">
        <div class="${extraMore ? 'gallery-more' : ''}" ${extraMore ? `data-more="+${extraMore} foto"` : ''}>
          <img src="${foto2}" onclick="openLightbox('${foto2}')">
        </div>
      </div>
    </div>

    <!-- GRID KONTEN -->
    <div class="content-grid">

      <!-- KOLOM KIRI -->
      <div>

        <!-- Info utama -->
        <div class="card">
          <div class="kost-header">
            <h1 class="kost-name">${k.nama_kost}</h1>
            <span class="badge-jenis ${badgeClass}">${badgeLabel}</span>
          </div>
          <div class="kost-loc">📍 ${k.alamat_lengkap}</div>
          ${k.kampus_terdekat ? `
            <div class="kost-kampus">
              🎓 ${k.kampus_terdekat}
              ${k.jarak_kampus_terdekat ? `· ${k.jarak_kampus_terdekat} km` : ''}
            </div>` : ''}
          ${k.deskripsi ? `<p class="kost-desc">${k.deskripsi}</p>` : ''}
        </div>

        <!-- Fasilitas umum -->
        ${k.fasilitas_umum.length ? `
        <div class="card">
          <h2 class="sec-title">🏠 Fasilitas Umum</h2>
          <div class="fas-grid">
            ${k.fasilitas_umum.map(f => `
              <div class="fas-item">
                <span class="fas-icon">${f.icon || '✅'}</span>
                ${f.nama_fasilitas}
              </div>`).join('')}
          </div>
        </div>` : ''}

        <!-- Kamar -->
        <div class="card">
          <h2 class="sec-title">🛏️ Tipe Kamar & Harga</h2>
          ${k.kamar.length ? `
          <div class="kamar-list">
            ${k.kamar.map(km => `
              <div class="kamar-card">
                <div class="kamar-header">
                  <span class="kamar-tipe">${km.tipe_kamar || 'Kamar Standar'}</span>
                  <span class="kamar-status ${km.status_kamar==='tersedia' ? 'status-tersedia' : 'status-penuh'}">
                    ${km.status_kamar==='tersedia' ? `🟢 ${km.jumlah_unit} Unit` : '🔴 Penuh'}
                  </span>
                </div>
                <div class="kamar-info">
                  ${km.ukuran_kamar ? `<span>📐 ${km.ukuran_kamar}</span>` : ''}
                </div>
                <div class="kamar-harga">${km.harga_fmt} <small>/ bulan</small></div>
                ${km.fasilitas.length ? `
                <div class="kamar-fas">
                  ${km.fasilitas.map(f => `<span>${f.icon||''} ${f.nama_fasilitas}</span>`).join('')}
                </div>` : ''}
              </div>`).join('')}
          </div>` : '<p style="color:#aaa;font-size:14px;">Informasi kamar belum tersedia</p>'}
        </div>

        <!-- Peraturan -->
        ${k.peraturan.length ? `
        <div class="card">
          <h2 class="sec-title">📋 Peraturan Kost</h2>
          <div class="peraturan-list">
            ${k.peraturan.map(p => `<div class="peraturan-item">${p}</div>`).join('')}
          </div>
        </div>` : ''}

      </div>

      <!-- KOLOM KANAN (CTA) -->
      <div>
        <div class="cta-card">
          <div style="font-size:12px;color:#aaa;margin-bottom:4px;">Mulai dari</div>
          <div class="cta-price">${hargaFmt} <small>/ bulan</small></div>

          <div class="cta-divider"></div>

          ${k.kontak_wa ? `
          <a class="btn-wa"
             href="https://wa.me/${k.kontak_wa}?text=Halo, saya tertarik dengan ${encodeURIComponent(k.nama_kost)}"
             target="_blank">
            <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/><path d="M11.986 0C5.373 0 0 5.373 0 11.986c0 2.096.546 4.136 1.587 5.93L0 24l6.236-1.633C7.977 23.444 9.964 24 11.986 24 18.6 24 24 18.628 24 12.014 24 5.373 18.6 0 11.986 0zm0 21.956c-1.86 0-3.688-.497-5.28-1.437l-.38-.225-3.7.97.988-3.609-.248-.372C2.145 15.66 1.61 13.853 1.61 12c0-5.72 4.657-10.376 10.376-10.376 5.72 0 10.376 4.657 10.376 10.376 0 5.719-4.656 10.332-10.376 10.332v-.376z"/></svg>
            Hubungi via WhatsApp
          </a>` : `
          <div style="text-align:center;color:#aaa;font-size:13px;padding:12px 0;">
            📵 Kontak belum tersedia
          </div>`}

          <a class="btn-back" href="index.php">
            ← Lihat Kost Lainnya
          </a>

          <div class="cta-divider"></div>

          <div class="cta-info">
            <div class="cta-info-item">
              <span>📍</span>
              <span>${k.alamat_lengkap}</span>
            </div>
            ${k.kampus_terdekat ? `
            <div class="cta-info-item">
              <span>🎓</span>
              <span>Dekat ${k.kampus_terdekat}
                ${k.jarak_kampus_terdekat ? `(${k.jarak_kampus_terdekat} km)` : ''}</span>
            </div>` : ''}
          </div>

          ${k.latitude && k.longitude ? `
          <div class="map-wrap" onclick="openMaps(${k.latitude},${k.longitude})">
            <span>🗺️</span>
            <span>Lihat di Google Maps</span>
          </div>` : ''}
        </div>
      </div>

    </div>`;
}

// ============================================================
//  Lightbox foto
// ============================================================
function openLightbox(src) {
  document.getElementById('lightbox-img').src = src;
  document.getElementById('lightbox').classList.add('open');
}
function closeLightbox() {
  document.getElementById('lightbox').classList.remove('open');
}
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') closeLightbox();
});

// ============================================================
//  Buka Google Maps
// ============================================================
function openMaps(lat, lng) {
  window.open(`https://www.google.com/maps?q=${lat},${lng}`, '_blank');
}
</script>
</body>
</html>
