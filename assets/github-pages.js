(function () {
  const rupiah = (value) =>
    new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0,
    }).format(value);

  const menu = [
    { label: "Beranda", icon: "▦", section: "Utama" },
    { label: "RKAS / Kertas Kerja", icon: "▦", section: "Perencanaan" },
    { label: "Perubahan Anggaran", icon: "▧", section: "Perencanaan" },
    { label: "BKU", icon: "▥", section: "Penatausahaan" },
    { label: "Pembantu Bank", icon: "▤", section: "Penatausahaan" },
    { label: "Kas Tunai", icon: "₹", section: "Penatausahaan" },
    { label: "Pembantu Pajak", icon: "▣", section: "Penatausahaan" },
    { label: "Bukti Transaksi", icon: "▤", section: "Penatausahaan" },
    { label: "Realisasi Anggaran", icon: "▥", section: "Pelaporan" },
    { label: "Laporan Dana", icon: "▧", section: "Pelaporan" },
    { label: "Rekap Pajak", icon: "▣", section: "Pelaporan" },
    { label: "Surat Pesanan", icon: "□", section: "Dokumen" },
    { label: "Invoice", icon: "□", section: "Dokumen" },
    { label: "Proforma Invoice", icon: "□", section: "Dokumen" },
    { label: "Kwitansi", icon: "□", section: "Dokumen" },
    { label: "SPT", icon: "□", section: "Dokumen" },
    { label: "SPPD", icon: "□", section: "Dokumen" },
    { label: "Tanda Terima", icon: "□", section: "Dokumen" },
    { label: "SPK", icon: "□", section: "Dokumen" },
    { label: "Surat Keterangan Pegawai", icon: "□", section: "Dokumen" },
    { label: "Data Pegawai", icon: "♙", section: "Pengaturan" },
    { label: "Profil & Kop Sekolah", icon: "⚙", section: "Pengaturan" },
    { label: "Backup Database", icon: "⇩", section: "Pengaturan" },
    { label: "Foto Arsip", icon: "▧", section: "Arsip" },
    { label: "File Arsip", icon: "□", section: "Arsip" },
    { label: "Logout", icon: "↪", section: "Lainnya" },
  ];

  let active = "Beranda";

  function navItem(item) {
    return `<button class="nav-item ${active === item.label ? "active" : ""}" data-page="${item.label}">
      <span class="nav-icon">${item.icon}</span><span>${item.label}</span>
    </button>`;
  }

  function renderNav() {
    let lastSection = "";
    return menu.map((item) => {
      const section = item.section !== lastSection
        ? `<div class="nav-section">${item.section}</div>`
        : "";
      lastSection = item.section;
      return section + navItem(item);
    }).join("");
  }

  function dashboard() {
    const stats = [
      ["Rp 0", "Total Pagu Anggaran"],
      ["Rp 0", "Total Realisasi"],
      ["Rp 0", "Pengeluaran Kas"],
      ["Array", "Dokumen Tersimpan"],
    ];

    return `
      <div class="page-head">
        <div>
          <div class="crumb">Beranda / Dashboard</div>
          <h1>Dashboard</h1>
          <p>Ringkasan pengelolaan anggaran, transaksi dan dokumen sekolah tahun 2026.</p>
        </div>
        <button class="btn" data-open="Dokumen">＋ Buat Dokumen</button>
      </div>
      <div class="cards">
        ${stats.map(([value, label], index) => `
          <div class="card stat">
            <div class="stat-top"><span class="stat-icon">${["◫","▧","₹","□"][index]}</span></div>
            <div class="stat-value">${value}</div>
            <div class="stat-label">${label}</div>
          </div>`).join("")}
      </div>
      <div class="grid2">
        <div class="card section">
          <div class="section-head">Akses Cepat</div>
          <div class="quick-grid">
            ${[
              ["◫", "RKAS", "Kertas kerja dan anggaran", "Perencanaan"],
              ["⌘", "Kode Belanja", "Master kode kegiatan & rekening", "Kode Belanja"],
              ["▥", "BKU", "Buku Kas Umum", "BKU"],
              ["▣", "Pajak", "Pembantu pajak", "Pajak"],
            ].map(([icon, title, subtitle, page]) => `
              <button class="quick" data-open="${page}">
                <span class="quick-icon">${icon}</span>
                <span><b>${title}</b><small>${subtitle}</small></span>
              </button>`).join("")}
          </div>
        </div>
        <div class="card section">
          <div class="section-head">Dokumen Administrasi</div>
          <p style="color:var(--muted);line-height:1.6;margin:0">
            Semua surat, invoice, kwitansi, SPPD, SPK dan tanda terima memakai satu basis data.
          </p>
          <div class="doc-actions">
            ${["Surat Pesanan","Invoice","Kwitansi","Faktur"].map((label) =>
              `<button class="btn secondary" data-open="Dokumen">${label}</button>`).join("")}
          </div>
        </div>
      </div>
      <div class="card table-card">
        <div class="section-head">Transaksi Terbaru</div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Uraian</th><th>No. Bukti</th><th>Penerimaan</th><th>Pengeluaran</th></tr></thead>
            <tbody><tr><td colspan="6" class="empty">Belum ada transaksi.</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="footer">LPJ BOS • Antarmuka terinspirasi pola navigasi aplikasi ARKAS.<br>© YANTO SYAHPUTRA</div>`;
  }

  function simplePage(page) {
    const descriptions = {
      Perencanaan: "Kelola RKAS dan perubahan anggaran.",
      "Kode Belanja": "Kelola kode kegiatan dan rekening belanja.",
      Penatausahaan: "Kelola transaksi dan pembukuan sekolah.",
      BKU: "Catatan buku kas umum.",
      "Kas Tunai": "Pembantu kas tunai.",
      Pajak: "Pembantu pajak dan rekap transaksi pajak.",
      Pelaporan: "Ringkasan realisasi anggaran.",
      "Rekap PTJ": "Rekap pertanggungjawaban belanja.",
      Dokumen: "Buat dan kelola dokumen administrasi sekolah.",
      Arsip: "Unggah dan kelola berkas arsip.",
      Pengaturan: "Data sekolah, pegawai, profil, dan cadangan.",
    };

    return `
      <div class="page-head">
        <div>
          <div class="crumb">${active} / ${page}</div>
          <h1>${page}</h1>
          <p>${descriptions[page] || "Kelola data " + page.toLowerCase() + "."}</p>
        </div>
        <button class="btn">＋ Tambah Data</button>
      </div>
      <div class="card table-card" style="margin-top:0">
        <div class="section-head">${page}</div>
        <div class="empty">Belum ada data ${page.toLowerCase()}.</div>
      </div>`;
  }

  function render() {
    document.querySelector(".topbar-title span").textContent = "LPJ BOS | ADMINISTRASI SEKOLAH";
    document.querySelector(".content").innerHTML =
      active === "Beranda" ? dashboard() : simplePage(active);
  }

  document.getElementById("app").innerHTML = `
    <div class="shell">
      <aside class="sidebar" id="sidebar">
        <div class="brand">
          <div class="brand-mark">A</div>
          <div><strong>LPJ BOS</strong><small>Administrasi Sekolah</small></div>
        </div>
        <nav class="nav">${renderNav()}</nav>
      </aside>
      <div class="mobile-overlay" id="overlay"></div>
      <main class="main">
        <header class="topbar">
          <div class="topbar-title">
            <button class="menu-toggle" id="menuToggle" aria-label="Buka menu">☰</button>
            <span>LPJ BOS | ADMINISTRASI SEKOLAH</span>
          </div>
          <div class="userbox">
            <div><strong>Administrator</strong><small>Admin Sekolah</small></div>
            <div class="avatar">A</div>
          </div>
        </header>
        <section class="content"></section>
      </main>
    </div>`;

  const sidebar = document.getElementById("sidebar");
  const overlay = document.getElementById("overlay");
  function closeMobile() {
    sidebar.classList.remove("open");
    overlay.classList.remove("open");
  }
  document.getElementById("menuToggle").addEventListener("click", () => {
    sidebar.classList.add("open");
    overlay.classList.add("open");
  });
  overlay.addEventListener("click", closeMobile);

  document.getElementById("app").addEventListener("click", (event) => {
    const pageButton = event.target.closest("[data-page]");
    const openButton = event.target.closest("[data-open]");
    if (pageButton) {
      active = pageButton.dataset.page;
      document.querySelectorAll(".nav-item").forEach((item) => item.classList.remove("active"));
      pageButton.classList.add("active");
      closeMobile();
      render();
    } else if (openButton) {
      active = openButton.dataset.open;
      document.querySelectorAll(".nav-item").forEach((item) =>
        item.classList.toggle("active", item.dataset.page === active));
      render();
    }
  });

  render();
})();
