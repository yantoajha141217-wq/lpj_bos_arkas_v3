(function () {
  const rupiah = (value) =>
    new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
      maximumFractionDigits: 0,
    }).format(value);

  const menu = [
    { label: "Beranda", icon: "▦", section: "Utama" },
    { label: "Perencanaan", icon: "◫", section: "Perencanaan" },
    { label: "Kode Belanja", icon: "⌘", section: "Perencanaan" },
    { label: "Penatausahaan", icon: "▤", section: "Penatausahaan" },
    { label: "BKU", icon: "▥", section: "Penatausahaan" },
    { label: "Kas Tunai", icon: "₹", section: "Penatausahaan" },
    { label: "Pajak", icon: "▣", section: "Penatausahaan" },
    { label: "Pelaporan", icon: "▥", section: "Pelaporan" },
    { label: "Rekap PTJ", icon: "▧", section: "Pelaporan" },
    { label: "Dokumen", icon: "□", section: "Dokumen" },
    { label: "Arsip", icon: "▱", section: "Dokumen" },
    { label: "Pengaturan", icon: "⚙", section: "Pengaturan" },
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
      ["Rp 1.250.000.000", "Total Pagu Anggaran"],
      ["Rp 875.420.000", "Total Realisasi"],
      ["Rp 320.000.000", "Pengeluaran Kas"],
      ["12", "Dokumen Tersimpan"],
    ];

    return `
      <div class="page-head">
        <div>
          <div class="crumb">Beranda / Dashboard</div>
          <h1>Dashboard</h1>
          <p>Ringkasan pengelolaan anggaran, transaksi dan dokumen sekolah.</p>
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
            Kelola surat, invoice, kwitansi, SPPD, SPK, dan tanda terima dalam satu tempat.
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
            <tbody>
              <tr><td>26 Des 2026</td><td><span class="pill">Umum</span></td><td>Pembelian ATK dan bahan administrasi</td><td>BK-001</td><td>-</td><td>Rp 4.250.000</td></tr>
              <tr><td>24 Des 2026</td><td><span class="pill">Transfer</span></td><td>Penerimaan dana BOS</td><td>BM-002</td><td>Rp 125.000.000</td><td>-</td></tr>
              <tr><td>20 Des 2026</td><td><span class="pill">Umum</span></td><td>Pembayaran jasa pemeliharaan</td><td>BK-003</td><td>-</td><td>Rp 8.500.000</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="footer">LPJ BOS • Sistem Penatausahaan &amp; Dokumen Sekolah<br>© YANTO SYAHPUTRA</div>`;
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
    document.querySelector(".topbar-title span").textContent = active;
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
            <span>Beranda</span>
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
