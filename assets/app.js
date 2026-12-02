/* =========================================================
   Website pelanggan — Canggu Social House
   Semua isi (teks, harga, kamar, foto, jadwal) diambil dari database
   lewat index.php?api=content&lang=en|id. Isinya diubah dari website admin (admin.php).
   Terjemahan Indonesia untuk isi dari database: admin → Translations.
   Teks tetap (tombol, label form, pesan) ada di kamus TEXT di bawah ini.
   Ketersediaan kamar dicek langsung ke Beds24 lewat index.php?api=availability.
   ========================================================= */
let DATA = null;
const PLAN_KEYS = ["daily","weekly","monthly"];

/* ---------- kamus bahasa (EN / ID) ---------- */
const TEXT = {
  en: {
    "loading":"Loading…",
    "load.error":"Sorry, we couldn't load the page right now. Please refresh in a moment.",
    "nav.home":"Home","nav.stay":"Stay plans","nav.rooms":"Rooms","nav.house":"The house","nav.life":"Daily activities","nav.book":"Book a stay",
    "menu.open":"Open menu","menu.close":"Close menu","wa.chat":"Chat with us on WhatsApp",
    "hero.explore":"Explore the rooms",
    "q.stay":"Stay","q.go":"Check price",
    "plan.book":"Book {p}","plan.live":"live rate for your dates","plan.flex":"Flex",
    "room.perBed":"per bed","room.perRoom":"per room","room.book":"Book this room","room.photo":"Show photo: ",
    "room.from":"From, {u} per night · exact price for your dates is shown in the booking form",
    "room.none":"No rooms available",
    "board.week":"This week at the house","board.today":"Today at the house","board.day":"{d} at the house",
    "board.specials":"{d} specials","board.every":"Every day","board.today.tag":"today",
    "board.prices":"Prices shown are for {p} guests",
    "days":["Mon","Tue","Wed","Thu","Fri","Sat","Sun"],
    "daysFull":["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"],
    "f.room":"Room","f.plan":"Stay plan","f.checkin":"Check-in","f.nights":"Nights","f.guests":"Guests","f.beds":"Beds",
    "f.name":"Full name","f.contact":"WhatsApp or email","f.note":"Anything we should know?","f.optional":"(optional)",
    "f.notePh":"Arrival time, surf level, airport pick-up...",
    "f.disclaimer":"This is a booking request. Nothing is charged until we confirm availability with you.",
    "bed":"bed","beds":"beds","guest":"guest","guests":"guests","nights":"nights",
    "s.dates":"Dates","s.nights":"Nights","s.rate":"Rate per night","s.disc":"Plan discount","s.total":"Total","s.book":"Book",
    "s.pick":"Pick a check-in date","s.included":"Included in the rate","s.none":"None","s.live":"Live rate for your dates",
    "s.save":"You save {x} with the {p} plan","s.unlock":"Stay {n} nights or more to unlock the {p} rate",
    "avail.checking":"Checking availability…","avail.yes":"Available for these dates",
    "avail.left":"Only {n} left for these dates","avail.no":"Not available for these dates. Try other dates or another room.",
    "miss.date":"check-in date","miss.name":"your name","miss.contact":"WhatsApp or email","msg.add":"Add {x} to book.",
    "msg.unavail":"This room is not available for those dates. Please change the dates or the room.",
    "msg.sending":"Sending your booking…","btn.sending":"Sending…",
    "msg.ok":"Booking #{id} received. We'll confirm with you soon.",
    "msg.fail":"Sorry, your booking could not be sent. Please try again.",
    "msg.net":"Sorry, your booking could not be sent. Please check your connection and try again.",
    "foot.visit":"Visit","foot.contact":"Contact",
    "locale":"en-GB","currency":"IDR "
  },
  id: {
    "loading":"Memuat…",
    "load.error":"Maaf, halaman belum bisa dimuat. Silakan muat ulang sebentar lagi.",
    "nav.home":"Beranda","nav.stay":"Paket menginap","nav.rooms":"Kamar","nav.house":"Fasilitas","nav.life":"Aktivitas harian","nav.book":"Pesan sekarang",
    "menu.open":"Buka menu","menu.close":"Tutup menu","wa.chat":"Chat dengan kami lewat WhatsApp",
    "hero.explore":"Lihat kamar",
    "q.stay":"Paket","q.go":"Cek harga",
    "plan.book":"Pesan paket {p}","plan.live":"harga terkini sesuai tanggal","plan.flex":"Fleksibel",
    "room.perBed":"per bed","room.perRoom":"per kamar","room.book":"Pesan kamar ini","room.photo":"Lihat foto: ",
    "room.from":"Mulai dari, {u} per malam · harga pasti untuk tanggal Anda tampil di form pemesanan",
    "room.none":"Belum ada kamar tersedia",
    "board.week":"Minggu ini di rumah kami","board.today":"Hari ini di rumah kami","board.day":"Hari {d} di rumah kami",
    "board.specials":"Spesial hari {d}","board.every":"Setiap hari","board.today.tag":"hari ini",
    "board.prices":"Harga yang tertera untuk tamu paket {p}",
    "days":["Sen","Sel","Rab","Kam","Jum","Sab","Min"],
    "daysFull":["Senin","Selasa","Rabu","Kamis","Jumat","Sabtu","Minggu"],
    "f.room":"Kamar","f.plan":"Paket menginap","f.checkin":"Check-in","f.nights":"Malam","f.guests":"Tamu","f.beds":"Bed",
    "f.name":"Nama lengkap","f.contact":"WhatsApp atau email","f.note":"Ada yang perlu kami ketahui?","f.optional":"(opsional)",
    "f.notePh":"Jam kedatangan, level surfing, jemputan bandara...",
    "f.disclaimer":"Ini adalah permintaan pemesanan. Belum ada pembayaran sampai kami mengonfirmasi ketersediaan kepada Anda.",
    "bed":"bed","beds":"bed","guest":"tamu","guests":"tamu","nights":"malam",
    "s.dates":"Tanggal","s.nights":"Jumlah malam","s.rate":"Harga per malam","s.disc":"Diskon paket","s.total":"Total","s.book":"Pesan",
    "s.pick":"Pilih tanggal check-in","s.included":"Sudah termasuk dalam harga","s.none":"Tidak ada","s.live":"Harga terkini untuk tanggal Anda",
    "s.save":"Anda hemat {x} dengan paket {p}","s.unlock":"Menginap {n} malam atau lebih untuk mendapat harga paket {p}",
    "avail.checking":"Mengecek ketersediaan…","avail.yes":"Tersedia untuk tanggal ini",
    "avail.left":"Tersisa {n} untuk tanggal ini","avail.no":"Tidak tersedia untuk tanggal ini. Coba tanggal atau kamar lain.",
    "miss.date":"tanggal check-in","miss.name":"nama Anda","miss.contact":"WhatsApp atau email","msg.add":"Lengkapi {x} untuk memesan.",
    "msg.unavail":"Kamar ini tidak tersedia pada tanggal tersebut. Silakan ganti tanggal atau kamar.",
    "msg.sending":"Mengirim pemesanan…","btn.sending":"Mengirim…",
    "msg.ok":"Pemesanan #{id} sudah kami terima. Kami akan segera mengonfirmasi.",
    "msg.fail":"Maaf, pemesanan gagal dikirim. Silakan coba lagi.",
    "msg.net":"Maaf, pemesanan gagal dikirim. Periksa koneksi internet Anda lalu coba lagi.",
    "foot.visit":"Kunjungi","foot.contact":"Kontak",
    "locale":"id-ID","currency":"Rp "
  }
};

