<?php
require_once "db.php";
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Yangi xodim enroll</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
  <div class="header">
    <div class="title">
      <h1>Yangi xodim — barmoq izi olish</h1>
      <p>Kod avtomatik chiqadi, keyin enroll qurilma shu kodni olib barmoqni oladi ✅</p>
    </div>
    <a class="btn" href="ishchilar.php">← Orqaga</a>
  </div>

  <div class="card">
    <div class="section">
      <h2>1) Ishchi kodi</h2>
      <div class="muted">Pastdagi maydonga bosilganda avtomatik Exxx chiqadi</div>
      <div class="hr"></div>

      <div class="input" style="max-width:420px">
        <span class="muted">🆔</span>
        <input id="kod" placeholder="E001" readonly onclick="olKod()" />
      </div>

      <div style="height:12px"></div>

      <button class="btn primary" onclick="enrollBoshlash()">🚀 Enrollni boshlash</button>

      <div style="height:16px"></div>
      <div id="status" class="muted">Holat: kutyapman...</div>

      <div style="height:10px"></div>
      <div class="badge" id="badge">🟣 Doimiy holat</div>
    </div>
  </div>
</div>

<script>
const API_KEY = "12345";

// 1) kodni olish (E###)
async function olKod(){
  const kodInp = document.getElementById("kod");
  if (kodInp.value.trim() !== "") return;

  const r = await fetch(`api_next_code.php?api_key=${API_KEY}`);
  const j = await r.json();
  if (!j.ok) {
    document.getElementById("status").innerText = "Holat: kod olinmadi ❌";
    return;
  }
  kodInp.value = j.ishchi_kodi;
  document.getElementById("status").innerText = `Holat: kod tayyor ✅ (${j.ishchi_kodi})`;
}

// 2) enroll job yaratish
async function enrollBoshlash(){
  const kod = document.getElementById("kod").value.trim();
  if (!kod) {
    document.getElementById("status").innerText = "Avval kod maydoniga bosing (E### chiqsin) ⚠️";
    return;
  }

  document.getElementById("badge").innerText = "🟡 Barmoqni bosing...";
  document.getElementById("status").innerText = `Holat: Enroll navbatga qo‘shildi (${kod})`;

  const r = await fetch("api_enroll_create.php", {
    method: "POST",
    headers: {"Content-Type":"application/json"},
    body: JSON.stringify({api_key: API_KEY, ishchi_kodi: kod})
  });

  const j = await r.json();
  if (!j.ok) {
    document.getElementById("status").innerText = "Holat: enroll create xato ❌";
    return;
  }

  document.getElementById("status").innerText = `Holat: Barmoqni bosing... (${kod})`;
  // statusni tekshirib turamiz
  kuzat(kod);
}

// 3) DB dan statusni tekshirish (done bo‘lsa o‘tadi)
async function kuzat(kod){
  const badge = document.getElementById("badge");
  const status = document.getElementById("status");

  const timer = setInterval(async ()=>{
    const r = await fetch(`api_enroll_status.php?api_key=${API_KEY}&ishchi_kodi=${encodeURIComponent(kod)}`);
    const j = await r.json();
    if (!j.ok) return;

    if (j.status === "pending") {
      badge.innerText = "🟡 Barmoqni bosing...";
      status.innerText = "Holat: navbatda (pending)...";
    }
    if (j.status === "in_progress") {
      badge.innerText = "🟠 Olinyapti (in_progress)...";
      status.innerText = "Holat: enroll qurilma ishlayapti...";
    }
    if (j.status === "done") {
      badge.innerText = "🟢 Tayyor (done) ✅";
      status.innerText = "Holat: Enroll tugadi! Endi xodim ma’lumotlarini kiriting...";
      clearInterval(timer);

      // Keyingi bosqich: xodim qo‘shish sahifasiga kod bilan o‘tamiz
      setTimeout(()=> location.href = `xodim_qoshish.php?kod=${encodeURIComponent(kod)}`, 800);
    }
    if (j.status === "failed") {
      badge.innerText = "🔴 Xato (failed)";
      status.innerText = "Holat: enroll xato. Qayta urinib ko‘ring.";
      clearInterval(timer);
    }
  }, 1200);
}
</script>
</body>
</html>
<script>
const returnUrl = new URLSearchParams(window.location.search).get("return") || "xodim_add.php";
const ishchiKodi = new URLSearchParams(window.location.search).get("ishchi_kodi"); // agar avvaldan berilsa

async function statusTekshir(){
  // bu yerda sizning status api manzilingiz bo'ladi:
  // masalan: api_enroll_status.php?api_key=12345&ishchi_kodi=E001
  const kod = document.getElementById("kod").value;
  if(!kod) return;

  const res = await fetch("api_enroll_status.php?api_key=12345&ishchi_kodi=" + encodeURIComponent(kod));
  const data = await res.json();

  if(data.ok && data.status === "done"){
    // ✅ done bo'lsa qaytaramiz
    window.location.href = returnUrl + "?ishchi_kodi=" + encodeURIComponent(kod);
  }
}

// har 2 sekund tekshir
setInterval(statusTekshir, 2000);
</script>
