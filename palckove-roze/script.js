(function () {
    'use strict';

    var KLJUC = 'kosarica-palckove-roze';
    var V = window.VARIANTE || {};
    var kosarica = {};
    try { kosarica = JSON.parse(localStorage.getItem(KLJUC)) || {}; } catch (e) { kosarica = {}; }

    var izdelki = Array.prototype.slice.call(document.querySelectorAll('.izdelek'));
    var iskanje = document.getElementById('iskanje');
    var niRezultatov = document.getElementById('niRezultatov');
    var povezaveKat = document.querySelectorAll('[data-kat]');
    var navPovezave = document.querySelectorAll('nav a[data-kat]');
    var aktivnaKat = 'vse';

    var predal = document.getElementById('predal');
    var zastor = document.getElementById('zastor');
    var seznam = document.getElementById('seznamKosarice');
    var prazna = document.getElementById('praznaKosarica');
    var skupajEl = document.getElementById('skupaj');
    var stevec = document.getElementById('stevecKosarice');
    var sporocilo = document.getElementById('sporociloKosarice');
    var gumbBlagajna = document.getElementById('blagajna');
    var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';

    function evro(n) { return n.toFixed(2).replace('.', ',') + ' €'; }
    function shrani() { try { localStorage.setItem(KLJUC, JSON.stringify(kosarica)); } catch (e) {} }

    function izrisi() {
        seznam.innerHTML = '';
        var skupaj = 0, stevilo = 0;

        Object.keys(kosarica).forEach(function (id) {
            var p = V[id];
            if (!p) { delete kosarica[id]; return; }
            var kol = kosarica[id];
            skupaj += p.cena * kol;
            stevilo += kol;

            var li = document.createElement('li');
            li.innerHTML =
                '<span class="ime"></span>' +
                '<span class="cena">' + evro(p.cena * kol) + '</span>' +
                '<span class="kolicina">' +
                    '<button type="button" data-akcija="minus" data-id="' + id + '" aria-label="Manj">−</button>' +
                    '<span>' + kol + '</span>' +
                    '<button type="button" data-akcija="plus" data-id="' + id + '" aria-label="Več">+</button>' +
                '</span>' +
                '<button type="button" class="odstrani" data-akcija="odstrani" data-id="' + id + '">Odstrani</button>';
            li.querySelector('.ime').textContent = p.ime;
            seznam.appendChild(li);
        });

        stevec.textContent = stevilo;
        prazna.hidden = stevilo > 0;
        skupajEl.textContent = evro(skupaj);
        shrani();
    }

    function odpri() { predal.classList.add('odprt'); predal.setAttribute('aria-hidden', 'false'); zastor.hidden = false; }
    function zapri() { predal.classList.remove('odprt'); predal.setAttribute('aria-hidden', 'true'); zastor.hidden = true; }

    document.addEventListener('click', function (e) {
        var gumb = e.target.closest('button');
        if (!gumb) return;

        if (gumb.classList.contains('dodaj') && gumb.closest('.izdelek')) {
            var id = gumb.closest('.izdelek').querySelector('.varianta').value;
            kosarica[id] = (kosarica[id] || 0) + 1;
            izrisi();
            var staro = gumb.textContent;
            gumb.textContent = 'Dodano ✓';
            setTimeout(function () { gumb.textContent = staro; }, 900);
            return;
        }

        var akcija = gumb.dataset.akcija, kid = gumb.dataset.id;
        if (akcija === 'plus') { kosarica[kid]++; izrisi(); }
        if (akcija === 'minus') { kosarica[kid]--; if (kosarica[kid] <= 0) delete kosarica[kid]; izrisi(); }
        if (akcija === 'odstrani') { delete kosarica[kid]; izrisi(); }
    });

    document.getElementById('odpriKosarico').addEventListener('click', odpri);
    document.getElementById('zapriKosarico').addEventListener('click', zapri);
    zastor.addEventListener('click', zapri);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') zapri(); });
    document.getElementById('izprazni').addEventListener('click', function () { kosarica = {}; izrisi(); });

    function osvezi() {
        var q = iskanje.value.trim().toLowerCase();
        var vidni = 0;
        izdelki.forEach(function (el) {
            var imeOk = el.dataset.ime.toLowerCase().indexOf(q) !== -1;
            var katOk = aktivnaKat === 'vse' || el.dataset.kat.split(' ').indexOf(aktivnaKat) !== -1;
            el.hidden = !(imeOk && katOk);
            if (!el.hidden) vidni++;
        });
        niRezultatov.hidden = vidni > 0;
        navPovezave.forEach(function (a) { a.classList.toggle('aktiven', a.dataset.kat === aktivnaKat); });
    }

    iskanje.addEventListener('input', osvezi);
    document.getElementById('isciGumb').addEventListener('click', function () {
        osvezi();
        document.getElementById('izdelki').scrollIntoView({ behavior: 'smooth' });
    });
    iskanje.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') document.getElementById('isciGumb').click();
    });
    povezaveKat.forEach(function (a) {
        a.addEventListener('click', function () { aktivnaKat = a.dataset.kat; osvezi(); });
    });

    gumbBlagajna.addEventListener('click', function () {
        var items = Object.keys(kosarica).map(function (id) {
            return { variant_id: parseInt(id, 10), quantity: kosarica[id] };
        });
        if (!items.length) { sporocilo.textContent = 'Košarica je prazna.'; return; }

        gumbBlagajna.disabled = true;
        sporocilo.textContent = 'Pošiljam naročilo ...';

        fetch('api/checkout.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF': csrf },
            body: JSON.stringify({ items: items })
        })
        .then(function (r) {
            if (r.status === 401) { window.location.href = 'login.php'; return null; }
            return r.json().then(function (j) { return { ok: r.ok, data: j }; });
        })
        .then(function (res) {
            if (!res) return;
            if (res.ok) {
                kosarica = {};
                izrisi();
                sporocilo.textContent = 'Naročilo #' + res.data.order_id + ' oddano. Skupaj: ' + evro(Number(res.data.total));
            } else {
                sporocilo.textContent = res.data.napaka || 'Napaka pri oddaji naročila.';
            }
        })
        .catch(function () { sporocilo.textContent = 'Strežnik ni dosegljiv.'; })
        .then(function () { gumbBlagajna.disabled = false; });
    });

    osvezi();
    izrisi();
})();