/* Bahasa awal: pilihan terakhir pengunjung → ?lang= di alamat → bahasa browser. */
function startLang(){
  const q = new URLSearchParams(location.search).get("lang");
  if(q === "id" || q === "en") return q;
  try { const s = localStorage.getItem("csh_lang"); if(s === "id" || s === "en") return s; } catch(e){}
  return (navigator.language || "").toLowerCase().startsWith("id") ? "id" : "en";
}
let LANG = startLang();
function t(key, vars){
  let s = TEXT[LANG][key] ?? TEXT.en[key] ?? key;
  if(vars && typeof s === "string") Object.entries(vars).forEach(([k,v]) => { s = s.split("{"+k+"}").join(v); });
  return s;
}

const $ = s => document.querySelector(s);
const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const brk = s => esc(s).replace(/\n/g, "<br>");
const idr = n => t("currency") + Math.round(n).toLocaleString("id-ID");
const pct = d => Math.round((+d || 0) * 1000) / 10;
const fmtDate = d => d.toLocaleDateString(t("locale"),{day:"numeric",month:"short",year:"numeric"});
const iso = d => { const z=new Date(d.getTime()-d.getTimezoneOffset()*60000); return z.toISOString().slice(0,10); };
const opts = P => (P.options && P.options.length) ? P.options : [1];
const plural = (n, one, many) => `${n} ${t(n>1?many:one)}`;

