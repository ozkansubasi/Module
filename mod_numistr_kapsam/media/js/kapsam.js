/* mod_numistr_kapsam — kapsam sayfası (Anadolu sikkeleri matrisi).
 * Sunucu özeti HTML olarak basar; bu betik sekmeleri, grafikleri ve ipuçlarını ekler. Üye verisi (#nmk-veri-uye) varsa
 * süzgeçleri ve darphane ayrıntılı matrisi çizer. Hücre = [görselli, görselsiz, lisans / erişim engeli, RPC tahmini].
 * Saf çekirdek (hesap) node ile sınanır: node Module/tests/kapsam_js_test.js
 */
(function () {
  "use strict";

  // ---------- saf çekirdek ----------
  function toplam(a) { return a[0] + a[1] + a[2] + a[3]; }
  function katalog(a) { return a[0] + a[1] + a[2]; }
  function sifir() { return [0, 0, 0, 0]; }

  /** Oran metni: tr "%36", en "36%"; %10 altı ve %99–100 arası bir ondalık, aşağı yuvarlanır. Payda 0 ise "–". */
  function yuzdeYaz(a, b, dil) {
    if (!(b > 0)) return "–";
    var o = a / b, ince = (o > 0 && o < 0.1) || (o > 0.99 && o < 1);
    var v = ince ? Math.floor(1000 * o) / 10 : Math.round(100 * o);
    var s = (ince && Math.floor(v) !== v) ? v.toFixed(1).replace(".", dil === "en" ? "." : ",") : String(Math.round(v));
    return dil === "en" ? s + "%" : "%" + s;
  }

  function dizin(liste, k) { for (var i = 0; i < liste.length; i++) if (liste[i].k === k) return i; return -1; }

  /** Misafir görünümü: özetten bölge × dönem, dönem, kaynak ve genel toplamlar. */
  function ozetten(O) {
    var nP = O.donem.length, bol = [], don = [], top = sifir(), i, p, j;
    for (p = 0; p <= nP; p++) don.push(sifir());
    for (i = 0; i < O.bolge.length; i++) {
      bol.push(O.bolge[i].donem);
      for (p = 0; p <= nP; p++) for (j = 0; j < 4; j++) { var v = (O.bolge[i].donem[p] || sifir())[j]; don[p][j] += v; top[j] += v; }
    }
    return { bol: bol, don: don, top: top, kay: O.kaynak.map(function (k) { return k.sayi; }), uyari: false, dar: null, hucre: null };
  }

  /**
   * Üye görünümü: süzgece göre hücreleri hesaplar. f = {bolge, donem, huk, metal, kaynak} (−1 = hepsi).
   * RPC yalnız darphane toplamı olarak bilinir: Roma imparatorluk sütununa yazılır; hükümdar ya da metal süzgecinde
   * gösterilemez (uyari = true), başka dönem ya da başka kaynak seçiliyse görünmez.
   */
  function hesapla(U, O, f) {
    var nP = O.donem.length, romI = dizin(O.donem, "rom"), rpcI = dizin(O.kaynak, "rpc");
    var H = {}, kay = O.kaynak.map(sifir), D = U.darphane, i, r, a, anahtar;
    function al(k) { return H[k] || (H[k] = sifir()); }
    for (i = 0; i < U.kup.length; i++) {
      r = U.kup[i];                                   // [darphane, dönem, hükümdar, metal, kaynak, durum, sayı]
      if (f.bolge >= 0 && D[r[0]].b !== f.bolge) continue;
      if (f.donem >= 0 && r[1] !== f.donem) continue;
      if (f.huk >= 0 && r[2] !== f.huk) continue;
      if (f.metal >= 0 && r[3] !== f.metal) continue;
      if (f.kaynak >= 0 && r[4] !== f.kaynak) continue;
      al(r[0] * 16 + r[1])[r[5]] += r[6];
      kay[r[4]][r[5]] += r[6];
    }
    var rpcUygun = f.huk < 0 && f.metal < 0 && (f.kaynak < 0 || f.kaynak === rpcI) && (f.donem < 0 || f.donem === romI);
    if (rpcUygun) {
      for (i = 0; i < D.length; i++) {
        if (f.bolge >= 0 && D[i].b !== f.bolge) continue;
        var v = Math.max(0, D[i].rpc - D[i].romaK);
        if (v) { al(i * 16 + romI)[3] += v; kay[rpcI][3] += v; }
      }
    }
    var dar = D.map(sifir), bol = O.bolge.map(function () { var x = []; for (var p = 0; p <= nP; p++) x.push(sifir()); return x; });
    var don = [], top = sifir(), p, j;
    for (p = 0; p <= nP; p++) don.push(sifir());
    for (anahtar in H) {
      a = H[anahtar];
      var m = Math.floor(anahtar / 16), pp = anahtar % 16, b = D[m].b;
      for (j = 0; j < 4; j++) { dar[m][j] += a[j]; bol[b][pp][j] += a[j]; don[pp][j] += a[j]; top[j] += a[j]; }
    }
    return { hucre: H, dar: dar, bol: bol, don: don, top: top, kay: kay, uyari: !rpcUygun && (f.huk >= 0 || f.metal >= 0) };
  }

  /** Süzgece uyan darphaneler: [katalogda, toplam]. Süzgeç yoksa kapsamdaki bütün darphaneler sayılır. */
  function darphaneSay(U, S, f) {
    var suz = f.bolge >= 0 || f.donem >= 0 || f.huk >= 0 || f.metal >= 0 || f.kaynak >= 0, k = 0, n = 0;
    U.darphane.forEach(function (d, i) {
      if (f.bolge >= 0 && d.b !== f.bolge) return;
      var a = S.dar[i];
      if (suz && toplam(a) === 0) return;
      n++;
      if (suz ? katalog(a) > 0 : d.kat) k++;
    });
    return [k, n];
  }

  var cekirdek = { toplam: toplam, katalog: katalog, yuzdeYaz: yuzdeYaz, ozetten: ozetten, hesapla: hesapla, darphaneSay: darphaneSay };
  if (typeof module !== "undefined" && module.exports) { module.exports = cekirdek; return; }

  // ---------- sayfa ----------
  var KOK = document.getElementById("nmk");
  if (!KOK) return;
  function oku(id) { var e = document.getElementById(id); if (!e) return null; try { return JSON.parse(e.textContent); } catch (x) { return null; } }
  var O = oku("nmk-veri-ozet"), U = oku("nmk-veri-uye"), T = oku("nmk-veri-metin");
  if (!O || !T) return;
  var DIL = KOK.getAttribute("data-dil") === "en" ? "en" : "tr";
  var nf = new Intl.NumberFormat(DIL === "en" ? "en-GB" : "tr-TR");
  function N(x) { return nf.format(Math.round(x)); }
  function Y(a, b) { return yuzdeYaz(a, b, DIL); }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; }); }
  function el(id) { return document.getElementById(id); }
  var DURUM = ["k", "g", "r", "rb"], P = O.donem, F = { bolge: -1, donem: -1, huk: -1, metal: -1, kaynak: -1 }, ACIK = {}, S = null;

  function parcalar(a) { var o = []; for (var i = 0; i < 4; i++) if (a[i] > 0) o.push([DURUM[i], a[i]]); return o; }
  function ince(a) { return '<span class="nmk-ince">' + parcalar(a).map(function (p) { return '<i class="nmk-d-' + p[0] + '" style="flex:' + p[1] + ' 1 0"></i>'; }).join("") + "</span>"; }
  function hucreHtml(a, ad) {
    var t = a ? toplam(a) : 0;
    if (!t) return '<td class="nmk-bos">–</td>';
    return '<td data-h="' + a.slice(0, 4).join(",") + '" data-ad="' + esc(ad) + '" tabindex="0"><span class="nmk-hucre"><span>' + N(t) + "</span>" + ince(a) + "</span></td>";
  }

  function cizSayilar() {
    var t = S.top, kat = katalog(t), bil = toplam(t), ds = darphaneSay(U, S, F);
    var suz = F.bolge >= 0 || F.donem >= 0 || F.huk >= 0 || F.metal >= 0 || F.kaynak >= 0;
    function kutu(deger, ad, alt) { return '<div class="nmk-sayi"><b>' + deger + "</b><span>" + esc(ad) + "</span><em>" + esc(alt) + "</em></div>"; }
    el("nmk-sayilar").innerHTML = kutu(N(bil), T.bilinen_tip, t[3] ? T.bilinen_alt : T.bilinen_alt_acik) +
      kutu(N(kat), T.katalogda_tip, T.oran.replace("%s", Y(kat, bil))) + kutu(N(t[0]), T.gorselli_tip, T.oran.replace("%s", Y(t[0], bil))) +
      kutu(N(ds[0]) + " / " + N(ds[1]), T.darphane_kat, suz ? T.darphane_alt_suz : T.darphane_alt);
    var Pp = parcalar(t);
    el("nmk-yuksek").innerHTML = Pp.map(function (p) { return '<i class="nmk-d-' + p[0] + '" style="flex:' + p[1] + ' 1 0">' + (p[1] / bil > 0.07 ? Y(p[1], bil) : "") + "</i>"; }).join("");
    el("nmk-yuksek").setAttribute("aria-label", DURUM.map(function (k, i) { return T.d[k] + " " + N(t[i]); }).join(", "));
    el("nmk-aciklama").innerHTML = DURUM.map(function (k, i) { return '<span><i class="nmk-kutu nmk-d-' + k + '"></i>' + esc(T.d[k]) + " · <b>" + N(t[i]) + "</b></span>"; }).join("");
  }

  function cizMatris() {
    var suz = F.bolge >= 0 || F.donem >= 0 || F.huk >= 0 || F.metal >= 0 || F.kaynak >= 0;
    var h = "<thead><tr><th>" + esc(T.th_bolge_dar) + "</th>" + P.map(function (p) { return "<th>" + esc(p[DIL]) + "<small>" + esc(p["aralik_" + DIL]) + "</small></th>"; }).join("") +
      "<th>" + esc(T.th_toplam) + "</th><th>" + esc(T.th_katalogda) + "</th></tr></thead><tbody>";
    O.bolge.forEach(function (b, bi) {
      if (F.bolge >= 0 && F.bolge !== bi) return;
      var sat = S.bol[bi], tt = sifir();
      sat.forEach(function (a) { for (var j = 0; j < 4; j++) tt[j] += a[j]; });
      var dl = U.darphane.map(function (d, i) { return [d, i]; }).filter(function (x) { return x[0].b === bi; }), acik = !!ACIK[bi];
      h += '<tr class="nmk-bolge" data-acik="' + (acik ? 1 : 0) + '"><td><button type="button" data-b="' + bi + '" aria-expanded="' + acik + '">' + esc(b[DIL]) +
        ' <span class="nmk-yok">' + dl.length + " " + esc(T.darphane) + "</span></button></td>" +
        P.map(function (p, pi) { return hucreHtml(sat[pi], b[DIL] + " · " + p[DIL]); }).join("") + hucreHtml(tt, b[DIL] + " · " + T.th_toplam) + "<td>" + Y(katalog(tt), toplam(tt)) + "</td></tr>";
      if (!acik) return;
      dl.map(function (x) { return [x[0], x[1], S.dar[x[1]]]; }).sort(function (x, y) { return toplam(y[2]) - toplam(x[2]) || x[0].ad.localeCompare(y[0].ad, DIL); }).forEach(function (x) {
        var d = x[0], i = x[1], a = x[2];
        if (suz && !toplam(a)) return;
        h += '<tr class="nmk-darphane"><td>' + esc(d.ad) + (d.kat ? "" : ' <span class="nmk-yok">' + esc(T.kat_yok) + "</span>") + "</td>" +
          P.map(function (p, pi) { return hucreHtml(S.hucre[i * 16 + pi], d.ad + " · " + p[DIL]); }).join("") + hucreHtml(a, d.ad + " · " + T.th_toplam) + "<td>" + Y(katalog(a), toplam(a)) + "</td></tr>";
      });
    });
    h += '<tr class="nmk-bolge nmk-toplam"><td>' + esc(T.satir_toplam) + "</td>" + P.map(function (p, pi) { return hucreHtml(S.don[pi], T.satir_toplam + " · " + p[DIL]); }).join("") +
      hucreHtml(S.top, T.satir_toplam) + "<td>" + Y(katalog(S.top), toplam(S.top)) + "</td></tr></tbody>";
    el("nmk-matris").innerHTML = h;
  }

  function yiginli(hedef, satirlar, baslik) {          // satirlar: [ad, [k,g,r,rb]]
    var enb = Math.max.apply(null, [1].concat(satirlar.map(function (s) { return toplam(s[1]); })));
    var adim = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000, 10000, 20000, 50000].filter(function (x) { return enb / x <= 4; })[0] || 100000;
    var ust = Math.ceil(enb / adim) * adim, say = Math.round(ust / adim), h = '<div class="nmk-cubuklar">', i;
    satirlar.forEach(function (s) {
      var t = toplam(s[1]);
      h += '<span class="nmk-ad">' + esc(s[0]) + '</span><div class="nmk-iz" style="background-size:' + (100 * adim / ust) + '% 100%"><div class="nmk-yigin" style="width:' + (100 * t / ust) + '%" data-h="' + s[1].join(",") +
        '" data-ad="' + esc(s[0]) + '" tabindex="0">' + parcalar(s[1]).map(function (p) { return '<i class="nmk-d-' + p[0] + '" style="flex:' + p[1] + ' 1 0"></i>'; }).join("") + '</div></div><span class="nmk-deger">' + N(t) + "</span>";
    });
    h += '<div class="nmk-eksen">';
    for (i = 0; i <= say; i++) h += "<span>" + N(i * adim) + "</span>";
    el(hedef).innerHTML = h + "</div></div>";
    el(hedef + "-t").innerHTML = "<table><thead><tr><th>" + esc(baslik) + "</th>" + DURUM.map(function (k) { return "<th>" + esc(T.d[k]) + "</th>"; }).join("") + "<th>" + esc(T.th_toplam) + "</th></tr></thead><tbody>" +
      satirlar.map(function (s) { return "<tr><td>" + esc(s[0]) + "</td>" + s[1].map(function (n) { return "<td>" + N(n) + "</td>"; }).join("") + "<td>" + N(toplam(s[1])) + "</td></tr>"; }).join("") + "</tbody></table>";
  }

  function cizGrafik() {
    var bolge = O.bolge.map(function (b, i) { var t = sifir(); S.bol[i].forEach(function (a) { for (var j = 0; j < 4; j++) t[j] += a[j]; }); return [b[DIL], t]; })
      .filter(function (s) { return toplam(s[1]) > 0; }).sort(function (x, y) { return toplam(y[1]) - toplam(x[1]); });
    yiginli("nmk-g-bolge", bolge, T.th_bolge);
    yiginli("nmk-g-donem", P.map(function (p, i) { return [p[DIL], S.don[i]]; }), T.f_donem);
    yiginli("nmk-g-kaynak", O.kaynak.map(function (k, i) { return [k[DIL], S.kay[i]]; }).filter(function (s) { return toplam(s[1]) > 0; }), T.f_kaynak);
    var B = O.basamak, enb = Math.max.apply(null, B.map(function (b) { return b.tip; }));
    el("nmk-g-buyume").innerHTML = '<div class="nmk-sutunlar">' + B.map(function (b) {
      return '<div class="nmk-sutun" data-b="' + esc(b[DIL]) + "|" + b.tip + "|" + b.darphane + "|" + b.gorselli + '" tabindex="0"><b>' + N(b.tip) + '</b><i style="height:' + (100 * b.tip / enb) + '%"></i></div>';
    }).join("") + '</div><div class="nmk-sutun-ad">' + B.map(function (b) { return "<span>" + esc(b[DIL]) + "</span>"; }).join("") + "</div>";
    el("nmk-g-buyume-t").innerHTML = "<table><thead><tr><th>" + esc(T.basamak) + "</th><th>" + esc(T.tip) + "</th><th>" + esc(T.gorselli) + "</th><th>" + esc(T.darphane) + "</th></tr></thead><tbody>" +
      B.map(function (b) { return "<tr><td>" + esc(b[DIL]) + "</td><td>" + N(b.tip) + "</td><td>" + N(b.gorselli) + "</td><td>" + N(b.darphane) + "</td></tr>"; }).join("") + "</tbody></table>";
  }

  function ciz() {
    if (U) {
      S = hesapla(U, O, F);
      var u = el("nmk-uyari");
      u.hidden = !S.uyari;
      u.textContent = S.uyari ? T.uyari_rpc : "";
      cizSayilar();
      cizMatris();
    } else {
      S = ozetten(O);
    }
    cizGrafik();
  }

  // ---- sekmeler: betik çalışınca görünür; betiksiz sayfada tablo ve yöntem alt alta okunur
  var SEKME = ["tablo", "grafik", "yontem"];
  function sekme() {
    var s = location.hash.replace("#kapsam-", "");
    if (SEKME.indexOf(s) < 0) s = "tablo";
    Array.prototype.forEach.call(el("nmk-sekmeler").children, function (b) { b.setAttribute("aria-selected", b.getAttribute("data-s") === s ? "true" : "false"); });
    SEKME.forEach(function (x) { el("nmk-s-" + x).hidden = x !== s; });
  }
  el("nmk-sekmeler").hidden = false;
  el("nmk-sekmeler").addEventListener("click", function (e) { var b = e.target.closest("button"); if (b) { history.replaceState(null, "", "#kapsam-" + b.getAttribute("data-s")); sekme(); } });
  window.addEventListener("hashchange", sekme);

  // ---- süzgeçler (yalnız üye)
  if (U) {
    var secim = function (id, liste, tum) { el(id).innerHTML = '<option value="-1">' + esc(tum) + "</option>" + liste.map(function (x) { return '<option value="' + x[0] + '">' + esc(x[1]) + "</option>"; }).join(""); };
    secim("nmk-f-bolge", O.bolge.map(function (b, i) { return [i, b[DIL]]; }), T.tum_bolge);
    secim("nmk-f-donem", P.map(function (d, i) { return [i, d[DIL] + " (" + d["aralik_" + DIL] + ")"]; }), T.tum_donem);
    secim("nmk-f-huk", U.hukumdar.map(function (x, i) { return [i, (i === 0 ? T.huksuz : (x[DIL] || x.en)) + " · " + N(x.n)]; }), T.tum_huk);
    secim("nmk-f-metal", T.metal.map(function (m, i) { return [i, m]; }), T.tum_metal);
    secim("nmk-f-kaynak", O.kaynak.map(function (k, i) { return [i, k[DIL]]; }), T.tum_kaynak);
    [["nmk-f-bolge", "bolge"], ["nmk-f-donem", "donem"], ["nmk-f-huk", "huk"], ["nmk-f-metal", "metal"], ["nmk-f-kaynak", "kaynak"]].forEach(function (x) {
      el(x[0]).addEventListener("change", function (e) { F[x[1]] = +e.target.value; if (x[1] === "bolge" && F.bolge >= 0) ACIK[F.bolge] = 1; ciz(); });
    });
    el("nmk-temizle").addEventListener("click", function () {
      for (var k in F) F[k] = -1;
      Array.prototype.forEach.call(el("nmk-suzgec").querySelectorAll("select"), function (s) { s.value = "-1"; });
      ciz();
    });
    el("nmk-ac").addEventListener("click", function () { O.bolge.forEach(function (_, i) { ACIK[i] = 1; }); cizMatris(); });
    el("nmk-kapat").addEventListener("click", function () { ACIK = {}; cizMatris(); });
    el("nmk-matris").addEventListener("click", function (e) {
      var b = e.target.closest("tr.nmk-bolge button");
      if (!b) return;
      var i = +b.getAttribute("data-b");
      if (ACIK[i]) delete ACIK[i]; else ACIK[i] = 1;
      cizMatris();
    });
  }
  KOK.addEventListener("click", function (e) {
    var b = e.target.closest("[data-tablo]");
    if (!b) return;
    var t = el(b.getAttribute("data-tablo") + "-t");
    t.hidden = !t.hidden;
    b.textContent = t.hidden ? T.tablo_goster : T.tablo_gizle;
  });

  // ---- ipucu: fare ve klavye odağı aynı içeriği gösterir (değerler tabloda da okunur)
  var kutu = el("nmk-ipucu");
  function satir(ad, deger) { var d = document.createElement("div"), a = document.createElement("span"), b = document.createElement("span"); a.textContent = ad; b.textContent = deger; d.appendChild(a); d.appendChild(b); kutu.appendChild(d); }
  function goster(e2, x, y) {
    kutu.textContent = "";
    var b = document.createElement("b");
    if (e2.getAttribute("data-b")) {
      var v = e2.getAttribute("data-b").split("|");
      b.textContent = v[0]; kutu.appendChild(b);
      satir(T.tip, N(+v[1])); satir(T.gorselli, N(+v[3])); satir(T.darphane, N(+v[2]));
    } else {
      var a = e2.getAttribute("data-h").split(",").map(Number);
      b.textContent = e2.getAttribute("data-ad") || ""; kutu.appendChild(b);
      DURUM.forEach(function (k, i) { satir(T.d[k].split(" (")[0], N(a[i])); });
      satir(T.pay, Y(katalog(a), toplam(a)));
    }
    kutu.hidden = false;
    var r = kutu.getBoundingClientRect();
    kutu.style.left = Math.max(8, Math.min(x + 14, window.innerWidth - r.width - 8)) + "px";
    kutu.style.top = Math.max(8, (y + r.height + 24 > window.innerHeight ? y - r.height - 12 : y + 16)) + "px";
  }
  function hedef(e) { return e.target.closest ? e.target.closest(".nmk [data-h], .nmk .nmk-sutun[data-b]") : null; }
  document.addEventListener("pointermove", function (e) { var h = hedef(e); if (h) goster(h, e.clientX, e.clientY); else kutu.hidden = true; });
  document.addEventListener("focusin", function (e) { var h = hedef(e); if (h) { var r = h.getBoundingClientRect(); goster(h, r.left + r.width / 2, r.bottom); } });
  document.addEventListener("focusout", function () { kutu.hidden = true; });
  document.addEventListener("scroll", function () { kutu.hidden = true; }, true);

  KOK.classList.add("nmk-js");
  sekme();
  ciz();
})();
