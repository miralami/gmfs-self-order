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

        target.innerHTML = source.innerHTML;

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

    document.addEventListener('submit', function (event) {
        var form = event.target;

        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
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

    // Tombol Kembali memunculkan halaman lama dari cache: ambil keadaan terbaru.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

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
})();