const bRoom=$("#bRoom"), bDate=$("#bDate"), bLen=$("#bLen"), bGuests=$("#bGuests");
const qRoom=$("#qRoom"), qDate=$("#qDate"), qPlan=$("#qPlan");

/* ---------- teks tetap di halaman (data-i18n) ---------- */
function applyStaticText(){
  document.documentElement.lang = LANG;
  document.querySelectorAll("[data-i18n]").forEach(el => { el.textContent = t(el.dataset.i18n); });
  document.querySelectorAll("[data-i18n-ph]").forEach(el => { el.placeholder = t(el.dataset.i18nPh); });
  document.querySelectorAll("[data-i18n-aria]").forEach(el => {
    el.setAttribute("aria-label", t(el.dataset.i18nAria));
    if(el.hasAttribute("title")) el.title = t(el.dataset.i18nAria);
  });
  document.querySelectorAll("[data-lang]").forEach(b => b.setAttribute("aria-pressed", b.dataset.lang === LANG));
}

/* ---------- site texts, logo, hero, footer ---------- */
function renderSite(){
  const S = DATA.site, C = DATA.contact;
  document.title = S.title;
  $(".brand").setAttribute("aria-label", S.brandName + " home");
  $("#logoNav").src = S.logo;
  $("#logoMenu").src = S.logoFooter || S.logo; $("#logoMenu").alt = S.brandName;
  $("#brandName").textContent = S.brandName;
  $("#brandTag").textContent = S.brandTag;
  $("#heroImg").src = S.heroImg; $("#heroImg").alt = S.heroAlt;
  $("#heroTitle").textContent = S.heroTitle;
  $("#heroText").textContent = S.heroText;
  ["stay","rooms","house","life","book"].forEach(k => {
    $("#"+k+"Title").innerHTML = brk(S[k+"Title"]);
    $("#"+k+"Lede").textContent = S[k+"Lede"];
  });
  $("#logoFoot").src = S.logoFooter || S.logo; $("#logoFoot").alt = S.brandName;
  $("#footText").textContent = S.footerText;
  $("#fWa").href = `https://wa.me/${String(C.whatsapp).replace(/\D/g,"")}`;
  $("#fMail").href = `mailto:${C.email}`;
  $("#fIg").href = /^https?:/.test(C.instagram) ? C.instagram : `https://instagram.com/${String(C.instagram).replace(/^@/,"")}`;
  $("#fWa").target = $("#fIg").target = "_blank";
}

/* ---------- stay plans ---------- */
/* Kalau harga diambil dari Beds24 (DATA.livePrices), persen diskon paket tidak dipakai lagi. */
const planDisc = p => DATA.livePrices ? 0 : (+p.discount || 0);
const headline = p => planDisc(p) > 0 ? `−${pct(p.discount)}%` : (DATA.livePrices && p.discount > 0 ? p.name : (p.headline || t("plan.flex")));
const planSub = p => DATA.livePrices && p.discount > 0 ? t("plan.live") : p.sub;
const currentPlan = () => document.querySelector('input[name="plan"]:checked')?.value || "daily";
function renderPlans(){
  $("#planGrid").innerHTML = PLAN_KEYS.map(k => {
    const p = DATA.plans[k], f = DATA.featured === k;
    return `<article class="plan${f?" featured":""}">
      <div class="len">${esc(p.lenLabel)}</div>
      <div class="off">${esc(headline(p))}<span>${esc(planSub(p))}</span></div>
      <p>${esc(p.blurb)}</p>
      <ul>${p.inherit?`<li class="inherit">${esc(p.inherit)}</li>`:""}${(p.perks||[]).map(x=>`<li>${esc(x)}</li>`).join("")}</ul>
      <a class="btn${f?"":" ghost"}" href="#book" data-plan="${k}">${esc(t("plan.book",{p:String(p.name).toLowerCase()}))}</a>
    </article>`;
  }).join("");
  const cur = currentPlan();
  $("#seg").innerHTML = PLAN_KEYS.map(k => {
    const p = DATA.plans[k], o = opts(p);
    const small = planDisc(p) > 0 ? `−${pct(p.discount)}%` : `${o[0]}–${o[o.length-1]} ${p.unitPlural}`;
    return `<input type="radio" name="plan" id="p-${k}" value="${k}"${k===cur?" checked":""}><label for="p-${k}">${esc(p.name)}<small>${esc(small)}</small></label>`;
  }).join("");
  const qv = qPlan.value || "daily";
  qPlan.innerHTML = PLAN_KEYS.map(k => `<option value="${k}">${esc(DATA.plans[k].name)}</option>`).join("");
  qPlan.value = qv;
}

