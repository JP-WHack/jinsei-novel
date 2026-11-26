(function (global) {
    'use strict';

    var PALETTES = {
        sumi:   { bg: '#efede7', inks: ['#1d1b1a', '#1d1b1a', '#24344d'], accent: '#b8352c', accentRate: 0.05 },
        ai:     { bg: '#edece7', inks: ['#1f3350', '#2c4a6e', '#1d1b1a'], accent: '#b8352c', accentRate: 0.05 },
        shu:    { bg: '#f0ece4', inks: ['#a3302a', '#1d1b1a', '#1d1b1a'], accent: '#24344d', accentRate: 0.08 },
        hikari: { bg: '#f4f0e6', inks: ['#5f7a97', '#b8352c', '#c9b48a'], accent: '#1d1b1a', accentRate: 0.04 },
        yoru:   { bg: '#1c1b1a', inks: ['#4a4743', '#6b6660', '#2f2d2b'], accent: '#7a2a24', accentRate: 0.05 }
    };

    function mulberry32(a) {
        return function () {
            a |= 0; a = a + 0x6D2B79F5 | 0;
            var t = Math.imul(a ^ a >>> 15, 1 | a);
            t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
            return ((t ^ t >>> 14) >>> 0) / 4294967296;
        };
    }
    function hashStr(s) {
        var h = 2166136261 >>> 0;
        s = String(s);
        for (var i = 0; i < s.length; i++) { h ^= s.charCodeAt(i); h = Math.imul(h, 16777619) >>> 0; }
        return h;
    }
    function easeOut(t) { return 1 - Math.pow(1 - t, 3); }

    var EPS2 = 0.36;

    function Marble(canvas, opts) {
        opts = opts || {};
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        this.palette = PALETTES[opts.palette] || PALETTES.sumi;
        this.bg = opts.bg || this.palette.bg;
        this.maxLen = opts.maxLen || 4;
        this.drops = [];
        this.growing = [];
        this.swirls = [];
        this.raf = 0;
        this.dirty = true;
        this.vertexCap = opts.vertexCap || 240000;
        this.resize();
    }

    Marble.prototype.resize = function () {
        var r = this.canvas.getBoundingClientRect();
        this.w = Math.max(1, r.width);
        this.h = Math.max(1, r.height);
        var dpr = Math.min(2, global.devicePixelRatio || 1);
        this.canvas.width = Math.round(this.w * dpr);
        this.canvas.height = Math.round(this.h * dpr);
        this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        this.dirty = true;
    };

    Marble.prototype.vertexCount = function () {
        var n = 0;
        for (var i = 0; i < this.drops.length; i++) n += this.drops[i].xs.length;
        return n;
    };

    Marble.prototype.displace = function (cx, cy, delta) {
        for (var k = 0; k < this.drops.length; k++) {
            var xs = this.drops[k].xs, ys = this.drops[k].ys;
            for (var i = 0; i < xs.length; i++) {
                var dx = xs[i] - cx, dy = ys[i] - cy, d2 = dx * dx + dy * dy;
                if (d2 < 1e-9) continue;
                var s = Math.sqrt(1 + delta / d2);
                xs[i] = cx + dx * s;
                ys[i] = cy + dy * s;
            }
        }
    };

    Marble.prototype.tine = function (bx, by, mx, my, alpha, lambda, reach) {
        var L2 = reach ? reach * reach : 0;
        for (var k = 0; k < this.drops.length; k++) {
            var xs = this.drops[k].xs, ys = this.drops[k].ys;
            for (var i = 0; i < xs.length; i++) {
                var dx = xs[i] - bx, dy = ys[i] - by;
                var d = Math.abs(dx * my - dy * mx);
                var z = alpha * lambda / (d + lambda);
                if (L2) { var a = dx * mx + dy * my; z *= Math.exp(-(a * a) / L2); }
                if (z < 0.01) continue;
                xs[i] += z * mx;
                ys[i] += z * my;
            }
        }
        this.dirty = true;
    };

    Marble.prototype.vortex = function (cx, cy, angle, radius) {
        var R2 = radius * radius;
        for (var k = 0; k < this.drops.length; k++) {
            var xs = this.drops[k].xs, ys = this.drops[k].ys;
            for (var i = 0; i < xs.length; i++) {
                var dx = xs[i] - cx, dy = ys[i] - cy;
                var a = angle * Math.exp(-(dx * dx + dy * dy) / R2);
                if (Math.abs(a) < 1e-4) continue;
                var c = Math.cos(a), s = Math.sin(a);
                xs[i] = cx + dx * c - dy * s;
                ys[i] = cy + dx * s + dy * c;
            }
        }
        this.dirty = true;
    };

    Marble.prototype.refine = function () {
        if (this.vertexCount() > this.vertexCap) return;
        var m = 60, x0 = -m, y0 = -m, x1 = this.w + m, y1 = this.h + m, maxLen = this.maxLen;
        for (var k = 0; k < this.drops.length; k++) {
            var d = this.drops[k], xs = d.xs, ys = d.ys, n = xs.length;
            if (n > 9000) continue;
            var nx = [], ny = [], changed = false;
            for (var i = 0; i < n; i++) {
                var ax = xs[i], ay = ys[i], j = (i + 1) % n, bx = xs[j], by = ys[j];
                nx.push(ax); ny.push(ay);
                var ex = bx - ax, ey = by - ay, len2 = ex * ex + ey * ey;
                if (len2 <= maxLen * maxLen) continue;
                if (Math.max(ax, bx) < x0 || Math.min(ax, bx) > x1 || Math.max(ay, by) < y0 || Math.min(ay, by) > y1) continue;
                var steps = Math.min(64, Math.ceil(Math.sqrt(len2) / maxLen));
                for (var s = 1; s < steps; s++) { nx.push(ax + ex * s / steps); ny.push(ay + ey * s / steps); }
                changed = true;
            }
            if (changed) { d.xs = nx; d.ys = ny; }
        }
    };

    Marble.prototype.drop = function (cx, cy, r, color, dur) {
        var n = Math.max(40, Math.min(720, Math.round(2 * Math.PI * r / 3)));
        var xs = new Array(n), ys = new Array(n), e = Math.sqrt(EPS2);
        for (var i = 0; i < n; i++) {
            var a = i / n * Math.PI * 2;
            xs[i] = cx + Math.cos(a) * e;
            ys[i] = cy + Math.sin(a) * e;
        }
        this.drops.push({ xs: xs, ys: ys, color: color });
        if (dur) {
            this.growing.push({ cx: cx, cy: cy, cur: EPS2, target: r * r, t: 0, dur: dur });
            this.start();
        } else {
            this.displace(cx, cy, r * r - EPS2);
            this.dirty = true;
        }
    };

    Marble.prototype.swirl = function (cx, cy, angle, radius, dur) {
        if (!dur) { this.vortex(cx, cy, angle, radius); return; }
        this.swirls.push({ cx: cx, cy: cy, total: angle, done: 0, radius: radius, t: 0, dur: dur });
        this.start();
    };

    Marble.prototype.draw = function () {
        var ctx = this.ctx;
        ctx.fillStyle = this.bg;
        ctx.fillRect(0, 0, this.w, this.h);
        for (var k = 0; k < this.drops.length; k++) {
            var d = this.drops[k], xs = d.xs, ys = d.ys;
            ctx.beginPath();
            ctx.moveTo(xs[0], ys[0]);
            for (var i = 1; i < xs.length; i++) ctx.lineTo(xs[i], ys[i]);
            ctx.closePath();
            ctx.fillStyle = d.color;
            ctx.fill();
        }
        this.dirty = false;
    };

    Marble.prototype.step = function (dt) {
        for (var g = this.growing.length - 1; g >= 0; g--) {
            var it = this.growing[g];
            it.t = Math.min(it.dur, it.t + dt);
            var next = EPS2 + (it.target - EPS2) * easeOut(it.t / it.dur);
            this.displace(it.cx, it.cy, next - it.cur);
            it.cur = next;
            if (it.t >= it.dur) this.growing.splice(g, 1);
        }
        for (var s = this.swirls.length - 1; s >= 0; s--) {
            var w = this.swirls[s];
            w.t = Math.min(w.dur, w.t + dt);
            var want = w.total * easeOut(w.t / w.dur);
            this.vortex(w.cx, w.cy, want - w.done, w.radius);
            w.done = want;
            if (w.t >= w.dur) this.swirls.splice(s, 1);
        }
        this.dirty = true;
    };

    Marble.prototype.busy = function () { return this.growing.length || this.swirls.length; };

    Marble.prototype.start = function () {
        if (this.raf) return;
        var self = this, last = performance.now();
        function frame(now) {
            var dt = Math.min(48, now - last); last = now;
            if (self.busy()) self.step(dt);
            if (self.dirty) { self.refine(); self.draw(); }
            if (self.busy() || self.keepAlive) self.raf = requestAnimationFrame(frame);
            else self.raf = 0;
        }
        this.raf = requestAnimationFrame(frame);
    };

    Marble.prototype.redraw = function () {
        this.dirty = true;
        if (!this.raf) { this.refine(); this.draw(); }
    };

    Marble.prototype.compose = function (seed, opts) {
        opts = opts || {};
        var rnd = mulberry32(typeof seed === 'number' ? seed : hashStr(seed));
        var w = this.w, h = this.h, pal = this.palette;
        var scale = Math.sqrt(w * h);
        var density = opts.density || 1;
        var centers = opts.centers || (2 + Math.floor(rnd() * 3));
        var plan = [];

        var pts = [];
        for (var c = 0; c < centers; c++) {
            var cx, cy, tries = 0;
            do {
                cx = w * (0.12 + rnd() * 0.76);
                cy = h * (0.12 + rnd() * 0.76);
                tries++;
            } while (tries < 20 && pts.some(function (p) { return Math.hypot(p[0] - cx, p[1] - cy) < scale * 0.22; }));
            pts.push([cx, cy]);
        }
        if (opts.focus) pts[0] = [opts.focus[0] * w, opts.focus[1] * h];

        var rounds = Math.round((opts.rings || (7 + Math.floor(rnd() * 4))) * density);
        var inkIndex = 0;
        for (var r = 0; r < rounds; r++) {
            for (var p = 0; p < pts.length; p++) {
                var base = scale * (0.028 + rnd() * 0.03) * (opts.size || 1);
                var jitter = scale * 0.006;
                var x = pts[p][0] + (rnd() - 0.5) * jitter, y = pts[p][1] + (rnd() - 0.5) * jitter;
                var ink = rnd() < pal.accentRate ? pal.accent : pal.inks[(inkIndex++) % pal.inks.length];
                plan.push({ type: 'drop', x: x, y: y, r: base * (0.75 + rnd() * 0.5), color: ink });
                plan.push({ type: 'drop', x: x, y: y, r: base * (0.9 + rnd() * 0.7), color: this.bg });
            }
        }
        var specks = Math.round((opts.specks != null ? opts.specks : 5) * density);
        for (var sp = 0; sp < specks; sp++) {
            plan.push({ type: 'drop', x: w * rnd(), y: h * rnd(), r: scale * (0.01 + rnd() * 0.018), color: pal.inks[Math.floor(rnd() * pal.inks.length)] });
        }
        var swirls = opts.swirls != null ? opts.swirls : 2 + Math.floor(rnd() * 2);
        for (var v = 0; v < swirls; v++) {
            plan.push({
                type: 'swirl',
                x: w * (0.2 + rnd() * 0.6), y: h * (0.2 + rnd() * 0.6),
                angle: (rnd() < 0.5 ? -1 : 1) * (1.2 + rnd() * 2.2),
                radius: scale * (0.16 + rnd() * 0.2)
            });
        }
        var blows = opts.blows != null ? opts.blows : 1 + Math.floor(rnd() * 2);
        for (var b = 0; b < blows; b++) {
            var ang = rnd() * Math.PI * 2;
            plan.push({
                type: 'tine', x: w * (0.2 + rnd() * 0.6), y: h * (0.2 + rnd() * 0.6),
                mx: Math.cos(ang), my: Math.sin(ang),
                alpha: scale * (0.03 + rnd() * 0.05), lambda: scale * 0.06
            });
        }
        return plan;
    };

    Marble.prototype.render = function (plan) {
        for (var i = 0; i < plan.length; i++) this.apply(plan[i], 0);
        this.refine();
        this.draw();
        return this;
    };

    Marble.prototype.apply = function (a, dur) {
        if (a.type === 'drop') this.drop(a.x, a.y, a.r, a.color, dur);
        else if (a.type === 'swirl') this.swirl(a.x, a.y, a.angle, a.radius, dur);
        else if (a.type === 'tine') { this.tine(a.x, a.y, a.mx, a.my, a.alpha, a.lambda); }
    };

    Marble.prototype.play = function (plan, o) {
        o = o || {};
        var self = this;
        var drops = plan.filter(function (a) { return a.type === 'drop'; });
        var others = plan.filter(function (a) { return a.type !== 'drop'; });
        var span = o.dropSpan || 1200, grow = o.grow || 380, delay = o.delay || 0;
        drops.forEach(function (a, i) {
            setTimeout(function () { self.apply(a, grow); }, delay + span * (i / Math.max(1, drops.length)));
        });
        var swirlAt = delay + span * (o.swirlAt || 0.85);
        others.forEach(function (a, i) {
            setTimeout(function () {
                if (a.type === 'tine') { self.tine(a.x, a.y, a.mx, a.my, a.alpha, a.lambda); self.start(); }
                else self.apply(a, o.swirlDur || 900);
            }, swirlAt + i * 90);
        });
        this.start();
    };

    Marble.prototype.interactive = function (el) {
        var self = this, last = null, downAt = 0, downPos = null, moved = 0, flip = 0;
        el = el || this.canvas;
        function pos(e) { var r = self.canvas.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; }
        el.addEventListener('pointermove', function (e) {
            var p = pos(e);
            if (last) {
                var dx = p[0] - last[0], dy = p[1] - last[1], len = Math.hypot(dx, dy);
                if (len > 0.8) {
                    moved += len;
                    var strength = e.pointerType === 'mouse' && !e.buttons ? 0.55 : 1;
                    self.tine((p[0] + last[0]) / 2, (p[1] + last[1]) / 2, dx / len, dy / len,
                        Math.min(len * 1.3, 34) * strength, 22, 46);
                    self.start();
                }
            }
            last = p;
        });
        el.addEventListener('pointerleave', function () { last = null; });
        el.addEventListener('pointerdown', function (e) { downAt = performance.now(); downPos = pos(e); moved = 0; });
        el.addEventListener('pointerup', function (e) {
            if (e.target !== self.canvas) return;
            var p = pos(e);
            if (!downPos || performance.now() - downAt > 350 || Math.hypot(p[0] - downPos[0], p[1] - downPos[1]) > 6) return;
            var pal = self.palette, base = Math.sqrt(self.w * self.h) * 0.03;
            var inks = [pal.inks[flip++ % pal.inks.length], self.bg, pal.inks[flip++ % pal.inks.length], self.bg];
            inks.forEach(function (c, i) {
                setTimeout(function () { self.drop(p[0], p[1], base * (0.8 + i * 0.12), c, 420); }, i * 110);
            });
        });
    };

    Marble.palettes = PALETTES;
    Marble.hash = hashStr;
    global.Marble = Marble;

    function paintAll(root) {
        (root || document).querySelectorAll('canvas[data-marble]').forEach(function (cv) {
            if (cv._marble) return;
            var m = new Marble(cv, { palette: cv.dataset.palette, maxLen: 3 });
            cv._marble = m;
            m.render(m.compose(cv.dataset.marble, {
                density: parseFloat(cv.dataset.density || '1'),
                size: parseFloat(cv.dataset.size || '1')
            }));
        });
    }
    Marble.paintAll = paintAll;
    if (document.readyState !== 'loading') paintAll();
    else document.addEventListener('DOMContentLoaded', function () { paintAll(); });
})(window);
