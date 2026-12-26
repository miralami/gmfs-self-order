/*
 * JavaScript kecil tanpa kerangka kerja. Semua halaman tetap jalan tanpa berkas ini:
 * formulirnya formulir biasa, dan server selalu menghitung ulang harga dan stok.
 *
 * 1. Satu ketukan, satu kiriman, untuk formulir biasa.
 * 2. Formulir bertanda data-live (keranjang) dikirim di belakang layar, lalu hanya
 *    bagian bertanda data-live-region yang diganti, jadi layar tidak berkedip.
 * 3. Halaman bertanda data-refresh memperbarui isinya sendiri dengan cara yang sama.
 * 4. Gerak: isi yang tetap bergeser ke tempat barunya, yang baru muncul halus, dan
 *    angka berjalan ke nilai barunya. Aturannya di docs/DESAIN-ANTARMUKA.md.
 * 5. Pencarian menu sambil mengetik (data-cari).
 * 6. Layar bersama kembali ke awal bila ditinggal (data-idle).
 * 7. Bunyi saat ada pesanan baru di kasir dan gerai (data-bunyi).
 */
(function () {
    'use strict';

    function parse(html) {
        return new DOMParser().parseFromString(html, 'text/html');
    }

    /* --- Gerak --- */

    var EASE = 'cubic-bezier(.16, 1, .3, 1)';
    var calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    function rupiah(amount) {
        return 'Rp ' + String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function amount(text) {
        return Number(text.replace(/\D/g, ''));
    }

    // Catat letak, angka, dan jumlah sebelum isi diganti.
    function measure(root) {
        var paper = root.querySelector('.bon-kertas');
        var before = { boxes: {}, texts: {}, paper: paper ? paper.offsetHeight : 0, stamped: Boolean(root.querySelector('[data-stamp]')) };
        root.querySelectorAll('[data-key]').forEach(function (element) {
            var box = element.getBoundingClientRect();
            if (box.height > 0) {
                before.boxes[element.dataset.key] = box;
            }
        });
        root.querySelectorAll('[data-count], [data-pop]').forEach(function (element) {
            before.texts[(element.dataset.count || '#' + element.dataset.pop)] = element.textContent;
        });
        return before;
    }

    function count(element, from, to) {
        var start = null;
        var step = function (now) {
            start = start === null ? now : start;
            var progress = Math.min((now - start) / 320, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            element.textContent = rupiah(progress === 1 ? to : Math.round((from + (to - from) * eased) / 100) * 100);
            if (progress < 1 && element.isConnected) {
                window.requestAnimationFrame(step);
            }
        };
        window.requestAnimationFrame(step);
    }

    function animateFrom(root, before) {
        if (!root.animate || document.hidden) {
            return;
        }

        // Momen lunas: cap turun ke bon, lalu bon terpisah menjadi satu lembar per gerai.
        var stamp = root.querySelector('[data-stamp]');
        var paid = Boolean(stamp) && !before.stamped;
        var order = 0;
        var shifts = new Map();
        root.querySelectorAll('[data-key]').forEach(function (element) {
            var box = element.getBoundingClientRect();
            if (box.height === 0) {
                return;
            }

            var old = before.boxes[element.dataset.key];
            if (!old) {
                element.animate(calm.matches
                    ? [{ opacity: 0 }, { opacity: 1 }]
                    : [{ opacity: 0, transform: 'translateY(10px)' }, { opacity: 1, transform: 'none' }],
                { duration: 240, easing: EASE });
                return;
            }

            // Pergeseran induk sudah menggerakkan anaknya, jadi dikurangkan dulu.
            var parent = element.parentElement.closest('[data-key]');
            var moved = shifts.get(parent) || { x: 0, y: 0 };
            var x = old.left - box.left;
            var y = old.top - box.top;
            if (paid && element.matches('.bon')) {
                x = 0; // tepi lembar baru sejajar dengan tepi bon lamanya
            }
            shifts.set(element, { x: x, y: y });
            x -= moved.x;
            y -= moved.y;
            if (!calm.matches && (Math.abs(x) > 1 || Math.abs(y) > 1)) {
                element.animate([{ transform: 'translate(' + x + 'px, ' + y + 'px)' }, { transform: 'none' }], {
                    duration: paid ? 480 : 280,
                    delay: paid ? 120 + Math.min(order++, 5) * 50 : 0,
                    fill: 'backwards',
                    easing: EASE,
                });
            }
        });

        if (calm.matches) {
            return;
        }

        root.querySelectorAll('[data-count]').forEach(function (element) {
            var old = before.texts[element.dataset.count];
            if (old !== undefined && old !== element.textContent) {
                count(element, amount(old), amount(element.textContent));
            }
        });
        var changed = null;
        root.querySelectorAll('[data-pop]').forEach(function (element) {
            if (before.texts['#' + element.dataset.pop] !== element.textContent) {
                changed = element.closest('.cart-line') || changed;
                element.animate([{ transform: 'scale(1.3)' }, { transform: 'none' }], { duration: 240, easing: EASE });
            }
        });

        // Bon panjang: gulir ke baris yang baru berubah kalau belum terlihat.
        var list = root.querySelector('.bon-isi');
        if (list && changed) {
            var line = changed.getBoundingClientRect();
            var view = list.getBoundingClientRect();
            if (line.bottom > view.bottom + 12 || line.top < view.top) {
                list.scrollBy({ top: line.bottom > view.bottom ? line.bottom - view.bottom + 16 : line.top - view.top - 48, behavior: 'smooth' });
            }
        }

        // Kertas bon memanjang atau memendek; total di bawahnya ikut terbawa.
        var paper = root.querySelector('.bon-kertas');
        if (paper && !paid && before.paper > 0 && paper.offsetHeight > 0 && paper.offsetHeight !== before.paper) {
            paper.animate([
                { height: before.paper + 'px', overflow: 'hidden' },
                { height: paper.offsetHeight + 'px', overflow: 'hidden' },
            ], { duration: 280, easing: EASE });
            if (list) {
                // Tanpa bilah gulir selama kertasnya bergerak.
                list.animate([{ overflow: 'hidden' }, { overflow: 'hidden' }], { duration: 300 });
            }
        }

        if (paid) {
            stamp.animate([
                { opacity: 0, transform: 'rotate(-4deg) scale(1.5)' },
                { opacity: 1, transform: 'rotate(-4deg) scale(1)' },
            ], { duration: 480, easing: EASE });
        }
    }

    // Ganti isi elemen hanya kalau berbeda, dan kembalikan fokus serta guliran di dalamnya.
    function swap(target, source) {
        if (target.innerHTML === source.innerHTML) {
            return;
        }

        var buttons = 'a, button, input, select, textarea';
        var active = target.contains(document.activeElement)
            ? Array.prototype.indexOf.call(target.querySelectorAll(buttons), document.activeElement)
            : -1;
        var before = measure(target);
        var list = target.querySelector('.bon-isi');
        var scrolled = list ? list.scrollTop : 0;
        var opened = Array.prototype.map.call(target.querySelectorAll('details[open][id]'), function (details) { return details.id; });

        target.innerHTML = source.innerHTML;

        // Rincian yang sedang dibuka tetap terbuka.
        opened.forEach(function (id) {
            var details = document.getElementById(id);
            if (details) {
                details.open = true;
            }
        });

        list = target.querySelector('.bon-isi');
        if (list) {
            list.scrollTop = scrolled;
        }
        if (active >= 0) {
            var next = target.querySelectorAll(buttons)[active];
            if (next) {
                next.focus({ preventScroll: true });
            }
        }
        animateFrom(target, before);
    }

    function samePage(url) {
        return new URL(url, window.location.href).pathname === window.location.pathname;
    }

    /* --- Keranjang tanpa muat ulang --- */

    var queue = [];
    var sending = false;

    function applyRegions(page) {
        document.querySelectorAll('[data-live-region]').forEach(function (region) {
            var fresh = page.querySelector('[data-live-region="' + region.dataset.liveRegion + '"]');
            if (fresh) {
                swap(region, fresh);
            }
        });
        document.body.classList.toggle('has-cart-bar', page.body.classList.contains('has-cart-bar'));
        document.dispatchEvent(new Event('daftar-berubah'));
    }

    // Ketukan cepat diantrekan. Formulirnya dicari lagi setelah tiap jawaban, karena
    // jumlah di dalamnya sudah berubah.
    function sendNext() {
        if (sending || queue.length === 0) {
            return;
        }

        var form = document.querySelector('form[data-live="' + queue.shift() + '"]');
        if (!form) {
            sendNext();
            return;
        }

        sending = true;
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error(String(response.status));
                }
                if (!samePage(response.url)) {
                    window.location.assign(response.url);
                    return null;
                }
                return response.text();
            })
            .then(function (html) {
                if (html !== null) {
                    applyRegions(parse(html));
                }
                sending = false;
                sendNext();
            })
            .catch(function () {
                // Jaringan putus atau sesi habis: tampilkan keadaan sebenarnya dari server.
                window.location.reload();
            });
    }

    // Pertanyaan sebelum tindakan yang tidak bisa ditarik: kotak milik aplikasi sendiri,
    // supaya tombolnya besar dan menyebut tindakannya, bukan hanya "OK".
    function ask(question, yes, then) {
        var box = document.createElement('dialog');
        if (!box.showModal) {
            if (window.confirm(question)) { then(); }
            return;
        }
        var text = document.createElement('p');
        var ok = document.createElement('button');
        var no = document.createElement('button');
        box.className = 'masih';
        text.className = 'masih-tanya';
        text.textContent = question;
        ok.className = 'btn btn-block btn-xl';
        ok.type = no.type = 'button';
        ok.textContent = yes;
        no.className = 'btn btn-ghost btn-block btn-xl mt';
        no.textContent = 'Batal';
        box.append(text, ok, no);
        document.body.append(box);
        no.addEventListener('click', function () { box.close(); });
        ok.addEventListener('click', function () { box.close(); then(); });
        box.addEventListener('close', function () { box.remove(); });
        box.showModal();
        no.focus();
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;

        // Halaman sudah menahan formulirnya sendiri (mis. cara bayar belum dipilih).
        if (event.defaultPrevented) {
            return;
        }

        // Hitung ulang stok: sebutkan angka lama dan barunya sebelum disimpan.
        var question = form.dataset.confirm;
        if (form.dataset.stok && form.elements.reason.value === 'koreksi') {
            question = 'Ubah stok ' + form.dataset.nama + ' dari ' + form.dataset.stok + ' menjadi ' + form.elements.amount.value + ' ' + form.dataset.satuan + '?';
        }
        // Kotak centang yang dimatikan dan punya akibat besar, mis. gerai aktif.
        form.querySelectorAll('[data-confirm-off]').forEach(function (box) {
            if (box.defaultChecked && !box.checked) {
                question = box.dataset.confirmOff;
            }
        });
        if (question && !form.dataset.disetujui) {
            event.preventDefault();
            ask(question, form.dataset.confirmOk || 'Ya, lanjutkan', function () {
                form.dataset.disetujui = 'ya';
                form.requestSubmit(event.submitter || undefined);
                delete form.dataset.disetujui;
            });
            return;
        }

        if (form.dataset.live && window.fetch && window.DOMParser) {
            event.preventDefault();
            queue.push(form.dataset.live);
            sendNext();
            return;
        }

        if (form.method === 'post') {
            // Ditunda sesaat, supaya nilai tombol yang ditekan (mis. cara bayar) ikut terkirim.
            window.setTimeout(function () {
                form.querySelectorAll('button[type=submit]').forEach(function (button) {
                    button.disabled = true;
                });
            }, 0);
        }
    });

    /* --- Lembar gerai dan pesanan, dan lompat ke gerai --- */

    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[href^="#"]');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        var target = document.getElementById(link.hash.slice(1));
        if (!target) {
            return;
        }

        var opened = document.querySelector('.gerai-list:target, .order-panel:target');
        var sheet = function (element) {
            return element && window.getComputedStyle(element).position === 'fixed';
        };
        var opens = target.matches('.gerai-list, .order-panel') && window.getComputedStyle(target).display === 'none';

        if ((sheet(opened) || opens) && document.startViewTransition) {
            event.preventDefault();
            document.documentElement.classList.add('geser-lembar');
            document.startViewTransition(function () {
                window.location.hash = link.hash;
            }).finished.finally(function () {
                document.documentElement.classList.remove('geser-lembar');
            });
        } else if (target.matches('.tenant') && !calm.matches) {
            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth' });
        }
    });

    // Tombol Kembali memunculkan halaman lama dari cache: ambil keadaan terbaru tanpa
    // memuat ulang, supaya letak gulirannya tetap.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) {
            return;
        }
        document.querySelectorAll('button[type=submit]').forEach(function (button) {
            button.disabled = false;
        });
        fetch(window.location.href, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok || !samePage(response.url)) {
                    window.location.replace(response.url);
                    return null;
                }
                return response.text();
            })
            .then(function (html) {
                if (html !== null) {
                    applyRegions(parse(html));
                }
            })
            .catch(function () { window.location.reload(); });
    });

    /* --- Pencarian menu --- */

    // Menyaring ubin yang sudah ada di halaman. Nama gerai yang cocok menampilkan semua menunya.
    var search = document.querySelector('[data-cari]');
    if (search) {
        var field = search.querySelector('input');
        var filter = function () {
            var word = field.value.trim().toLowerCase();
            var any = false;
            document.querySelectorAll('.tenant').forEach(function (section) {
                var whole = section.dataset.nama.toLowerCase().indexOf(word) >= 0;
                var some = false;
                section.querySelectorAll('.tile').forEach(function (tile) {
                    var show = whole || tile.dataset.nama.toLowerCase().indexOf(word) >= 0;
                    tile.hidden = !show;
                    some = some || show;
                });
                section.hidden = !some;
                any = any || some;
            });
            document.body.classList.toggle('mencari', word !== '');
            document.querySelector('[data-cari-kosong]').hidden = any || !document.querySelector('.tenant');
            document.dispatchEvent(new Event('daftar-berubah'));
        };
        // Hasil dari server (?cari=) sudah tersaring; menghapus katanya perlu daftar lengkap.
        var filtered = field.defaultValue !== '';
        field.addEventListener('input', function () {
            if (!filtered) {
                filter();
            }
        });
        search.addEventListener('submit', function (event) {
            if (!filtered) {
                event.preventDefault();
                filter();
                field.blur();
            }
        });
    }

    /* --- Layar bersama --- */

    var idleSeconds = Number(document.body.dataset.idle || 0);
    var dialog = document.querySelector('dialog.masih');
    if (idleSeconds > 0 && dialog && dialog.showModal && window.matchMedia('(min-width: 700px)').matches) {
        var touched = Date.now();
        var left = dialog.querySelector('[data-idle-sisa]');
        var touch = function () {
            if (!dialog.open) {
                touched = Date.now();
            }
        };
        ['pointerdown', 'keydown', 'scroll', 'input'].forEach(function (name) {
            window.addEventListener(name, touch, { passive: true, capture: true });
        });
        dialog.addEventListener('close', function () { touched = Date.now(); });
        dialog.querySelector('[data-idle-lanjut]').addEventListener('click', function () { dialog.close(); });
        window.setInterval(function () {
            var quiet = (Date.now() - touched) / 1000;
            if (quiet >= idleSeconds && !dialog.open) {
                dialog.showModal();
            }
            if (dialog.open) {
                var rest = Math.ceil(idleSeconds + 20 - quiet);
                left.textContent = Math.max(rest, 0);
                if (rest <= 0) {
                    dialog.querySelector('[data-idle-selesai]').submit();
                }
            }
        }, 1000);
    }

    /* --- Pesanan baru --- */

    // Peramban hanya mengizinkan bunyi setelah halaman diketuk, jadi tombolnya yang menyalakan.
    var bell = document.querySelector('[data-bunyi]');
    var audio = null;

    function wantsSound() {
        try { return window.localStorage.getItem('gmfs-bunyi') === 'ya'; } catch (error) { return false; }
    }

    function beep() {
        if (!audio || !wantsSound()) {
            return;
        }
        [0, 0.22].forEach(function (delay) {
            var tone = audio.createOscillator();
            var volume = audio.createGain();
            tone.frequency.value = delay ? 1175 : 880;
            volume.gain.setValueAtTime(0.0001, audio.currentTime + delay);
            volume.gain.exponentialRampToValueAtTime(0.4, audio.currentTime + delay + 0.02);
            volume.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + delay + 0.2);
            tone.connect(volume).connect(audio.destination);
            tone.start(audio.currentTime + delay);
            tone.stop(audio.currentTime + delay + 0.22);
        });
    }

    function wake() {
        var Context = window.AudioContext || window.webkitAudioContext;
        if (Context && !audio) {
            audio = new Context();
        }
        if (audio && audio.state === 'suspended') {
            audio.resume();
        }
    }

    if (bell) {
        var label = function () {
            bell.setAttribute('aria-pressed', String(wantsSound()));
            bell.textContent = wantsSound() ? 'Bunyi: nyala' : 'Bunyi: mati';
        };
        bell.hidden = false;
        label();
        bell.addEventListener('click', function () {
            var on = !wantsSound();
            try { window.localStorage.setItem('gmfs-bunyi', on ? 'ya' : 'tidak'); } catch (error) { return; }
            wake();
            label();
            beep();
        });
        document.addEventListener('pointerdown', wake, { once: true });
    }

    // Kunci pesanan yang sudah pernah tampil; yang belum ada di sini berarti baru.
    var known = null;

    function noticeNew() {
        var orders = document.querySelectorAll('[data-pesanan-baru]');
        var fresh = [];
        var keys = {};
        orders.forEach(function (order) {
            keys[order.dataset.pesananBaru] = true;
            if (known && !known[order.dataset.pesananBaru]) {
                fresh.push(order);
            }
        });
        known = Object.assign(known || {}, keys);
        if (fresh.length > 0) {
            fresh.forEach(function (order) { order.classList.add('pesanan-segar'); });
            beep();
        }
    }
    noticeNew();

    /* --- Pembaruan berkala --- */

    function editing() {
        return Array.prototype.some.call(document.querySelectorAll('input:not([type=hidden])'), function (input) {
            return input.value !== input.defaultValue;
        });
    }

    function refresh() {
        if (editing()) {
            schedule();
            return;
        }

        fetch(window.location.href, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok || !samePage(response.url)) {
                    window.location.reload();
                    return null;
                }
                return response.text();
            })
            .then(function (html) {
                if (html === null) {
                    return;
                }
                var page = parse(html);
                if (!editing()) {
                    swap(document.querySelector('main'), page.querySelector('main'));
                    document.title = page.title;
                    noticeNew();
                }
                document.body.dataset.refresh = page.body.dataset.refresh || '';
                schedule();
            })
            .catch(schedule);
    }

    function schedule() {
        var seconds = Number(document.body.dataset.refresh || 0);
        if (seconds > 0) {
            window.setTimeout(refresh, seconds * 1000);
        }
    }

    schedule();

    // Setelah gagal disimpan, langsung ke isian pertama yang salah.
    var wrong = document.querySelector('[aria-invalid="true"], [data-galat]');
    if (wrong) {
        wrong.focus();
    }
})();