/* ---------- rooms ---------- */
function renderRooms(){
  const list = $("#roomList"); list.innerHTML = "";
  DATA.rooms.forEach(r => {
    const imgs = r.imgs && r.imgs.length ? r.imgs : [{src:"",alt:""}];
    const el = document.createElement("article");
    el.className = "room" + (r.tall ? " tall" : ""); el.id = "room-" + r.id;
    const unit = r.perBed ? t("room.perBed") : t("room.perRoom");
    el.innerHTML = `
      <div class="gallery">
        <div class="main"><img src="${esc(imgs[0].src)}" alt="${esc(imgs[0].alt)}" loading="lazy"></div>
        ${imgs.length>1?`<div class="thumbs">${imgs.map((im,i)=>`<button type="button" aria-pressed="${i===0}" aria-label="${esc(t("room.photo")+im.alt)}"><img src="${esc(im.src)}" alt=""></button>`).join("")}</div>`:""}
      </div>
      <div>
        <div class="kind">${esc(r.kind)}</div>
        <h3>${esc(r.name)}</h3>
        <p class="desc">${esc(r.desc)}</p>
        <ul class="feat">${(r.feat||[]).map(f=>`<li>${esc(f)}</li>`).join("")}</ul>
        <div class="rates">${DATA.livePrices ? `
          <div style="grid-column:1/-1"><small>${esc(t("room.from",{u:unit}))}</small><b data-rate="${esc(r.id)}">${idr(r.rate)}</b></div>` : `
          <div><small>${esc(DATA.plans.daily.name)}, ${esc(unit)}</small><b>${idr(r.rate)}</b></div>
          <div><small>${esc(DATA.plans.weekly.name)}</small><b>${idr(r.rate*(1-DATA.plans.weekly.discount))}</b></div>
          <div><small>${esc(DATA.plans.monthly.name)}</small><b>${idr(r.rate*(1-DATA.plans.monthly.discount))}</b></div>`}
        </div>
        <button class="btn" type="button" data-room>${esc(t("room.book"))}</button>
      </div>`;
    const main = el.querySelector(".main img");
    el.querySelectorAll(".thumbs button").forEach((b,i) => b.addEventListener("click", () => {
      main.src = imgs[i].src; main.alt = imgs[i].alt;
      el.querySelectorAll(".thumbs button").forEach(x => x.setAttribute("aria-pressed", x===b));
    }));
    el.querySelector("[data-room]").addEventListener("click", () => { bRoom.value = r.id; onRoom(); go(); });
    list.appendChild(el);
  });
}

/* ---------- the house ---------- */
function renderHouse(){
  /* Any number of tiles: tile 1 is large, the rest fill rows of three.
     The last row is stretched so the grid never ends with a gap. */
  const n = DATA.house.length, rest = n > 2 ? (n - 2) % 3 : 0;
  const m = $("#mosaic");
  m.classList.toggle("solo", n === 1);
  m.innerHTML = DATA.house.map((tile,i) => {
    let c = "tile" + (i === 0 ? " t1" : "");
    if (rest === 1 && i === n-1) c += " w6";
    if (rest === 2 && i >= n-2) c += " w3";
    if (n % 2 === 0 && i === n-1 && i > 0) c += " m2";
    return `<figure class="${c}"><img src="${esc(tile.img)}" alt="${esc(tile.alt)}" loading="lazy"><figcaption>${esc(tile.title)}<small>${esc(tile.sub)}</small></figcaption></figure>`;
  }).join("");
}

