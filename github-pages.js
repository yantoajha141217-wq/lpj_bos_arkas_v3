(() => {
  "use strict";

  const app = document.getElementById("app");
  const LOCAL_STATE_KEY = "lpj-bos-static-v1";
  const TYPES = ["Surat Pesanan", "Berita Acara Serah Terima (BAST)", "Invoice", "Proforma Invoice", "Kwitansi", "Faktur", "SPT", "SPPD", "Tanda Terima", "SPK"];
  const blank = () => ({
    settings: { sekolah: "UPT SD NEGERI 11 PEKUBUAN DOLOK", admin: "Administrator", kepala: "RUMONDANG HOTMAIDA, S.Pd", alamat: "", npsn: "" },
    budgets: [], transactions: [], documents: []
  });
  let state = blank();
  let editing = null;
  let book = "bku";
  let docType = TYPES[0];
  let pendingDocPhotos = [];
  let authMode = "login";
  let authMessage = "";
  let cloudUser = null;
  let localMode = false;
  let serverUnavailable = false;
  let authBusy = true;
  let saveQueue = Promise.resolve();
  async function api(action, data = null) {
    const response = await fetch("api.php" + (data ? "" : "?action=" + encodeURIComponent(action)), {
      method: data ? "POST" : "GET",
      credentials: "same-origin",
      headers: data ? { "Content-Type": "application/json" } : {},
      body: data ? JSON.stringify({ action, ...data }) : undefined
    });
    const result = await response.json().catch(() => null);
    if (!response.ok) throw new Error(result?.error || "Server aplikasi tidak tersedia. Pastikan aplikasi dijalankan pada hosting PHP dan MySQL.");
    if (!result) throw new Error("Respons server tidak valid.");
    return result;
  }
  const save = (message = "Perubahan berhasil disimpan.") => {
    if (localMode) {
      try {
        localStorage.setItem(LOCAL_STATE_KEY, JSON.stringify(state));
        notice(message);
      } catch (_) {
        notice("Data gagal disimpan di browser. Periksa ruang penyimpanan dan unduh cadangan data.", "error");
      }
      return Promise.resolve();
    }
    if (cloudUser) {
      const snapshot = JSON.stringify(state);
      saveQueue = saveQueue.catch(() => {}).then(() => api("save", { state: JSON.parse(snapshot) }));
      saveQueue.then(() => notice(message), (error) => notice(error.message || "Data gagal disimpan ke server.", "error"));
      return saveQueue;
    }
    return Promise.resolve();
  };
  function hydrateState(raw) {
    if (!raw || typeof raw !== "object") return blank();
    return { ...blank(), ...raw, settings: { ...blank().settings, ...(raw.settings || {}) }, budgets: Array.isArray(raw.budgets) ? raw.budgets : [], transactions: Array.isArray(raw.transactions) ? raw.transactions : [], documents: Array.isArray(raw.documents) ? raw.documents : [] };
  }
  function loadLocalState() {
    const raw = localStorage.getItem(LOCAL_STATE_KEY);
    return raw ? hydrateState(JSON.parse(raw)) : blank();
  }
  const id = () => crypto.randomUUID ? crypto.randomUUID() : "x" + Date.now() + Math.random().toString(16).slice(2);
  const n = (v) => Number.parseFloat(v) || 0;
  const rupiah = (v) => new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(n(v));
  const now = () => new Date().toISOString().slice(0, 10);
  const dmy = (v) => v ? new Intl.DateTimeFormat("id-ID", { dateStyle: "medium" }).format(new Date(v + "T00:00:00")) : "-";
  const e = (v = "") => String(v).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;" }[c]));
  const sel = (a, b) => String(a) === String(b) ? "selected" : "";
  const page = () => {
    const name = location.hash.replace(/^#/, "");
    return ["dashboard", "budget", "cash", "docs", "reports", "settings"].includes(name) ? name : "dashboard";
  };
  const sortDate = (rows) => [...rows].sort((a, b) => String(b.date || "").localeCompare(String(a.date || "")));
  const actual = (budget) => state.transactions.filter((x) => x.code === budget.code).reduce((sum, x) => sum + n(x.out), 0);
  const blankTable = (col, text) => `<tr><td class="empty" colspan="${col}">${e(text)}</td></tr>`;
  async function photoDataUrl(file) {
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) throw new Error("Format foto harus JPG, PNG, atau WEBP.");
    if (file.size > 12 * 1024 * 1024) throw new Error("Ukuran foto maksimal 12 MB sebelum diproses.");
    const source = await new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = () => resolve(String(reader.result || ""));
      reader.onerror = () => reject(new Error("Foto gagal dibaca."));
      reader.readAsDataURL(file);
    });
    const image = await new Promise((resolve, reject) => {
      const item = new Image();
      item.onload = () => resolve(item);
      item.onerror = () => reject(new Error("Berkas tidak dapat dibaca sebagai gambar."));
      item.src = source;
    });
    const scale = Math.min(1, 1400 / Math.max(image.width, image.height));
    const canvas = document.createElement("canvas");
    canvas.width = Math.max(1, Math.round(image.width * scale));
    canvas.height = Math.max(1, Math.round(image.height * scale));
    const context = canvas.getContext("2d");
    if (!context) throw new Error("Foto tidak dapat diproses di browser ini.");
    context.fillStyle = "#fff";
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(image, 0, 0, canvas.width, canvas.height);
    return canvas.toDataURL("image/jpeg", 0.76);
  }
  function notice(text, tone = "success") {
    document.querySelector(".toast")?.remove();
    const node = document.createElement("div");
    node.className = "toast " + tone;
    node.textContent = text;
    document.body.append(node);
    setTimeout(() => node.remove(), 3000);
  }
  function download(name, content, type) {
    const url = URL.createObjectURL(new Blob([content], { type }));
    const a = document.createElement("a");
    a.href = url; a.download = name; a.click();
    setTimeout(() => URL.revokeObjectURL(url), 800);
  }
  function title(crumb, text, sub, control = "") {
    return `<div class="page-title"><div><div class="crumb">${e(crumb)}</div><h1>${e(text)}</h1><p>${e(sub)}</p></div>${control}</div>`;
  }
  function authView() {
    const localModeNotice = location.hostname.endsWith("github.io")
      ? "GitHub Pages tidak menjalankan PHP/MySQL."
      : "Server PHP/MySQL tidak tersedia.";
    const modes = {
      login: ["Masuk ke Aplikasi", "Masuk ke akun Anda untuk mengakses data yang tersimpan di server.", `<div class="field"><label>Username atau email</label><input name="identity" autocomplete="username" required></div><div class="field"><label>Password</label><input name="password" type="password" autocomplete="current-password" required></div>`, "Masuk"],
      register: ["Buat Akun", "Akun dan data Anda dapat digunakan dari perangkat mana pun.", `<div class="field"><label>Nama lengkap</label><input name="name" autocomplete="name" maxlength="100" required></div><div class="field"><label>Username</label><input name="username" autocomplete="username" minlength="3" maxlength="50" required></div><div class="field"><label>Email</label><input name="email" type="email" autocomplete="email" required></div><div class="field"><label>Password (8–72 byte)</label><input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div><div class="field"><label>Ulangi password</label><input name="confirm" type="password" autocomplete="new-password" minlength="8" maxlength="72" required></div>`, "Buat Akun"]
    };
    const [heading, subheading, fields, submit] = modes[authMode] || modes.login;
    return `<main class="auth-page"><section class="auth-card"><div class="brand-mark auth-mark">A</div><div class="auth-kicker">LPJ BOS • ADMINISTRASI SEKOLAH</div><h1>${heading}</h1><p>${subheading}</p>${authMessage ? `<div class="auth-message">${e(authMessage)}</div>` : ""}<form data-form="auth" data-auth-mode="${authMode}" class="auth-form">${fields}<button class="btn primary full" ${authBusy ? "disabled" : ""}>${authBusy ? "Memproses..." : submit}</button></form><div class="auth-links">${authMode === "login" ? `<button data-auth="register" ${authBusy ? "disabled" : ""}>Buat Akun</button>` : `<button data-auth="login" ${authBusy ? "disabled" : ""}>Kembali ke Login</button>${authMode !== "register" ? `<button data-auth="register" ${authBusy ? "disabled" : ""}>Buat Akun</button>` : ""}`}</div>${serverUnavailable ? `<div class="actions"><button class="btn secondary full" data-auth="local">Lanjutkan di Browser Ini</button></div><div class="auth-notice">${localModeNotice} Mode browser menyimpan data hanya di perangkat ini dan tidak menyediakan akun atau sinkronisasi.</div>` : `<div class="auth-notice">Akun tersimpan di server dan data setiap pengguna dipisahkan. Gunakan HTTPS untuk mengakses aplikasi dari jaringan publik.</div>`}</section></main>`;
  }
  function link(to, icon, text) {
    return `<button class="nav-link ${page() === to ? "active" : ""}" data-route="${to}"><span class="nav-icon">${icon}</span><span>${text}</span></button>`;
  }
  function nav() {
    const user = cloudUser;
    const username = localMode ? "Perangkat ini" : user?.username || state.settings.admin || "A";
    const displayName = localMode ? state.settings.admin || "Pengguna lokal" : user?.name || username;
    const first = displayName.charAt(0).toUpperCase();
    return `<div class="app"><aside class="sidebar"><div class="brand"><div class="brand-mark">A</div><div><strong>LPJ BOS</strong><small>ADMINISTRASI SEKOLAH</small></div></div><nav class="nav">
      ${link("dashboard", "⌂", "Beranda")}
      <div class="nav-group">PERENCANAAN</div>${link("budget", "▥", "RKAS / Kertas Kerja")}
      <div class="nav-group">PENATAUSAHAAN</div>${link("cash", "▤", "Buku Kas")}
      <div class="nav-group">PELAPORAN & DOKUMEN</div>${link("reports", "◫", "Realisasi Anggaran")}${link("docs", "▧", "Dokumen Administrasi")}
      <div class="nav-group">PENGATURAN</div>${link("settings", "⚙", "Profil & Cadangan")}
      <button class="nav-link" data-action="logout"><span class="nav-icon">↪</span><span>Keluar Aplikasi</span></button>
      <div class="nav-note">${localMode ? "Mode browser lokal" : "Akun: " + e(username)}<br>${localMode ? "Data tersimpan di perangkat ini." : "Data pribadi tersimpan di server."}</div>
    </nav></aside><main class="main"><header class="topbar"><div class="topbar-left"><button class="mobile-menu" data-action="menu" aria-label="Buka menu">☰</button><div class="school-mini">${e(state.settings.sekolah)}<small>Sistem Penatausahaan & Dokumen Sekolah</small></div></div><div class="profile"><div class="avatar">${e(first)}</div><span>${e(displayName)}</span></div></header><section class="content">${view()}</section></main></div>`;
  }
  function dashboard() {
    const pagu = state.budgets.reduce((s, x) => s + n(x.amount), 0);
    const out = state.transactions.reduce((s, x) => s + n(x.out), 0);
    const incoming = state.transactions.reduce((s, x) => s + n(x.in), 0);
    const latest = sortDate(state.transactions).slice(0, 7);
    return `${title("Beranda / Dashboard", "Dashboard", "Ringkasan pengelolaan anggaran, transaksi dan dokumen sekolah.", '<button class="btn primary" data-route="docs">＋ Buat Dokumen</button>')}
      <div class="cards"><div class="card stat"><div class="stat-icon">◫</div><div class="stat-number">${rupiah(pagu)}</div><div class="stat-label">Total Pagu Anggaran</div></div><div class="card stat"><div class="stat-icon">↗</div><div class="stat-number">${rupiah(out)}</div><div class="stat-label">Total Realisasi</div></div><div class="card stat"><div class="stat-icon">▣</div><div class="stat-number">${rupiah(incoming - out)}</div><div class="stat-label">Saldo Kas</div></div><div class="card stat"><div class="stat-icon">▧</div><div class="stat-number">${state.documents.length}</div><div class="stat-label">Dokumen Tersimpan</div></div></div>
      <div class="grid-2"><section class="card"><div class="section-title">Akses Cepat</div><div class="grid-3"><button class="card quick-card" data-route="budget"><b>▥ RKAS</b><span>Kertas kerja dan anggaran</span></button><button class="card quick-card" data-route="cash"><b>▤ Buku Kas</b><span>Penerimaan dan pengeluaran</span></button><button class="card quick-card" data-route="docs"><b>▧ Dokumen</b><span>Surat, invoice, kwitansi</span></button></div></section><section class="card"><div class="section-title">${localMode ? "Penyimpanan Browser" : "Penyimpanan Akun"}</div><div class="info-box"><strong>${localMode ? "Data hanya tersimpan di browser pada perangkat ini." : "Data tersimpan di server untuk akun Anda."}</strong><br>Unduh cadangan JSON secara berkala untuk berjaga-jaga.</div><div class="actions"><button class="btn secondary" data-route="settings">Buka Cadangan Data</button></div></section></div>
      <section class="card"><div class="section-title">Transaksi Terbaru</div><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Uraian</th><th>Jenis</th><th>No. Bukti</th><th class="number">Nilai</th></tr></thead><tbody>${latest.length ? latest.map((x) => `<tr><td>${dmy(x.date)}</td><td>${e(x.note)}</td><td><span class="pill ${x.kind === "Pengeluaran" ? "warn" : ""}">${e(x.kind)}</span></td><td>${e(x.proof || "-")}</td><td class="number">${rupiah(x.in || x.out)}</td></tr>`).join("") : blankTable(5, "Belum ada transaksi.")}</tbody></table></div></section><div class="footer">LPJ BOS • Antarmuka administrasi sekolah versi statis untuk GitHub Pages.</div>`;
  }
  function budget() {
    const edit = editing?.type === "budget" ? state.budgets.find((x) => x.id === editing.id) : null;
    const rows = [...state.budgets].sort((a, b) => String(b.year).localeCompare(String(a.year)));
    const total = rows.reduce((s, x) => s + n(x.amount), 0);
    return `${title("Perencanaan", "RKAS / Kertas Kerja", "Kelola rencana kegiatan dan pagu anggaran.")}
      <div class="list-summary"><div class="summary-box"><span>Jumlah Kegiatan</span><b>${rows.length}</b></div><div class="summary-box"><span>Total Pagu</span><b>${rupiah(total)}</b></div><div class="summary-box"><span>Realisasi Tercatat</span><b>${rupiah(rows.reduce((s, x) => s + actual(x), 0))}</b></div></div>
      <section class="card"><div class="section-title">${edit ? "Ubah Kegiatan" : "Tambah Kegiatan"}</div><form data-form="budget"><input type="hidden" name="id" value="${e(edit?.id || "")}"><div class="form-grid"><div class="field"><label>Tahun</label><input name="year" type="number" value="${e(edit?.year || new Date().getFullYear())}" required></div><div class="field"><label>Kode Kegiatan</label><input name="code" value="${e(edit?.code || "")}" placeholder="Contoh: 05.02.02" required></div><div class="field"><label>Sumber Dana</label><select name="fund"><option ${sel(edit?.fund || "BOS Reguler", "BOS Reguler")}>BOS Reguler</option><option ${sel(edit?.fund, "BOS Kinerja")}>BOS Kinerja</option><option ${sel(edit?.fund, "SILPA")}>SILPA</option></select></div><div class="field span-all"><label>Nama Kegiatan</label><input name="activity" value="${e(edit?.activity || "")}" required></div><div class="field"><label>Pagu Anggaran</label><input name="amount" type="number" min="0" value="${e(edit?.amount ?? 0)}" required></div><div class="field"><label>Status</label><select name="status"><option ${sel(edit?.status || "Draft", "Draft")}>Draft</option><option ${sel(edit?.status, "Diajukan")}>Diajukan</option><option ${sel(edit?.status, "Disetujui")}>Disetujui</option></select></div></div><div class="actions"><button class="btn primary">${edit ? "Simpan Perubahan" : "Simpan Kegiatan"}</button>${edit ? '<button type="button" class="btn secondary" data-action="cancel">Batal</button>' : ""}</div></form></section>
      <section class="card"><div class="section-title">Daftar Kegiatan</div><div class="table-wrap"><table><thead><tr><th>No</th><th>Tahun</th><th>Kode</th><th>Kegiatan</th><th>Sumber Dana</th><th class="number">Pagu</th><th class="number">Realisasi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${rows.length ? rows.map((x, i) => `<tr><td>${i + 1}</td><td>${e(x.year)}</td><td>${e(x.code)}</td><td>${e(x.activity)}</td><td>${e(x.fund)}</td><td class="number">${rupiah(x.amount)}</td><td class="number">${rupiah(actual(x))}</td><td><span class="pill ${x.status === "Disetujui" ? "" : "warn"}">${e(x.status)}</span></td><td><div class="table-actions"><button class="btn secondary small" data-action="edit" data-type="budget" data-id="${x.id}">Edit</button><button class="btn danger small" data-action="delete" data-type="budget" data-id="${x.id}">Hapus</button></div></td></tr>`).join("") : blankTable(9, "Belum ada kegiatan. Tambahkan kegiatan pertama Anda.")}</tbody></table></div></section>`;
  }
  function cash() {
    const edit = editing?.type === "cash" ? state.transactions.find((x) => x.id === editing.id) : null;
    const label = { bku: "Buku Kas Umum", bank: "Buku Pembantu Bank", cash: "Buku Kas Tunai" };
    const activeBook = edit?.book || book;
    const rows = sortDate(state.transactions).filter((x) => (x.book || "bku") === book);
    const balance = state.transactions.reduce((s, x) => s + n(x.in) - n(x.out), 0);
    return `${title("Penatausahaan / Buku Kas", label[book], "Catat penerimaan dan pengeluaran secara terstruktur.", '<div class="card"><span class="muted">Saldo keseluruhan</span><br><b>' + rupiah(balance) + "</b></div>")}
      <div class="tabs">${Object.entries(label).map(([key, name]) => `<button class="tab ${book === key ? "active" : ""}" data-action="book" data-book="${key}">${name}</button>`).join("")}</div>
      <section class="card"><div class="section-title">${edit ? "Ubah Transaksi" : "Tambah Transaksi"}</div><form data-form="cash"><input type="hidden" name="id" value="${e(edit?.id || "")}"><div class="form-grid"><div class="field"><label>Tanggal</label><input name="date" type="date" value="${e(edit?.date || now())}" required></div><div class="field"><label>Buku</label><select name="book"><option value="bku" ${sel(activeBook, "bku")}>Buku Kas Umum</option><option value="bank" ${sel(activeBook, "bank")}>Pembantu Bank</option><option value="cash" ${sel(activeBook, "cash")}>Kas Tunai</option></select></div><div class="field"><label>Jenis</label><select name="kind"><option ${sel(edit?.kind || "Penerimaan", "Penerimaan")}>Penerimaan</option><option ${sel(edit?.kind, "Pengeluaran")}>Pengeluaran</option></select></div><div class="field"><label>Kode Kegiatan</label><input name="code" value="${e(edit?.code || "")}"></div><div class="field"><label>Sumber Dana</label><select name="source"><option ${sel(edit?.source || "BOSP", "BOSP")}>BOSP</option><option ${sel(edit?.source, "Bank")}>Bank</option><option ${sel(edit?.source, "Tunai")}>Tunai</option></select></div><div class="field"><label>Nomor Bukti</label><input name="proof" value="${e(edit?.proof || "")}"></div><div class="field span-all"><label>Uraian</label><input name="note" value="${e(edit?.note || "")}" required></div><div class="field"><label>Nominal</label><input name="nominal" type="number" min="0" value="${e(edit ? n(edit.in || edit.out) : "")}" required></div></div><div class="actions"><button class="btn primary">${edit ? "Simpan Perubahan" : "Simpan Transaksi"}</button>${edit ? '<button type="button" class="btn secondary" data-action="cancel">Batal</button>' : ""}</div></form></section>
      <section class="card"><div class="section-title">Buku Transaksi</div><div class="table-wrap"><table><thead><tr><th>No</th><th>Tanggal</th><th>Uraian</th><th>Kode</th><th>No. Bukti</th><th>Sumber</th><th class="number">Penerimaan</th><th class="number">Pengeluaran</th><th>Aksi</th></tr></thead><tbody>${rows.length ? rows.map((x, i) => `<tr><td>${i + 1}</td><td>${dmy(x.date)}</td><td>${e(x.note)}</td><td>${e(x.code || "-")}</td><td>${e(x.proof || "-")}</td><td>${e(x.source || "-")}</td><td class="number">${n(x.in) ? rupiah(x.in) : "-"}</td><td class="number">${n(x.out) ? rupiah(x.out) : "-"}</td><td><div class="table-actions"><button class="btn secondary small" data-action="edit" data-type="cash" data-id="${x.id}">Edit</button><button class="btn danger small" data-action="delete" data-type="cash" data-id="${x.id}">Hapus</button></div></td></tr>`).join("") : blankTable(9, "Belum ada transaksi pada " + label[book] + ".")}</tbody></table></div></section>`;
  }
  function docs() {
    const edit = editing?.type === "doc" ? state.documents.find((x) => x.id === editing.id) : null;
    const currentType = edit?.type || docType;
    const rows = sortDate(state.documents.filter((x) => x.type === docType));
    return `${title("Dokumen", "Dokumen Administrasi", "Kelola surat, invoice, proforma invoice, kwitansi, dan dokumen pendukung.")}
      <div class="tabs">${TYPES.map((type) => `<button class="tab ${docType === type ? "active" : ""}" data-action="doctype" data-doctype="${e(type)}">${e(type)}</button>`).join("")}</div>
      <section class="card"><div class="section-title">${edit ? "Ubah " + e(edit.type) : "Tambah " + e(currentType)}</div><form data-form="doc"><input type="hidden" name="id" value="${e(edit?.id || "")}"><div class="form-grid"><div class="field"><label>Jenis Dokumen</label><select name="type">${TYPES.map((type) => `<option ${sel(currentType, type)}>${e(type)}</option>`).join("")}</select></div><div class="field"><label>Nomor Dokumen</label><input name="number" value="${e(edit?.number || "")}"></div><div class="field"><label>Tanggal</label><input name="date" type="date" value="${e(edit?.date || now())}"></div><div class="field span-all"><label>Judul / Catatan</label><input name="title" value="${e(edit?.title || "")}" required></div><div class="field"><label>Nama Pembeli / Penerima</label><input name="buyer" value="${e(edit?.buyer || "")}"></div><div class="field"><label>Nama Penjual / Pihak Kedua</label><input name="seller" value="${e(edit?.seller || "")}"></div><div class="field"><label>Tempat</label><input name="place" value="${e(edit?.place || "")}"></div><div class="field"><label>Total Nilai</label><input name="total" type="number" min="0" value="${e(edit?.total ?? 0)}"></div><div class="field span-all"><label>Uraian / Isi Dokumen</label><textarea name="note">${e(edit?.note || "")}</textarea></div><div class="field span-all"><label>Upload Foto Dokumen</label><input type="file" data-doc-photos accept="image/jpeg,image/png,image/webp" multiple><p class="form-help">Maksimal 10 foto. Format JPG, PNG, atau WEBP.</p><div class="photo-grid">${(edit?.photos || []).map((photo) => `<img src="${photo}" alt="Foto dokumen">`).join("")}</div></div></div><div class="actions"><button class="btn primary">${edit ? "Simpan Perubahan" : "Simpan Dokumen"}</button>${edit ? '<button type="button" class="btn secondary" data-action="cancel">Batal</button>' : ""}</div></form></section>
      <section class="card"><div class="section-title">Daftar ${e(docType)}</div><div class="table-wrap"><table><thead><tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>Judul / Catatan</th><th>Pembeli / Penerima</th><th>Penjual</th><th class="number">Total</th><th>Aksi</th></tr></thead><tbody>${rows.length ? rows.map((x, i) => `<tr><td>${i + 1}</td><td><b>${e(x.number || "-")}</b></td><td>${dmy(x.date)}</td><td>${e(x.title)}</td><td>${e(x.buyer || "-")}</td><td>${e(x.seller || "-")}</td><td class="number">${rupiah(x.total)}</td><td><div class="table-actions"><button class="btn success small" data-action="print" data-id="${x.id}">Cetak</button><button class="btn secondary small" data-action="edit" data-type="doc" data-id="${x.id}">Edit</button><button class="btn danger small" data-action="delete" data-type="doc" data-id="${x.id}">Hapus</button></div></td></tr>`).join("") : blankTable(8, "Belum ada " + docType + ".")}</tbody></table></div></section>`;
  }
  function reports() {
    const rows = [...state.budgets].sort((a, b) => String(a.code).localeCompare(String(b.code)));
    const pagu = rows.reduce((s, x) => s + n(x.amount), 0);
    const realization = rows.reduce((s, x) => s + actual(x), 0);
    return `${title("Pelaporan", "Realisasi Anggaran", "Ringkasan pagu dan realisasi per kegiatan.", '<div class="actions"><button class="btn secondary" data-action="csv">Unduh CSV RKAS</button><button class="btn primary" data-action="printpage">Cetak Laporan</button></div>')}<div class="list-summary"><div class="summary-box"><span>Total Pagu</span><b>${rupiah(pagu)}</b></div><div class="summary-box"><span>Total Realisasi</span><b>${rupiah(realization)}</b></div><div class="summary-box"><span>Sisa Anggaran</span><b>${rupiah(pagu - realization)}</b></div></div><section class="card"><div class="section-title">Realisasi per Kegiatan</div><div class="table-wrap"><table><thead><tr><th>No</th><th>Kode</th><th>Kegiatan</th><th>Tahun</th><th class="number">Pagu</th><th class="number">Realisasi</th><th class="number">Sisa</th><th>Persentase</th></tr></thead><tbody>${rows.length ? rows.map((x, i) => { const used = actual(x); const percent = n(x.amount) ? used / n(x.amount) * 100 : 0; return `<tr><td>${i + 1}</td><td>${e(x.code)}</td><td>${e(x.activity)}</td><td>${e(x.year)}</td><td class="number">${rupiah(x.amount)}</td><td class="number">${rupiah(used)}</td><td class="number">${rupiah(n(x.amount) - used)}</td><td><span class="pill ${percent > 100 ? "warn" : ""}">${percent.toLocaleString("id-ID", { maximumFractionDigits: 1 })}%</span></td></tr>`; }).join("") : blankTable(8, "Belum ada data RKAS untuk dilaporkan.")}</tbody></table></div></section>`;
  }
  function settings() {
    const s = state.settings;
    const user = cloudUser;
    return `${title("Pengaturan", "Profil & Cadangan", "Ubah profil akun serta informasi sekolah Anda.")}
      ${localMode ? `<section class="card"><div class="section-title">Mode Browser Lokal</div><div class="info-box">Mode ini tidak memakai akun server. Data disimpan hanya di browser dan perangkat ini.</div></section>` : `<section class="card"><div class="section-title">Profil Akun</div><form data-form="account-profile"><div class="form-grid"><div class="field"><label>Nama lengkap</label><input name="name" value="${e(user?.name || "")}" maxlength="100" required></div><div class="field"><label>Username</label><input value="${e(user?.username || "")}" disabled></div><div class="field span-all"><label>Email</label><input name="email" type="email" value="${e(user?.email || "")}" required></div><div class="field"><label>Password saat ini (isi jika ingin mengganti password)</label><input name="current_password" type="password" autocomplete="current-password"></div><div class="field"><label>Password baru (8–72 byte; kosongkan jika tidak diganti)</label><input name="new_password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></div></div><div class="actions"><button class="btn primary">Simpan Profil Akun</button></div></form></section>`}
      <section class="card"><div class="section-title">Profil Sekolah</div><form data-form="settings"><div class="form-grid"><div class="field span-all"><label>Nama Sekolah</label><input name="sekolah" value="${e(s.sekolah)}" required></div><div class="field"><label>NPSN</label><input name="npsn" value="${e(s.npsn)}"></div><div class="field"><label>Nama Kepala Sekolah</label><input name="kepala" value="${e(s.kepala)}"></div><div class="field"><label>Nama Administrator</label><input name="admin" value="${e(s.admin)}"></div><div class="field span-all"><label>Alamat Sekolah</label><input name="alamat" value="${e(s.alamat)}"></div></div><div class="actions"><button class="btn primary">Simpan Profil</button></div></form></section>
      <section class="card"><div class="section-title">Cadangkan & Pulihkan Data</div><div class="info-box"><strong>Penting:</strong> ${localMode ? "data tersimpan di browser ini saja." : "data akun tersimpan di server."} Unduh cadangan JSON secara berkala untuk berjaga-jaga.</div><div class="actions"><button class="btn primary" data-action="backup">↓ Cadangkan Data (JSON)</button><button class="btn secondary" data-action="restore">↑ Pulihkan Data</button><input data-import type="file" accept=".json,application/json" hidden></div></section>
      <section class="card"><div class="section-title">${localMode ? "Hapus Data Browser" : "Hapus Data Akun"}</div><p class="form-help">Tindakan ini menghapus seluruh data aplikasi ${localMode ? "di browser ini" : "milik akun Anda di server"} dan tidak dapat dibatalkan. Pastikan cadangan JSON sudah dibuat.</p><div class="actions"><button class="btn danger" data-action="clear">Hapus Semua Data</button></div></section>`;
  }
  function view() { return ({ dashboard, budget, cash, docs, reports, settings })[page()](); }
  function render() { app.innerHTML = cloudUser || localMode ? nav() : authView(); }
  function formValue(form, name) { return String(new FormData(form).get(name) ?? "").trim(); }
  function put(collection, record) {
    const index = state[collection].findIndex((x) => x.id === record.id);
    if (index < 0) state[collection].push(record); else state[collection][index] = record;
  }
  function printDoc(recordId) {
    const doc = state.documents.find((x) => x.id === recordId);
    if (!doc) return;
    const win = window.open("", "_blank");
    if (!win) { notice("Izinkan pop-up browser untuk mencetak dokumen.", "error"); return; }
    win.document.write(`<!doctype html><html lang="id"><head><meta charset="utf-8"><title>${e(doc.type)}</title><style>body{font:13px Arial,sans-serif;margin:38px;color:#111}.center{text-align:center}.head{border-bottom:2px solid #111;padding-bottom:15px}.head h1{margin:0 0 6px;font-size:19px}.grid{display:grid;grid-template-columns:160px 1fr;gap:7px 14px;margin:24px 0}.box{min-height:50px;border:1px solid #222;padding:12px}.photos{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-top:16px}.photos img{width:100%;max-height:360px;object-fit:contain;border:1px solid #ccc}.sign{display:flex;justify-content:space-between;margin-top:65px;text-align:center}.sign div{width:220px}@media print{body{margin:20px}}</style></head><body><div class="head center"><h1>${e(state.settings.sekolah)}</h1><div>${e(state.settings.alamat)}</div><h1 style="margin-top:18px">${e(doc.type).toUpperCase()}</h1></div><div class="grid"><b>Nomor</b><span>${e(doc.number || "-")}</span><b>Tanggal</b><span>${dmy(doc.date)}</span><b>Judul / Perihal</b><span>${e(doc.title)}</span><b>Pembeli / Penerima</b><span>${e(doc.buyer || "-")}</span><b>Penjual / Pihak Kedua</b><span>${e(doc.seller || "-")}</span><b>Tempat</b><span>${e(doc.place || "-")}</span><b>Total Nilai</b><span>${rupiah(doc.total)}</span></div><div class="box">${e(doc.note || "-").replace(/\n/g, "<br>")}</div>${(doc.photos || []).length ? `<div class="photos">${doc.photos.map((photo) => `<img src="${e(photo)}" alt="Foto dokumen">`).join("")}</div>` : ""}<div class="sign"><div>${e(doc.place || "")}, ${dmy(doc.date)}<br><br><br><br><b>${e(doc.buyer || "")}</b></div><div>Mengetahui,<br><br><br><br><b>${e(state.settings.kepala)}</b></div></div><script>window.onload=function(){window.print()};<\/script></body></html>`);
    win.document.close();
  }
  app.addEventListener("click", (event) => {
    const trigger = event.target.closest("[data-route], [data-action], [data-auth]");
    if (!trigger) return;
    if (trigger.dataset.auth === "local") {
      try {
        state = loadLocalState();
        localMode = true;
        authMessage = "";
      } catch (_) {
        authMessage = "Data lokal tidak dapat dibaca. Ekspor atau pulihkan cadangan sebelum melanjutkan.";
      }
      render();
      return;
    }
    if (trigger.dataset.auth) { authMode = trigger.dataset.auth; authMessage = ""; render(); return; }
    if (trigger.dataset.route) { editing = null; if (page() === trigger.dataset.route) render(); else location.hash = trigger.dataset.route; app.querySelector(".app")?.classList.remove("menu-open"); return; }
    const action = trigger.dataset.action;
    if (action === "logout") {
      if (localMode) {
        localMode = false; authMode = "login"; authMessage = "Mode browser ditutup. Data tetap tersimpan di perangkat ini."; editing = null; state = blank(); render(); return;
      }
      cloudUser = null; authBusy = true; authMode = "login"; authMessage = "Anda telah keluar dari aplikasi."; editing = null; state = blank(); render();
      saveQueue.catch(() => {}).then(() => api("logout", {})).catch((error) => notice(error.message || "Gagal keluar dari akun.", "error")).finally(() => { authBusy = false; render(); });
      return;
    }
    if (action === "menu") { app.querySelector(".app").classList.toggle("menu-open"); return; }
    if (action === "book") { book = trigger.dataset.book; editing = null; render(); return; }
    if (action === "doctype") { docType = trigger.dataset.doctype; editing = null; pendingDocPhotos = []; render(); return; }
    if (action === "cancel") { editing = null; pendingDocPhotos = []; render(); return; }
    if (action === "edit") { editing = { type: trigger.dataset.type, id: trigger.dataset.id }; pendingDocPhotos = []; render(); window.scrollTo({ top: 0, behavior: "smooth" }); return; }
    if (action === "delete") {
      if (!confirm("Hapus data ini? Tindakan ini tidak dapat dibatalkan.")) return;
      const collection = { budget: "budgets", cash: "transactions", doc: "documents" }[trigger.dataset.type];
      state[collection] = state[collection].filter((x) => x.id !== trigger.dataset.id);
      save("Data berhasil dihapus."); editing = null; render(); return;
    }
    if (action === "backup") { download("cadangan-lpj-bos-" + now() + ".json", JSON.stringify(state, null, 2), "application/json"); notice("Cadangan data berhasil diunduh."); return; }
    if (action === "restore") { app.querySelector("[data-import]").click(); return; }
    if (action === "clear") {
      if (confirm("Hapus SEMUA data aplikasi pada akun ini? Pastikan Anda sudah membuat cadangan JSON.")) { state = blank(); save("Seluruh data akun berhasil dihapus."); editing = null; render(); }
      return;
    }
    if (action === "csv") {
      const lines = [["Tahun", "Kode Kegiatan", "Kegiatan", "Sumber Dana", "Pagu", "Realisasi", "Status"], ...state.budgets.map((x) => [x.year, x.code, x.activity, x.fund, n(x.amount), actual(x), x.status])];
      const escapeCsv = (x) => { const t = String(x ?? ""); return /[",\n]/.test(t) ? '"' + t.replace(/"/g, '""') + '"' : t; };
      download("rkas-" + now() + ".csv", "\uFEFF" + lines.map((line) => line.map(escapeCsv).join(",")).join("\n"), "text/csv;charset=utf-8"); notice("Berkas CSV berhasil diunduh."); return;
    }
    if (action === "print") { printDoc(trigger.dataset.id); return; }
    if (action === "printpage") { window.print(); }
  });
  app.addEventListener("change", (event) => {
    if (event.target.matches("[data-doc-photos]")) {
      const files = Array.from(event.target.files || []);
      if (!files.length) return;
      const idField = event.target.closest("form")?.elements.namedItem("id");
      const existing = state.documents.find((doc) => doc.id === idField?.value)?.photos || [];
      if (existing.length + pendingDocPhotos.length + files.length > 10) { notice("Maksimal 10 foto per dokumen.", "error"); event.target.value = ""; return; }
      Promise.all(files.map(photoDataUrl)).then((photos) => {
        const allPhotos = [...existing, ...pendingDocPhotos, ...photos];
        const estimatedSize = allPhotos.reduce((sum, photo) => sum + Math.ceil(photo.length * 0.75), 0);
        if (estimatedSize > 5_500_000) { notice("Total foto dokumen terlalu besar untuk penyimpanan aplikasi. Kurangi jumlah atau ukuran foto.", "error"); return; }
        pendingDocPhotos.push(...photos);
        const preview = event.target.closest(".field")?.querySelector(".photo-grid");
        if (preview) preview.innerHTML = allPhotos.map((photo) => `<img src="${e(photo)}" alt="Foto dokumen">`).join("");
        notice(`${pendingDocPhotos.length} foto baru siap disimpan.`);
      }).catch((error) => notice(error.message || "Foto tidak dapat diproses.", "error"));
      return;
    }
    if (!event.target.matches("[data-import]")) return;
    const file = event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
      try {
        const data = JSON.parse(reader.result);
        if (!confirm("Pulihkan data dari cadangan ini? Data akun saat ini akan digantikan.")) return;
        state = { ...blank(), ...data, settings: { ...blank().settings, ...(data.settings || {}) }, budgets: Array.isArray(data.budgets) ? data.budgets : [], transactions: Array.isArray(data.transactions) ? data.transactions : [], documents: Array.isArray(data.documents) ? data.documents : [] };
        save("Data berhasil dipulihkan dari cadangan."); editing = null; render();
      } catch (_) { notice("Berkas cadangan tidak valid.", "error"); }
    };
    reader.readAsText(file);
  });
  app.addEventListener("submit", async (event) => {
    const form = event.target.closest("form[data-form]");
    if (!form) return;
    event.preventDefault();
    if (form.dataset.form === "auth") {
      if (authBusy) return;
      authMessage = "";
      const mode = form.dataset.authMode;
      if (mode === "register" && formValue(form, "password") !== formValue(form, "confirm")) {
        authMessage = "Konfirmasi password tidak cocok.";
        render();
        return;
      }
      authBusy = true;
      render();
      try {
        const result = mode === "register"
          ? await api("register", {
              name: formValue(form, "name"),
              username: formValue(form, "username"),
              email: formValue(form, "email"),
              password: formValue(form, "password")
            })
          : await api("login", {
              identity: formValue(form, "identity"),
              password: formValue(form, "password")
            });
        cloudUser = result.user;
        state = hydrateState(result.state);
        authBusy = false;
        authMessage = "";
        render();
      } catch (error) {
        authBusy = false;
        authMessage = error.message || "Akun gagal diproses.";
        render();
      }
      return;
    }
    if (form.dataset.form === "account-profile") {
      try {
        const result = await api("profile", {
          name: formValue(form, "name"),
          email: formValue(form, "email"),
          current_password: formValue(form, "current_password"),
          new_password: formValue(form, "new_password")
        });
        cloudUser = result.user;
        render();
        notice("Profil akun berhasil disimpan.");
      } catch (error) {
        notice(error.message || "Profil akun gagal disimpan.", "error");
      }
      return;
    }
    const kind = form.dataset.form, recordId = formValue(form, "id") || id();
    if (kind === "budget") {
      put("budgets", { id: recordId, year: formValue(form, "year"), code: formValue(form, "code"), activity: formValue(form, "activity"), fund: formValue(form, "fund"), amount: n(formValue(form, "amount")), status: formValue(form, "status") });
    } else if (kind === "cash") {
      const type = formValue(form, "kind"), amount = n(formValue(form, "nominal"));
      put("transactions", { id: recordId, date: formValue(form, "date"), book: formValue(form, "book"), kind: type, code: formValue(form, "code"), source: formValue(form, "source"), proof: formValue(form, "proof"), note: formValue(form, "note"), in: type === "Penerimaan" ? amount : 0, out: type === "Pengeluaran" ? amount : 0 }); book = formValue(form, "book");
    } else if (kind === "doc") {
      const existing = state.documents.find((x) => x.id === recordId);
      const row = { id: recordId, type: formValue(form, "type"), number: formValue(form, "number"), date: formValue(form, "date"), title: formValue(form, "title"), buyer: formValue(form, "buyer"), seller: formValue(form, "seller"), place: formValue(form, "place"), total: n(formValue(form, "total")), note: formValue(form, "note"), photos: [...(existing?.photos || []), ...pendingDocPhotos] };
      put("documents", row); docType = row.type; pendingDocPhotos = [];
    } else if (kind === "settings") {
      ["sekolah", "npsn", "kepala", "admin", "alamat"].forEach((key) => state.settings[key] = formValue(form, key));
      save("Profil sekolah berhasil disimpan."); render(); return;
    }
    save(); editing = null; render();
  });
  window.addEventListener("hashchange", () => { editing = null; render(); });
  if (!location.hash) location.hash = "dashboard";
  async function initialize() {
    if (!location.hash) location.hash = "dashboard";
    try {
      const result = await api("session");
      cloudUser = result.user;
      if (cloudUser) state = hydrateState(result.state);
    } catch (error) {
      authMessage = error.message || "Server aplikasi tidak tersedia.";
      serverUnavailable = true;
    }
    authBusy = false;
    render();
  }
  render();
  initialize();
})();
