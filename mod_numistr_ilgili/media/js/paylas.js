/*!
 * mod_numistr_ilgili 1.7.0 — paylaş satırı (blog yazısı ve sikke sayfası).
 * - Cihazın paylaşım penceresi (Web Share) varsa "Paylaş" düğmesi görünür olur (telefonlarda).
 * - "Bağlantıyı kopyala" adresi panoya yazar.
 * - Ağ bağlantıları (WhatsApp, Facebook, X, Telegram, e-posta) düz bağlantıdır; betik onlara yalnız ölçüm ekler.
 * Harici betik ya da istek yoktur. Paylaşılan adres sayfanın canonical adresidir (yoksa sunucunun verdiği adres).
 */
(function (w, d) {
  'use strict';

  function adres(kutu) {
    var c = d.querySelector('link[rel="canonical"]');

    return (c && c.href) || kutu.getAttribute('data-nmi-url') || w.location.href;
  }

  // Ölçüm: GTM yalnız onay verildiyse yüklü; değilse dizi yalnız sayfada kalır.
  function olc(ag) {
    if (w.dataLayer && w.dataLayer.push) {
      w.dataLayer.push({ event: 'paylas', paylas_ag: ag });
    }
  }

  function kopyala(metin) {
    if (w.navigator.clipboard && w.navigator.clipboard.writeText) {
      return w.navigator.clipboard.writeText(metin);
    }

    // Pano arayüzü yoksa (eski tarayıcı, güvenli olmayan bağlam): geçici metin alanı
    return new Promise(function (tamam, hata) {
      var alan = d.createElement('textarea');
      var oldu = false;

      alan.value = metin;
      alan.setAttribute('readonly', '');
      alan.style.position = 'fixed';
      alan.style.opacity = '0';
      d.body.appendChild(alan);
      alan.select();

      try {
        oldu = d.execCommand('copy');
      } catch (e) {
        oldu = false;
      }

      d.body.removeChild(alan);

      if (oldu) {
        tamam();
      } else {
        hata();
      }
    });
  }

  function baslat() {
    var dugmeler = d.querySelectorAll('.nmi-paylas .nmi-paylas-cihaz');

    if (typeof w.navigator.share !== 'function') {
      return;
    }

    for (var i = 0; i < dugmeler.length; i++) {
      dugmeler[i].hidden = false;
    }
  }

  d.addEventListener('click', function (olay) {
    var hedef = olay.target && olay.target.closest
      ? olay.target.closest('.nmi-paylas-cihaz, .nmi-paylas-kopya, .nmi-paylas-ag')
      : null;
    var kutu = hedef ? hedef.closest('.nmi-paylas') : null;

    if (!kutu) {
      return;
    }

    // Ağ bağlantısı kendi açılır; yalnız ölçüm
    if (hedef.classList.contains('nmi-paylas-ag')) {
      olc(hedef.getAttribute('data-nmi-ag') || '');

      return;
    }

    olay.preventDefault();

    var url = adres(kutu);

    if (hedef.classList.contains('nmi-paylas-cihaz')) {
      // Ziyaretçi pencereyi kapatırsa (reddedilen söz) hiçbir şey yapılmaz
      w.navigator.share({ title: kutu.getAttribute('data-nmi-baslik') || d.title, url: url }).then(function () {
        olc('cihaz');
      }, function () {});

      return;
    }

    kopyala(url).then(function () {
      var durum = kutu.querySelector('.nmi-paylas-durum');

      if (durum) {
        durum.textContent = durum.getAttribute('data-nmi-tamam') || '';
        w.setTimeout(function () {
          durum.textContent = '';
        }, 4000);
      }

      olc('kopya');
    }, function () {});
  });

  if (d.readyState === 'loading') {
    d.addEventListener('DOMContentLoaded', baslat);
  } else {
    baslat();
  }
})(window, document);