/* ---------- activities board ---------- */
const todayIdx = (new Date().getDay()+6)%7;
let curDay = todayIdx;
const daysEl = $("#days"), sched = $("#sched");
function slotHTML(s){
  const price = s.price && s.tag !== "free" ? ` · ${esc(s.price)}` : "";
  return `<div class="slot"><time>${esc(s.t)}</time><div><b>${esc(s.n)}</b><span>${esc(s.d)}</span><br><span class="tag ${esc(s.tag)}">${esc(DATA.tags[s.tag]||"")}</span><span>${price}</span></div></div>`;
}
const byTime = a => a.slice().sort((x,y) => String(x.t).localeCompare(String(y.t)));
function showDay(i){
  curDay = i;
  const d = DATA.days[i], full = t("daysFull")[i];
  daysEl.querySelectorAll("button").forEach((b,j) => { b.setAttribute("aria-selected", j===i); b.tabIndex = j===i?0:-1; });
  $("#boardTitle").textContent = i===todayIdx ? t("board.today") : t("board.day",{d:full});
  sched.innerHTML = (d.items.length ? `<h4>${esc(t("board.specials",{d:full}))}</h4>${byTime(d.items).map(slotHTML).join("")}` : "")
    + (DATA.daily.length ? `<h4>${esc(t("board.every"))}</h4>${byTime(DATA.daily).map(slotHTML).join("")}` : "");
}
function renderBoard(){
  daysEl.innerHTML = "";
  DATA.days.forEach((d,i) => {
    const b = document.createElement("button");
    b.type = "button"; b.setAttribute("role","tab");
    b.innerHTML = esc(t("days")[i]) + (i===todayIdx ? `<span class="today">${esc(t("board.today.tag"))}</span>` : "");
    b.addEventListener("click", () => showDay(i));
    b.addEventListener("keydown", e => {
      if(e.key==="ArrowRight"||e.key==="ArrowLeft"){ const n=(i+(e.key==="ArrowRight"?1:6))%7; showDay(n); daysEl.children[n].focus(); }
    });
    daysEl.appendChild(b);
  });
  $("#legend").innerHTML = ["free","week","month"].map(k => `<span><span class="tag ${k}">${esc(DATA.tags[k])}</span></span>`).join("")
    + `<span>${esc(t("board.prices",{p:DATA.plans.daily.name}))}</span>`;
  showDay(curDay);
}

/* ---------- booking ---------- */
function renderRoomSelects(){
  [bRoom,qRoom].forEach(s => {
    const keep = s.value; s.innerHTML = "";
    DATA.rooms.forEach(r => s.add(new Option(r.name, r.id)));
    s.value = DATA.rooms.some(r => r.id===keep) ? keep : (DATA.rooms[0] && DATA.rooms[0].id);
  });
}
const room = () => DATA.rooms.find(r => r.id===bRoom.value) || DATA.rooms[0];
function setPlan(p){ const i=document.querySelector(`input[name="plan"][value="${p}"]`); if(i){ i.checked=true; onPlan(); } }
function onPlan(){
  const P = DATA.plans[currentPlan()], o = opts(P), keep = +bLen.value || o[0];
  bLen.innerHTML = "";
  o.forEach(n => bLen.add(new Option(`${n} ${n>1?P.unitPlural:P.unit}` + (P.nightsPer>1?` (${n*P.nightsPer} ${t("nights")})`:""), n)));
  bLen.value = o.includes(keep) ? keep : o[0];
  $("#lenLabel").textContent = P.nightsPer===1 ? t("f.nights") : P.unitPlural[0].toUpperCase()+P.unitPlural.slice(1);
  calc();
}
function onRoom(){
  const r = room(), keep = +bGuests.value || 1, max = Math.max(1, +r.max || 1);
  bGuests.innerHTML = "";
  for(let n=1;n<=max;n++) bGuests.add(new Option(r.perBed ? plural(n,"bed","beds") : plural(n,"guest","guests"), n));
  bGuests.value = Math.min(keep, max);
  $("#guestLabel").textContent = r.perBed ? t("f.beds") : t("f.guests");
  calc();
}
/* Harga langsung dari Beds24 untuk pilihan saat ini (diisi oleh checkAvailability). */
let live = null;
const stayKey = () => [room().id, currentPlan(), bDate.value, bLen.value, bGuests.value].join("|");
function quote(){
  const r = room(), P = DATA.plans[currentPlan()], nights = (+bLen.value||1)*P.nightsPer;
  const units = r.perBed ? +bGuests.value : 1;
  const start = bDate.value ? new Date(bDate.value+"T12:00:00") : null;
  const end = start ? new Date(start.getTime()+nights*864e5) : null;
  if(live && live.key === stayKey() && live.total > 0){
    // Harga dari Beds24: totalnya sudah final, termasuk diskon lama menginap yang diatur di Beds24.
    return {r,P,nights,units,base:live.total/nights,rate:live.total/nights,total:live.total,saved:0,start,end,live:true};
  }
  const base = r.rate*units, rate = base*(1-planDisc(P));
  return {r,P,nights,units,base,rate,total:rate*nights,saved:(base-rate)*nights,start,end,live:false};
}
function calc(){ paint(); checkAvailability(); }
function paint(){
  const q = quote(), W = DATA.plans.weekly;
  $("#sRoom").textContent = q.r.name + (q.r.perBed?` · ${plural(q.units,"bed","beds")}`:"");
  $("#sDates").textContent = q.start ? `${fmtDate(q.start)} – ${fmtDate(q.end)}` : t("s.pick");
  $("#sNights").textContent = q.nights;
  $("#sRate").textContent = idr(q.rate);
  $("#sDisc").textContent = DATA.livePrices ? t("s.included") : (q.P.discount ? `−${pct(q.P.discount)}% (${q.P.name})` : t("s.none"));
  $("#sTotal").textContent = idr(q.total);
  $("#sSave").textContent = DATA.livePrices ? (q.live ? t("s.live") : "")
    : (q.saved ? t("s.save",{x:idr(q.saved),p:q.P.name}) : t("s.unlock",{n:W.nightsPer,p:W.name}));
  $("#sPerks").innerHTML = [q.P.inherit, ...(q.P.perks||[])].filter(Boolean).map(p=>`<li>${esc(p)}</li>`).join("");
  $("#msg").textContent = "";
}

