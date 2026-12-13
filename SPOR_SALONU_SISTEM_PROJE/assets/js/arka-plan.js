/*
 * GymTrack hareketli arka plan (giriş ve kayıt sayfaları)
 *
 * 3 animasyon:  seritler (kayan motivasyon yazıları), pist (3D koşu tüneli), siluet (hareket izleri)
 * 4 renk:       lime, kizil, turkuaz, altin
 * Kullanıcının seçimi localStorage'da "gymtrack_arkaplan" anahtarıyla saklanır.
 *
 * Bu dosya <head> içinde yüklenir: kayıtlı rengi sayfa çizilmeden uygular,
 * canvas ve ayar panelini sayfa hazır olunca kendisi oluşturur.
 */
(function () {
    'use strict';

    var DEPO_ANAHTARI = 'gymtrack_arkaplan';

    var TEMALAR = {
        lime:    { ad: 'Lime',    hex: '#C8FF00', rgb: '200, 255, 0' },
        kizil:   { ad: 'Kızıl',   hex: '#FF2E54', rgb: '255, 46, 84' },
        turkuaz: { ad: 'Turkuaz', hex: '#00F0FF', rgb: '0, 240, 255' },
        altin:   { ad: 'Altın',   hex: '#FFB800', rgb: '255, 184, 0' }
    };

    var KONSEPTLER = {
        seritler: '1. Şeritler',
        pist:     '2. 3D Pist',
        siluet:   '3. Silüet İz'
    };

    var VARSAYILAN = { konsept: 'seritler', tema: 'lime', hiz: 1.0, yogunluk: 1.0 };

    // ------------------------------------------------------------------
    // Tercihler: localStorage'dan oku / yaz (bozuk ya da eksik veriye karşı korumalı)
    // ------------------------------------------------------------------
    function sinirla(deger, min, max, varsayilan) {
        var sayi = parseFloat(deger);
        if (isNaN(sayi)) return varsayilan;
        return Math.min(max, Math.max(min, sayi));
    }

    function tercihleriOku() {
        var kayit = {};
        try {
            kayit = JSON.parse(localStorage.getItem(DEPO_ANAHTARI)) || {};
        } catch (e) {
            kayit = {};
        }
        return {
            konsept:  KONSEPTLER.hasOwnProperty(kayit.konsept) ? kayit.konsept : VARSAYILAN.konsept,
            tema:     TEMALAR.hasOwnProperty(kayit.tema) ? kayit.tema : VARSAYILAN.tema,
            hiz:      sinirla(kayit.hiz, 0.3, 2.5, VARSAYILAN.hiz),
            yogunluk: sinirla(kayit.yogunluk, 0.5, 1.6, VARSAYILAN.yogunluk)
        };
    }

    function tercihleriKaydet() {
        try {
            localStorage.setItem(DEPO_ANAHTARI, JSON.stringify({
                konsept:  durum.konsept,
                tema:     durum.tema,
                hiz:      durum.hiz,
                yogunluk: durum.yogunluk
            }));
        } catch (e) {
            // Gizli sekme vb. durumlarda kaydedilemezse sessizce devam et
        }
    }

    var durum = tercihleriOku();
    durum.genislik = window.innerWidth;
    durum.yukseklik = window.innerHeight;
    durum.fare = { x: window.innerWidth / 2, y: window.innerHeight / 2 };

    var azHareket = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Sayfa kaydırıldıkça animasyon kısa süre hızlanır; anlikHiz = ayarlanan hız + kaydırma etkisi
    var kaydirmaEtkisi = 0;
    var anlikHiz = durum.hiz;

    // Kayıtlı rengi hemen uygula (sayfa önce varsayılan renkte görünüp sonra değişmesin)
    function temaUygula() {
        var t = TEMALAR[durum.tema];
        document.documentElement.style.setProperty('--vurgu', t.hex);
        document.documentElement.style.setProperty('--vurgu-rgb', t.rgb);
    }
    temaUygula();

    var canvas, ctx;

    // ==================================================================
    // 1) KİNETİK ŞERİTLER: -12° eğik kayan motivasyon yazıları
    // ==================================================================
    var SERITLER = [
        { metin: 'NO EXCUSES • PUSH HARDER • IRON & SWEAT • ',        yon: 1,  hiz: 68, dolu: true },
        { metin: 'STRENGTH • ENDURANCE • POWER • DISCIPLINE • ',      yon: -1, hiz: 52, dolu: false },
        { metin: 'TRAIN INSANE • PEAK PERFORMANCE • NEVER QUIT • ',   yon: 1,  hiz: 84, dolu: false },
        { metin: 'UNSTOPPABLE • GRIND • LIFT HEAVY • CARDIO BURN • ', yon: -1, hiz: 60, dolu: true },
        { metin: 'BEYOND LIMITS • GYMTRACK CLUB • PURE ENERGY • ',    yon: 1,  hiz: 74, dolu: false },
        { metin: 'FOCUS • MOMENTUM • VICTORY • DAILY GRIND • ',       yon: -1, hiz: 48, dolu: false }
    ];
    var seritKaymalari = SERITLER.map(function () { return Math.random() * 1000; });

    function seritleriCiz(dt, zaman) {
        var tema = TEMALAR[durum.tema];
        var w = durum.genislik;
        var h = durum.yukseklik;

        // Arkada süzülen enerji dalgaları
        for (var d = 0; d < 3; d++) {
            var dalgaY = h * (0.25 + d * 0.25) + Math.sin(zaman * 0.8 + d) * 35;
            var dalga = ctx.createLinearGradient(0, dalgaY - 80, w, dalgaY + 80);
            dalga.addColorStop(0, 'rgba(0,0,0,0)');
            dalga.addColorStop(0.5, 'rgba(' + tema.rgb + ', ' + (0.06 * durum.yogunluk) + ')');
            dalga.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = dalga;
            ctx.fillRect(0, dalgaY - 80, w, 160);
        }

        ctx.save();
        ctx.translate(w / 2, h / 2);
        ctx.rotate((-12 * Math.PI) / 180);

        var kosegen = Math.hypot(w, h) * 1.25;
        var satirSayisi = Math.max(4, Math.round(SERITLER.length * Math.min(1.25, durum.yogunluk)));
        var satirAraligi = Math.max(82, (kosegen * 0.78) / satirSayisi);
        var yaziBoyu = Math.round(satirAraligi * 0.68);

        ctx.font = 'italic 700 ' + yaziBoyu + 'px "Chakra Petch", sans-serif';
        ctx.textBaseline = 'middle';

        for (var i = 0; i < satirSayisi; i++) {
            var serit = SERITLER[i % SERITLER.length];
            var y = (i - (satirSayisi - 1) / 2) * satirAraligi;

            // Fare şeride yaklaştıkça şerit parlar ve hızlanır
            var ekranY = h / 2 + y;
            var yakinlik = Math.max(0, 1 - Math.abs(durum.fare.y - ekranY) / 160);

            var k = i % seritKaymalari.length;
            seritKaymalari[k] += serit.yon * serit.hiz * anlikHiz * (1 + yakinlik * 1.35) * dt;

            var ornekGenislik = ctx.measureText(serit.metin).width;
            var kayma = seritKaymalari[k] % ornekGenislik;
            if (kayma > 0) kayma -= ornekGenislik;

            ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + (0.07 + yakinlik * 0.18) + ')';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(-kosegen / 2, y - satirAraligi * 0.45);
            ctx.lineTo(kosegen / 2, y - satirAraligi * 0.45);
            ctx.stroke();

            for (var x = -kosegen / 2 + kayma; x < kosegen / 2 + ornekGenislik; x += ornekGenislik) {
                if (serit.dolu || yakinlik > 0.35) {
                    var opaklik = serit.dolu ? (0.11 + yakinlik * 0.28) : (yakinlik * 0.26);
                    ctx.fillStyle = 'rgba(' + tema.rgb + ', ' + opaklik + ')';
                    ctx.fillText(serit.metin, x, y);
                }
                ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + (0.16 + yakinlik * 0.55) + ')';
                ctx.lineWidth = 1.2 + yakinlik * 1.2;
                ctx.strokeText(serit.metin, x, y);
            }
        }
        ctx.restore();

        // Fare çevresinde yumuşak hale
        var hale = ctx.createRadialGradient(durum.fare.x, durum.fare.y, 10, durum.fare.x, durum.fare.y, 260);
        hale.addColorStop(0, 'rgba(' + tema.rgb + ', 0.14)');
        hale.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = hale;
        ctx.fillRect(0, 0, w, h);
    }

    // ==================================================================
    // 2) SONSUZ PİST: üstüne gelen neon koşu kapıları ve kulvarlar
    // ==================================================================
    var pistIlerleme = 0;

    function pistiCiz(dt, zaman) {
        var tema = TEMALAR[durum.tema];
        var w = durum.genislik;
        var h = durum.yukseklik;

        // Fare kaçış noktasını hafifçe kaydırır
        var nx = (durum.fare.x / w - 0.5) * 2;
        var ny = (durum.fare.y / h - 0.5) * 2;
        var kx = w * 0.5 + nx * (w * 0.14);
        var ky = h * 0.46 + ny * (h * 0.12);

        pistIlerleme = (pistIlerleme + dt * 0.55 * anlikHiz) % 1;

        var ufuk = ctx.createRadialGradient(kx, ky, 5, kx, ky, Math.max(w, h) * 0.55);
        ufuk.addColorStop(0, 'rgba(' + tema.rgb + ', 0.32)');
        ufuk.addColorStop(0.35, 'rgba(' + tema.rgb + ', 0.08)');
        ufuk.addColorStop(1, 'rgba(7, 8, 12, 0)');
        ctx.fillStyle = ufuk;
        ctx.fillRect(0, 0, w, h);

        // Kulvar çizgileri
        var kulvar = 7;
        for (var i = -kulvar; i <= kulvar; i++) {
            var oran = i / kulvar;
            ctx.beginPath();
            ctx.moveTo(kx + oran * 16, ky + 8);
            ctx.lineTo(kx + oran * w * 1.15, h + 20);
            ctx.strokeStyle = i === 0
                ? 'rgba(' + tema.rgb + ', 0.55)'
                : 'rgba(' + tema.rgb + ', ' + (0.14 + (1 - Math.abs(oran)) * 0.2) + ')';
            ctx.lineWidth = i === 0 ? 2.5 : 1.4;
            ctx.stroke();
        }

        // Yaklaşan köşesi kesik neon kapılar
        var kapiSayisi = Math.round(11 * durum.yogunluk);
        for (var g = 0; g < kapiSayisi; g++) {
            var z = (g / kapiSayisi + pistIlerleme) % 1;
            var p = Math.pow(z, 2.35);
            if (p < 0.015) continue;

            var kapiG = w * 1.35 * p;
            var kapiY = h * 1.15 * p;
            var x0 = kx - kapiG / 2;
            var y0 = ky - kapiY * 0.48;
            var opak = Math.sin(z * Math.PI) * 0.72;
            var kesik = 26 * p;

            ctx.save();
            ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + opak + ')';
            ctx.lineWidth = 1 + p * 3.5;
            ctx.shadowColor = tema.hex;
            ctx.shadowBlur = 14 * p;
            ctx.beginPath();
            ctx.moveTo(x0, y0 + kapiY);
            ctx.lineTo(x0, y0 + kesik);
            ctx.lineTo(x0 + kesik, y0);
            ctx.lineTo(x0 + kapiG - kesik, y0);
            ctx.lineTo(x0 + kapiG, y0 + kesik);
            ctx.lineTo(x0 + kapiG, y0 + kapiY);
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(x0, y0 + kapiY);
            ctx.lineTo(x0 + kapiG, y0 + kapiY);
            ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + (opak * 0.65) + ')';
            ctx.stroke();
            ctx.restore();
        }

        // Kenarlardan akan hız çizgileri
        var cizgiSayisi = Math.round(24 * durum.yogunluk);
        for (var s = 0; s < cizgiSayisi; s++) {
            var aci = (s / cizgiSayisi) * Math.PI * 2 + Math.sin(zaman * 0.2 + s) * 0.05;
            var faz = (zaman * 0.9 * durum.hiz + s * 0.37) % 1;
            var r1 = Math.pow(faz, 2) * Math.max(w, h) * 0.75;
            var r2 = r1 + 35 + faz * 110;
            ctx.beginPath();
            ctx.moveTo(kx + Math.cos(aci) * r1, ky + Math.sin(aci) * r1);
            ctx.lineTo(kx + Math.cos(aci) * r2, ky + Math.sin(aci) * r2);
            ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + ((1 - faz) * 0.38) + ')';
            ctx.lineWidth = 1 + faz * 2;
            ctx.stroke();
        }
    }

    // ==================================================================
    // 3) HAREKET İZLERİ: koşan, halter kaldıran, ip atlayan, boks yapan silüetler
    // ==================================================================
    function Sporcu(tur, sira, toplam) {
        this.tur = tur;      // 'kosucu' | 'halterci' | 'ipci' | 'boksor'
        this.sira = sira;
        this.toplam = toplam;
        this.sifirla(true);
    }

    Sporcu.prototype.sifirla = function (ilk) {
        var w = durum.genislik;
        var h = durum.yukseklik;
        this.olcek = 0.75 + (this.sira % 3) * 0.18;
        this.zeminY = h * (0.64 + (this.sira % 3) * 0.11);
        this.faz = Math.random() * Math.PI * 2;
        this.iz = [];
        this.halkalar = [];

        if (this.tur === 'kosucu') {
            this.x = ilk ? Math.random() * w : -120;
            this.vx = 150 + Math.random() * 90;
        } else {
            var bolme = w / Math.max(1, this.toplam);
            this.x = bolme * (this.sira + 0.5) + (Math.random() - 0.5) * 60;
            this.vx = 0;
        }
    };

    Sporcu.prototype.poz = function (t) {
        var o = this.olcek;
        var kalca = { x: this.x, y: this.zeminY - 58 * o };
        var omuz = { x: this.x + 6 * o, y: kalca.y - 44 * o };
        var bas = { x: omuz.x + 4 * o, y: omuz.y - 18 * o };
        var eller, ayaklar, dirsekler, dizler, ek = null;

        if (this.tur === 'kosucu') {
            kalca.y -= Math.abs(Math.sin(t * 2)) * 8 * o;
            omuz = { x: kalca.x + 14 * o, y: kalca.y - 42 * o };
            bas = { x: omuz.x + 8 * o, y: omuz.y - 17 * o };
            var s1 = Math.sin(t), s2 = Math.sin(t + Math.PI);
            dizler = [
                { x: kalca.x + s1 * 24 * o, y: kalca.y + 26 * o - Math.max(0, s1) * 10 },
                { x: kalca.x + s2 * 24 * o, y: kalca.y + 26 * o - Math.max(0, s2) * 10 }
            ];
            ayaklar = [
                { x: dizler[0].x + (s1 - 0.3) * 20 * o, y: this.zeminY - Math.max(0, -s1) * 18 * o },
                { x: dizler[1].x + (s2 - 0.3) * 20 * o, y: this.zeminY - Math.max(0, -s2) * 18 * o }
            ];
            dirsekler = [
                { x: omuz.x + s2 * 18 * o, y: omuz.y + 18 * o },
                { x: omuz.x + s1 * 18 * o, y: omuz.y + 18 * o }
            ];
            eller = [
                { x: dirsekler[0].x + 16 * o, y: dirsekler[0].y - 12 * o },
                { x: dirsekler[1].x + 16 * o, y: dirsekler[1].y - 12 * o }
            ];
        } else if (this.tur === 'halterci') {
            var kaldir = (Math.sin(t * 0.75) + 1) / 2; // 0: omuzda, 1: başın üstünde
            kalca.y += (1 - kaldir) * 10 * o;
            omuz = { x: kalca.x, y: kalca.y - 44 * o };
            bas = { x: omuz.x, y: omuz.y - 18 * o };
            dizler = [{ x: kalca.x - 16 * o, y: kalca.y + 28 * o }, { x: kalca.x + 16 * o, y: kalca.y + 28 * o }];
            ayaklar = [{ x: kalca.x - 20 * o, y: this.zeminY }, { x: kalca.x + 20 * o, y: this.zeminY }];
            var barY = omuz.y - (8 + kaldir * 44) * o;
            dirsekler = [
                { x: omuz.x - 24 * o, y: (omuz.y + barY) / 2 + 8 * o },
                { x: omuz.x + 24 * o, y: (omuz.y + barY) / 2 + 8 * o }
            ];
            eller = [{ x: omuz.x - 26 * o, y: barY }, { x: omuz.x + 26 * o, y: barY }];
            ek = { tur: 'halter', x: omuz.x, y: barY };
        } else if (this.tur === 'ipci') {
            var sicra = Math.max(0, Math.sin(t * 1.4)) * 24 * o;
            kalca.y -= sicra;
            omuz = { x: kalca.x, y: kalca.y - 44 * o };
            bas = { x: omuz.x, y: omuz.y - 18 * o };
            dizler = [{ x: kalca.x - 7 * o, y: kalca.y + 28 * o }, { x: kalca.x + 7 * o, y: kalca.y + 28 * o }];
            ayaklar = [{ x: kalca.x - 8 * o, y: this.zeminY - sicra }, { x: kalca.x + 8 * o, y: this.zeminY - sicra }];
            dirsekler = [{ x: omuz.x - 18 * o, y: omuz.y + 18 * o }, { x: omuz.x + 18 * o, y: omuz.y + 18 * o }];
            eller = [
                { x: dirsekler[0].x - 10 * o, y: dirsekler[0].y + 6 * o },
                { x: dirsekler[1].x + 10 * o, y: dirsekler[1].y + 6 * o }
            ];
            ek = { tur: 'ip', sol: eller[0], sag: eller[1], yayY: kalca.y + Math.cos(t * 1.4) * 68 * o, merkezX: kalca.x };
        } else {
            var yumruk = Math.sin(t * 1.6);
            kalca.x += Math.cos(t * 0.8) * 6 * o;
            omuz = { x: kalca.x + 5 * o, y: kalca.y - 44 * o };
            bas = { x: omuz.x + 4 * o, y: omuz.y - 18 * o };
            dizler = [{ x: kalca.x - 14 * o, y: kalca.y + 28 * o }, { x: kalca.x + 18 * o, y: kalca.y + 28 * o }];
            ayaklar = [{ x: kalca.x - 20 * o, y: this.zeminY }, { x: kalca.x + 24 * o, y: this.zeminY }];
            var jab = Math.max(0, yumruk) * 34 * o;
            var krose = Math.max(0, -yumruk) * 38 * o;
            dirsekler = [
                { x: omuz.x + 12 * o + jab * 0.5, y: omuz.y + 10 * o },
                { x: omuz.x - 6 * o + krose * 0.5, y: omuz.y + 12 * o }
            ];
            eller = [
                { x: omuz.x + 18 * o + jab, y: omuz.y - 2 * o },
                { x: omuz.x + 10 * o + krose, y: omuz.y + 2 * o }
            ];
        }

        return { bas: bas, basR: 11 * o, omuz: omuz, kalca: kalca, dirsekler: dirsekler, eller: eller, dizler: dizler, ayaklar: ayaklar, ek: ek };
    };

    Sporcu.prototype.guncelle = function (dt) {
        var onceki = this.faz;
        this.faz += dt * 4.8 * anlikHiz;

        if (this.tur === 'kosucu') {
            this.x += this.vx * anlikHiz * dt;
            if (this.x > durum.genislik + 140) this.sifirla(false);
        }

        // Yere basma anında zeminde halka
        if (Math.floor(onceki / Math.PI) !== Math.floor(this.faz / Math.PI)) {
            this.halkalar.push({ x: this.x, y: this.zeminY, r: 4, opak: 0.7 });
        }

        this.iz.push(this.poz(this.faz));
        var enFazla = Math.round(9 * durum.yogunluk);
        while (this.iz.length > enFazla) this.iz.shift();

        this.halkalar.forEach(function (hk) {
            hk.r += 55 * dt * anlikHiz;
            hk.opak -= 1.1 * dt;
        });
        this.halkalar = this.halkalar.filter(function (hk) { return hk.opak > 0; });
    };

    Sporcu.prototype.pozCiz = function (p, opak, ana, tema) {
        var o = this.olcek;
        ctx.save();
        ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + opak + ')';
        ctx.fillStyle = 'rgba(' + tema.rgb + ', ' + opak + ')';
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.lineWidth = (ana ? 5.5 : 3.2) * o;
        if (ana) {
            ctx.shadowColor = tema.hex;
            ctx.shadowBlur = 16;
        }

        ctx.beginPath();
        ctx.arc(p.bas.x, p.bas.y, p.basR, 0, Math.PI * 2);
        ctx.fill();

        ctx.beginPath();
        ctx.moveTo(p.omuz.x, p.omuz.y);
        ctx.lineTo(p.kalca.x, p.kalca.y);
        ctx.stroke();

        for (var i = 0; i < 2; i++) {
            ctx.beginPath();
            ctx.moveTo(p.omuz.x, p.omuz.y);
            ctx.lineTo(p.dirsekler[i].x, p.dirsekler[i].y);
            ctx.lineTo(p.eller[i].x, p.eller[i].y);
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(p.kalca.x, p.kalca.y);
            ctx.lineTo(p.dizler[i].x, p.dizler[i].y);
            ctx.lineTo(p.ayaklar[i].x, p.ayaklar[i].y);
            ctx.stroke();
        }

        if (p.ek && p.ek.tur === 'halter') {
            var bg = 54 * o;
            ctx.lineWidth = 3 * o;
            ctx.beginPath();
            ctx.moveTo(p.ek.x - bg, p.ek.y);
            ctx.lineTo(p.ek.x + bg, p.ek.y);
            ctx.stroke();
            ctx.fillRect(p.ek.x - bg + 4 * o, p.ek.y - 12 * o, 6 * o, 24 * o);
            ctx.fillRect(p.ek.x + bg - 10 * o, p.ek.y - 12 * o, 6 * o, 24 * o);
        } else if (p.ek && p.ek.tur === 'ip') {
            ctx.lineWidth = 1.8 * o;
            ctx.beginPath();
            ctx.moveTo(p.ek.sol.x, p.ek.sol.y);
            ctx.quadraticCurveTo(p.ek.merkezX, p.ek.yayY, p.ek.sag.x, p.ek.sag.y);
            ctx.stroke();
        }
        ctx.restore();
    };

    Sporcu.prototype.ciz = function (tema) {
        for (var i = 0; i < this.iz.length; i++) {
            var son = i === this.iz.length - 1;
            this.pozCiz(this.iz[i], son ? 0.85 : ((i + 1) / this.iz.length) * 0.24, son, tema);
        }
        this.halkalar.forEach(function (hk) {
            ctx.save();
            ctx.strokeStyle = 'rgba(' + tema.rgb + ', ' + hk.opak + ')';
            ctx.lineWidth = 1.8;
            ctx.beginPath();
            ctx.ellipse(hk.x, hk.y, hk.r, hk.r * 0.24, 0, 0, Math.PI * 2);
            ctx.stroke();
            ctx.restore();
        });
    };

    var sporcular = [];
    function sporculariHazirla() {
        var turler = ['kosucu', 'halterci', 'ipci', 'boksor', 'kosucu'];
        var adet = Math.max(3, Math.round(turler.length * durum.yogunluk));
        sporcular = [];
        for (var i = 0; i < adet; i++) {
            sporcular.push(new Sporcu(turler[i % turler.length], i, adet));
        }
    }

    function siluetleriCiz(dt, zaman) {
        var tema = TEMALAR[durum.tema];
        var w = durum.genislik;
        var h = durum.yukseklik;

        for (var i = 0; i < 4; i++) {
            var cizgiY = h * (0.64 + i * 0.11);
            var g = ctx.createLinearGradient(0, cizgiY, w, cizgiY);
            g.addColorStop(0, 'rgba(0,0,0,0)');
            g.addColorStop(0.5, 'rgba(' + tema.rgb + ', 0.22)');
            g.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.strokeStyle = g;
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(0, cizgiY);
            ctx.lineTo(w, cizgiY);
            ctx.stroke();
        }

        // Nabız çizgisi
        ctx.save();
        ctx.strokeStyle = 'rgba(' + tema.rgb + ', 0.12)';
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        for (var x = 0; x < w; x += 12) {
            var y = h * 0.32 + Math.sin(x * 0.015 - zaman * 3 * durum.hiz) * 18;
            if (x === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
        }
        ctx.stroke();
        ctx.restore();

        sporcular.forEach(function (s) {
            s.guncelle(dt);
            s.ciz(tema);
        });
    }

    // ==================================================================
    // Çizim döngüsü
    // ==================================================================
    var CIZICILER = { seritler: seritleriCiz, pist: pistiCiz, siluet: siluetleriCiz };
    var sonZaman = 0;

    function kare(dt, zaman) {
        ctx.clearRect(0, 0, durum.genislik, durum.yukseklik);
        CIZICILER[durum.konsept](dt, zaman);
    }

    function dongu(simdi) {
        var dt = Math.min((simdi - sonZaman) / 1000, 0.05);
        sonZaman = simdi;
        kaydirmaEtkisi *= 0.92;
        anlikHiz = durum.hiz + kaydirmaEtkisi;
        kare(dt, simdi / 1000);
        requestAnimationFrame(dongu);
    }

    // "Hareketi azalt" açıksa animasyon yerine tek bir sabit kare çizilir
    function sabitKareCiz() {
        if (durum.konsept === 'siluet') {
            // Silüetlerin izi oluşsun diye birkaç adım ilerlet
            for (var i = 0; i < 12; i++) sporcular.forEach(function (s) { s.guncelle(0.03); });
            ctx.clearRect(0, 0, durum.genislik, durum.yukseklik);
            var tema = TEMALAR[durum.tema];
            sporcular.forEach(function (s) { s.ciz(tema); });
            return;
        }
        kare(0.016, 1);
    }

    function boyutlandir() {
        var dpr = Math.min(window.devicePixelRatio || 1, 2);
        durum.genislik = window.innerWidth;
        durum.yukseklik = window.innerHeight;
        canvas.width = durum.genislik * dpr;
        canvas.height = durum.yukseklik * dpr;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        sporculariHazirla();
        if (azHareket) sabitKareCiz();
    }

    // ==================================================================
    // Sağ alttaki "Arka Plan" ayar paneli
    // ==================================================================
    function el(etiket, sinif, metin) {
        var e = document.createElement(etiket);
        if (sinif) e.className = sinif;
        if (metin) e.textContent = metin;
        return e;
    }

    function paneliOlustur() {
        var kutu = el('div', 'studyo');

        var dugme = el('button', 'studyo-ac cam', '◐ Arka Plan');
        dugme.type = 'button';
        dugme.setAttribute('aria-expanded', 'false');
        dugme.setAttribute('aria-controls', 'studyo-panel');

        var panel = el('div', 'studyo-panel cam');
        panel.id = 'studyo-panel';
        panel.hidden = true;

        // Animasyon seçimi
        panel.appendChild(el('div', 'studyo-etiket', 'Animasyon'));
        var konseptGrup = el('div', 'studyo-konseptler');
        Object.keys(KONSEPTLER).forEach(function (anahtar) {
            var b = el('button', 'konsept', KONSEPTLER[anahtar]);
            b.type = 'button';
            b.dataset.konsept = anahtar;
            b.addEventListener('click', function () {
                durum.konsept = anahtar;
                paneliGuncelle();
                tercihleriKaydet();
                if (azHareket) sabitKareCiz();
            });
            konseptGrup.appendChild(b);
        });
        panel.appendChild(konseptGrup);

        // Renk seçimi
        panel.appendChild(el('div', 'studyo-etiket', 'Renk'));
        var temaGrup = el('div', 'studyo-temalar');
        Object.keys(TEMALAR).forEach(function (anahtar) {
            var b = el('button', 'tema');
            b.type = 'button';
            b.dataset.tema = anahtar;
            var nokta = el('span', 'nokta');
            nokta.style.background = TEMALAR[anahtar].hex;
            b.appendChild(nokta);
            b.appendChild(document.createTextNode(TEMALAR[anahtar].ad));
            b.addEventListener('click', function () {
                durum.tema = anahtar;
                temaUygula();
                paneliGuncelle();
                tercihleriKaydet();
                if (azHareket) sabitKareCiz();
            });
            temaGrup.appendChild(b);
        });
        panel.appendChild(temaGrup);

        // Hız ve yoğunluk
        var kaydiricilar = el('div', 'studyo-kaydiricilar');
        function kaydirici(etiket, alan, min, max, bicim) {
            var sarmal = el('label', 'kaydirici');
            var ust = el('span', 'kaydirici-ust');
            var ad = el('span', '', etiket);
            var deger = el('strong', '', bicim(durum[alan]));
            ust.appendChild(ad);
            ust.appendChild(deger);
            var girdi = document.createElement('input');
            girdi.type = 'range';
            girdi.min = min;
            girdi.max = max;
            girdi.step = '0.1';
            girdi.value = durum[alan];
            girdi.addEventListener('input', function () {
                durum[alan] = parseFloat(girdi.value);
                deger.textContent = bicim(durum[alan]);
                if (alan === 'yogunluk') sporculariHazirla();
                if (azHareket) sabitKareCiz();
            });
            girdi.addEventListener('change', tercihleriKaydet);
            sarmal.appendChild(ust);
            sarmal.appendChild(girdi);
            return sarmal;
        }
        kaydiricilar.appendChild(kaydirici('Hız', 'hiz', 0.3, 2.5, function (v) { return v.toFixed(1) + 'x'; }));
        kaydiricilar.appendChild(kaydirici('Yoğunluk', 'yogunluk', 0.5, 1.6, function (v) { return '%' + Math.round(v * 100); }));
        panel.appendChild(kaydiricilar);

        dugme.addEventListener('click', function () {
            panel.hidden = !panel.hidden;
            dugme.setAttribute('aria-expanded', String(!panel.hidden));
        });

        kutu.appendChild(panel);
        kutu.appendChild(dugme);
        document.body.appendChild(kutu);
        paneliGuncelle();
    }

    function paneliGuncelle() {
        document.querySelectorAll('.studyo .konsept').forEach(function (b) {
            var secili = b.dataset.konsept === durum.konsept;
            b.classList.toggle('secili', secili);
            b.setAttribute('aria-pressed', String(secili));
        });
        document.querySelectorAll('.studyo .tema').forEach(function (b) {
            var secili = b.dataset.tema === durum.tema;
            b.classList.toggle('secili', secili);
            b.setAttribute('aria-pressed', String(secili));
        });
    }

    // ==================================================================
    // Başlat
    // ==================================================================
    function baslat() {
        canvas = document.createElement('canvas');
        canvas.className = 'arka-plan-canvas';
        canvas.setAttribute('aria-hidden', 'true');
        ctx = canvas.getContext('2d');

        var vinyet = el('div', 'arka-plan-vinyet');
        vinyet.setAttribute('aria-hidden', 'true');

        document.body.insertBefore(vinyet, document.body.firstChild);
        document.body.insertBefore(canvas, document.body.firstChild);

        window.addEventListener('resize', boyutlandir);

        var sonKaydirma = window.scrollY;
        window.addEventListener('scroll', function () {
            var fark = Math.abs(window.scrollY - sonKaydirma);
            sonKaydirma = window.scrollY;
            kaydirmaEtkisi = Math.min(2.2, kaydirmaEtkisi + fark * 0.015);
        }, { passive: true });
        window.addEventListener('mousemove', function (e) {
            durum.fare.x = e.clientX;
            durum.fare.y = e.clientY;
        });
        window.addEventListener('touchmove', function (e) {
            if (e.touches.length > 0) {
                durum.fare.x = e.touches[0].clientX;
                durum.fare.y = e.touches[0].clientY;
            }
        }, { passive: true });

        boyutlandir();
        paneliOlustur();

        if (!azHareket) {
            sonZaman = performance.now();
            requestAnimationFrame(dongu);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', baslat);
    } else {
        baslat();
    }
})();
