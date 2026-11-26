<?php
?>
<div id="prologue" aria-hidden="true">
    <div class="shade"></div>
    <div class="leaf">
        <div class="face">
            <canvas id="prologue-water"></canvas>
            <div class="gutter"></div>
            <div class="slip daisen">
                <span class="t">人生小説</span>
                <span class="s">あなたの日々を綴る書架</span>
                <span class="seal">人生<br>小説</span>
            </div>
            <span class="skip">触れると開きます</span>
        </div>
        <div class="back"></div>
    </div>
</div>
<script>
(function () {
    var root = document.documentElement;
    var el = document.getElementById('prologue');
    if (!el || root.classList.contains('no-prologue') || !window.Marble) {
        if (el) el.remove();
        root.classList.remove('prologue-on');
        return;
    }
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var water = new Marble(document.getElementById('prologue-water'), { palette: 'sumi', maxLen: 4 });
    var plan = water.compose(Date.now() % 100000, {
        centers: 4, rings: 17, size: 0.78, swirls: 2, specks: 5, blows: 1, focus: [0.5, 0.5]
    });

    var timers = [];
    function at(ms, fn) { timers.push(setTimeout(fn, ms)); }

    if (reduce) {
        water.render(plan);
        el.classList.add('slip-on', 'sealed', 'ready');
        at(1100, open);
    } else {
        water.play(plan, { dropSpan: 950, grow: 380, swirlAt: 0.8, swirlDur: 850 });
        at(300, function () { el.classList.add('ready'); });
        at(1400, function () { el.classList.add('slip-on'); });
        at(1750, function () { el.classList.add('sealed'); });
        at(2250, open);
    }

    var opened = false;
    function open() {
        if (opened) return;
        opened = true;
        timers.forEach(clearTimeout);
        el.classList.add('slip-on', 'sealed', 'open');
        setTimeout(function () {
            root.classList.remove('prologue-on');
            water.keepAlive = false;
            el.remove();
            document.dispatchEvent(new Event('prologue:done'));
        }, 1300);
    }
    el.addEventListener('click', open);
    document.addEventListener('keydown', function onKey(e) {
        if (e.key === 'Enter' || e.key === ' ' || e.key === 'Escape') { open(); document.removeEventListener('keydown', onKey); }
    });
})();
</script>