/* ---------- live availability from Beds24 ---------- */
let availState = "unknown", availTimer = null, availSeq = 0;
function setAvail(state, text){
  availState = state;
  const el = $("#sAvail");
  el.className = "avail " + state;
  el.textContent = text || "";
}
function checkAvailability(){
  clearTimeout(availTimer);
  if(!DATA.liveAvailability || !bDate.value || room().id === "0"){ setAvail("unknown", ""); return; }
  setAvail("checking", t("avail.checking"));
  const seq = ++availSeq, key = stayKey();
  availTimer = setTimeout(async () => {
    try {
      const q = new URLSearchParams({api:"availability", room:room().id, plan:currentPlan(), checkin:bDate.value, length:bLen.value, guests:bGuests.value});
      const res = await fetch("index.php?" + q, {cache:"no-store"});
      const out = await res.json();
      if(seq !== availSeq) return;               // a newer check is already running
      if(!out.ok || !out.checked){ setAvail("unknown", ""); return; }
      if(DATA.livePrices && out.total > 0){ live = {key, total: +out.total}; paint(); }
      if(out.available) setAvail("yes", t("avail.yes"));
      else setAvail("no", out.left > 0 ? t("avail.left",{n:out.left}) : t("avail.no"));
    } catch(e){ if(seq === availSeq) setAvail("unknown", ""); }
  }, 450);
}

/* ---------- tombol "Book": simpan booking (dan kirim ke Beds24) ---------- */
$("#bookBtn").addEventListener("click", async () => {
  const btn = $("#bookBtn"), msg = $("#msg");
  const say = (text, ok) => { msg.textContent = text; msg.classList.toggle("ok", !!ok); };
  const name = $("#bName").value.trim(), contact = $("#bContact").value.trim();
  const missing = [];
  if(!bDate.value) missing.push(t("miss.date"));
  if(!name) missing.push(t("miss.name"));
  if(!contact) missing.push(t("miss.contact"));
  if(missing.length){ say(t("msg.add",{x:missing.join(", ")})); return; }
  if(availState === "no"){ say(t("msg.unavail")); return; }

  btn.disabled = true; btn.textContent = t("btn.sending");
  say(t("msg.sending"), true);
  try {
    const res = await fetch("index.php?api=booking", {
      method: "POST", headers: {"Content-Type": "application/json"},
      body: JSON.stringify({
        room: bRoom.value, plan: currentPlan(),
        checkin: bDate.value, length: +bLen.value, guests: +bGuests.value,
        name, contact, note: $("#bNote").value.trim(),
        channel: contact.includes("@") ? "email" : "whatsapp",
        website: $("#bWebsite").value
      })
    });
    const out = await res.json();
    if(out.ok) say(t("msg.ok",{id:out.id}), true);
    else if(out.reason === "unavailable"){ setAvail("no", t("avail.no")); say(t("msg.unavail")); }
    else say(LANG === "en" && out.error ? out.error : t("msg.fail"));
  } catch(e){
    say(t("msg.net"));
  }
  btn.disabled = false; btn.textContent = t("s.book");
});

$("#seg").addEventListener("change", onPlan);
bRoom.addEventListener("change", onRoom);
[bDate,bLen,bGuests].forEach(i => i.addEventListener("change", calc));
$("#planGrid").addEventListener("click", e => { const a=e.target.closest("[data-plan]"); if(a) setPlan(a.dataset.plan); });
function go(){ document.getElementById("book").scrollIntoView(); }
$("#qGo").addEventListener("click",()=>{ bRoom.value=qRoom.value; bDate.value=qDate.value; onRoom(); setPlan(qPlan.value); go(); });

const tomorrow = new Date(); tomorrow.setDate(tomorrow.getDate()+1);
[bDate,qDate].forEach(i => { i.value = iso(tomorrow); i.min = iso(new Date()); });

/* ---------- menu layar penuh (HP) ---------- */
const menu = $("#menu"), menuOpen = $("#menuOpen");
function setMenu(open){
  if(open){ menu.hidden = false; requestAnimationFrame(() => menu.classList.add("open")); $("#menuClose").focus(); }
  else { menu.classList.remove("open"); setTimeout(() => { if(!menu.classList.contains("open")) menu.hidden = true; }, 250); }
  menuOpen.setAttribute("aria-expanded", open);
  document.body.classList.toggle("menu-on", open);
  if(!open) menuOpen.focus({preventScroll:true});
}
menuOpen.addEventListener("click", () => setMenu(true));
$("#menuClose").addEventListener("click", () => setMenu(false));
menu.addEventListener("click", e => { if(e.target.closest("a")) setMenu(false); });
document.addEventListener("keydown", e => { if(e.key === "Escape" && !menu.hidden) setMenu(false); });
matchMedia("(min-width:861px)").addEventListener("change", e => { if(e.matches && !menu.hidden) setMenu(false); });

/* Header melayang di HP: transparan di atas foto, solid setelah di-scroll */
const nav = $("#siteNav");
const onScroll = () => nav.classList.toggle("scrolled", scrollY > 40);
addEventListener("scroll", onScroll, {passive:true}); onScroll();

/* ---------- pilih bahasa ---------- */
document.addEventListener("click", e => {
  const b = e.target.closest("[data-lang]");
  if(!b || b.dataset.lang === LANG) return;
  LANG = b.dataset.lang;
  try { localStorage.setItem("csh_lang", LANG); } catch(err){}
  applyStaticText();
  loadContent();
});

/* Harga "From ..." di daftar kamar, diambil dari Beds24 (besok, 1 malam). */
async function loadRates(){
  if(!DATA.livePrices) return;
  try {
    const out = await (await fetch("index.php?api=rates", {cache:"no-store"})).json();
    Object.entries(out.rates || {}).forEach(([id, price]) => {
      const r = DATA.rooms.find(x => x.id === id);
      if(!r || !(price > 0)) return;
      r.rate = +price;
      const el = document.querySelector(`[data-rate="${id}"]`);
      if(el) el.textContent = idr(price);
    });
    paint();
  } catch(e){ /* tetap pakai harga cadangan dari website */ }
}

function renderAll(){
  renderSite(); renderPlans(); renderRooms(); renderHouse(); renderBoard(); renderRoomSelects(); onRoom(); onPlan();
}

let firstLoad = true;
async function loadContent(){
  const box = $("#siteMsg");
  if(firstLoad) box.textContent = t("loading");
  try {
    const res = await fetch("index.php?api=content&lang=" + LANG, {cache:"no-store"});
    const data = await res.json();
    if(!res.ok || data.error) throw new Error(data.error || res.status);
    DATA = data;
    if(!DATA.rooms.length) DATA.rooms = [{id:"0",kind:"",name:t("room.none"),rate:0,perBed:false,max:1,tall:false,desc:"",feat:[],imgs:[]}];
    renderAll();
    loadRates();
    box.hidden = true;
    if(firstLoad && location.hash){ const el=document.querySelector(location.hash); if(el) el.scrollIntoView(); }
    firstLoad = false;
  } catch(e){
    box.hidden = false;
    box.textContent = t("load.error");
    console.error(e);
  }
}
applyStaticText();
loadContent();
