<?php
require __DIR__ . '/partials/book.php';

$id       = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['id'] ?? '');
$filepath = 'data/' . $id . '.json';

if (!$id || !file_exists($filepath)) {
    header('Location: index.php');
    exit;
}
$data = json_decode(file_get_contents($filepath), true);
if (!$data) {
    header('Location: index.php');
    exit;
}

$raw_story = $data['story'] ?? '';
$separator = '/━+.*?✦.*?━+/su';
if (preg_match($separator, $raw_story)) {
    $parts         = preg_split($separator, $raw_story, 2);
    $present_story = trim($parts[0] ?? '');
    $future_intro  = trim($parts[1] ?? '');
} else {
    $present_story = trim(preg_replace('/━+/u', '', $raw_story));
    $future_intro  = '';
}

$title     = $data['title']     ?? '無題';
$author    = $data['author']    ?? '';
$happy_end = $data['happy_end'] ?? '';
$bad_end   = $data['bad_end']   ?? '';
$tagline   = $data['tagline']   ?? '';
$genre     = $data['genre']     ?? '';
$palette   = book_palette($id);
$chars     = mb_strlen($present_story) + mb_strlen($happy_end) + mb_strlen($bad_end);
$minutes   = max(1, (int)round($chars / 500));
$date      = !empty($data['created_at']) ? date('Y年n月j日', strtotime($data['created_at'])) : '';

$page_title = $title . '　' . $author . ' ― 人生小説';
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<?php include __DIR__ . '/partials/head.php'; ?>
<meta name="description" content="<?= e($tagline ?: $title) ?>">
<style>
    .col { max-width: 1240px; margin: 0 auto; padding: 0 clamp(20px, 5vw, 48px); }

    /* ==================== 表紙 ==================== */
    .cover {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr);
        gap: clamp(40px, 8vw, 130px);
        align-items: center;
        padding-top: clamp(50px, 9vh, 110px);
        padding-bottom: clamp(70px, 11vh, 130px);
    }
    .cover .tome { --w: clamp(250px, 29vw, 380px); transform: rotate(-1.5deg); }
    .cover h1 {
        font-family: var(--mincho);
        font-weight: 800;
        font-size: clamp(2.1rem, 4.6vw, 3.6rem);
        line-height: 1.35;
        letter-spacing: .02em;
        margin-bottom: 16px;
    }
    .cover .by { font-family: var(--mincho); font-weight: 700; font-size: 1.12rem; letter-spacing: .1em; margin-bottom: 34px; display: flex; align-items: center; gap: 14px; }
    .cover .by .seal { font-size: 9px; }
    .cover .tag { font-family: var(--mincho); font-size: 1.05rem; line-height: 2; margin-bottom: 30px; padding-left: 16px; border-left: 3px solid var(--shu); }
    .biblio { max-width: 30em; margin-bottom: 36px; }
    .biblio dl { display: grid; grid-template-columns: auto 1fr; font-family: var(--mincho); font-size: .92rem; }
    .biblio dt, .biblio dd { padding: 9px 0; border-bottom: 1px solid var(--kei); }
    .biblio dt { color: var(--usuzumi); padding-right: 26px; }
    .cover .go { display: flex; flex-wrap: wrap; align-items: center; gap: 18px 30px; }

    /* ==================== 見返し ==================== */
    .endpaper {
        height: clamp(300px, 52vh, 520px);
        box-shadow: inset 0 14px 20px -14px rgba(29,27,26,.35), inset 0 -14px 20px -14px rgba(29,27,26,.35);
        touch-action: pan-y;
    }
    .endpaper canvas { cursor: crosshair; }
    .endpaper .note {
        position: absolute; z-index: 2;
        left: clamp(20px, 5vw, 48px); bottom: 18px;
        font-family: var(--hand);
        font-size: .9rem;
        color: var(--ai);
        background: rgba(239,237,231,.75);
        padding: 2px 10px;
        transform: rotate(-2deg);
        pointer-events: none;
    }

    /* ==================== 扉 ==================== */
    .tobira {
        display: grid;
        place-items: center;
        padding: clamp(80px, 13vh, 150px) 0;
    }
    .tobira .frame {
        position: relative;
        display: flex;
        flex-direction: row-reverse;
        align-items: flex-start;
        gap: clamp(22px, 3vw, 40px);
        padding: clamp(46px, 6vw, 70px) clamp(40px, 6vw, 80px);
        box-shadow: inset 0 0 0 1px var(--sumi), inset 0 0 0 5px var(--kami), inset 0 0 0 6px var(--kei);
    }
    .tobira .t {
        writing-mode: vertical-rl;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: min(clamp(30px, 4.4vw, 50px), calc(64vh / (var(--len) * 1.1)));
        line-height: 1.3;
        letter-spacing: .08em;
        white-space: nowrap;
    }
    .tobira .a {
        writing-mode: vertical-rl;
        font-family: var(--mincho);
        font-size: 1rem;
        letter-spacing: .3em;
        align-self: flex-end;
    }
    .tobira .seal { align-self: flex-end; font-size: 11px; }

    /* ==================== 本文 ==================== */
    .reading { max-width: 860px; margin: 0 auto; }
    .bar {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 16px;
        font-family: var(--mincho);
        font-size: .86rem;
        color: var(--usuzumi);
        padding-bottom: 10px;
        border-bottom: 1px solid var(--sumi);
        margin-bottom: clamp(44px, 7vw, 84px);
    }
    .bar .hashira { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mode { display: flex; gap: 20px; flex: none; }
    .mode button { font-family: var(--mincho); font-weight: 700; font-size: .95rem; color: var(--usuzumi); background: none; border: none; padding: 2px 0; cursor: pointer; }
    .mode button[aria-pressed="true"] {
        color: var(--sumi);
        -webkit-text-emphasis: filled sesame var(--shu);
        text-emphasis: filled sesame var(--shu);
        -webkit-text-emphasis-position: over right;
        text-emphasis-position: over right;
    }
    .chapter { text-align: center; font-family: var(--mincho); font-weight: 800; font-size: 1.25rem; margin-bottom: clamp(32px, 5vw, 54px); }
    .chapter::after { content: ''; display: block; width: 26px; height: 1px; background: var(--shu); margin: 16px auto 0; }
    .prose {
        font-family: var(--mincho);
        font-size: clamp(1.04rem, 1.25vw, 1.14rem);
        line-height: 2.2;
        letter-spacing: .03em;
        text-align: justify;
        line-break: strict;
        hanging-punctuation: allow-end;
        max-width: 35em;
        margin: 0 auto;
    }
    .prose p { text-indent: 1em; }
    .prose p.talk { text-indent: 0; }
    .prose .chapter-tate { display: none; }
    .tate .chapter { display: none; }
    .tate .prose {
        writing-mode: vertical-rl;
        max-width: none;
        width: 100%;
        height: min(74vh, 38em);
        overflow-x: auto;
        overflow-y: hidden;
        line-height: 2.05;
        padding-bottom: 12px;
        scrollbar-width: thin;
        scrollbar-color: var(--kei) transparent;
    }
    .tate .prose .chapter-tate { display: block; font-weight: 800; margin-left: 2.5em; }
    .end-mark { text-align: center; margin-top: 50px; font-family: var(--mincho); font-weight: 700; color: var(--usuzumi); }

    /* ==================== 分かれ道 ==================== */
    .fork { max-width: 1100px; margin: clamp(110px, 16vh, 170px) auto 0; }
    .fork-head { text-align: center; margin-bottom: 40px; }
    .fork-head .komochi { width: 120px; margin: 0 auto 30px; }
    .fork-head h2 { font-family: var(--mincho); font-weight: 800; font-size: clamp(1.6rem, 3.4vw, 2.4rem); line-height: 1.55; }
    .fork-head p { margin-top: 12px; font-family: var(--mincho); color: var(--usuzumi); }
    .preface { max-width: 35em; margin: 0 auto 40px; font-family: var(--mincho); line-height: 2.1; }

    .doors { display: grid; grid-template-columns: 1fr 1fr; gap: clamp(16px, 2.4vw, 30px); }
    .door {
        position: relative;
        display: block;
        height: clamp(260px, 38vh, 360px);
        border: none;
        border-radius: 0;
        padding: 0;
        cursor: pointer;
        background: none;
        box-shadow: 0 0 0 1px rgba(29,27,26,.25), 0 22px 36px -22px rgba(29,27,26,.6);
        transition: transform .3s cubic-bezier(.3,1.3,.5,1), filter .3s;
        text-align: left;
    }
    .door .marbled { position: absolute; inset: 0; }
    .door .label {
        position: absolute;
        z-index: 2;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        min-width: 62%;
        padding: 26px 30px 24px;
        text-align: center;
        font-family: var(--mincho);
    }
    .door .label b { display: block; white-space: nowrap; font-weight: 800; font-size: clamp(1.3rem, 2.6vw, 1.9rem); letter-spacing: .06em; }
    .door .label span { display: block; margin-top: 6px; font-size: .9rem; color: var(--usuzumi); }
    .door .label i { font-style: normal; position: absolute; top: -16px; right: -14px; }
    .door .label .seal { font-size: 10px; transform: rotate(8deg); }
    .door.shadow .label { background: var(--sumi); color: var(--kami-hi); box-shadow: inset 0 0 0 5px var(--sumi), inset 0 0 0 6px #6e6963, inset 0 0 0 9px var(--sumi), inset 0 0 0 10px #6e6963; }
    .door.shadow .label span { color: #a8a29a; }
    .door:hover { transform: translateY(-5px); }
    .doors.chosen .door { height: 150px; }
    .doors.chosen .door .label span { display: none; }
    .doors.chosen .door[aria-expanded="false"] { filter: grayscale(.6) opacity(.6); }
    .door[aria-expanded="true"] .label b {
        -webkit-text-emphasis: filled sesame var(--shu);
        text-emphasis: filled sesame var(--shu);
    }

    .ending { display: none; padding: clamp(70px, 10vw, 120px) clamp(20px, 5vw, 48px) 30px; }
    .ending.show { display: block; }
    .ending .other { display: table; margin: 44px auto 0; }
    .ending.dark {
        background: var(--washi), var(--sumi);
        color: #e6e3dc;
        margin-left: calc(50% - 50vw);
        margin-right: calc(50% - 50vw);
        padding-left: calc(50vw - 50% + clamp(20px, 5vw, 48px));
        padding-right: calc(50vw - 50% + clamp(20px, 5vw, 48px));
        padding-bottom: 90px;
        margin-top: 50px;
    }
    .ending.dark .end-mark { color: #8e8880; }
    .ending.dark .link { color: #e6e3dc; }
    .ending.dark ::selection { background: rgba(184,53,44,.55); color: #fff; }

    /* ==================== 一冊の奥付 ==================== */
    .colophon-book { max-width: 860px; margin: clamp(110px, 16vh, 170px) auto 0; display: flex; justify-content: flex-end; }
    .colophon-book .box {
        width: min(100%, 440px);
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 22px;
        align-items: center;
        padding: 20px 0;
        border-top: 1px solid var(--sumi);
        border-bottom: 3px solid var(--sumi);
        font-family: var(--mincho);
    }
    .colophon-book .t { font-weight: 800; font-size: 1.12rem; margin-bottom: 8px; }
    .colophon-book dl { display: grid; grid-template-columns: auto 1fr; gap: 2px 18px; font-size: .88rem; }
    .colophon-book dt { color: var(--usuzumi); }
    .colophon-book .seal { font-size: 13px; }
    .after { max-width: 860px; margin: 30px auto 0; display: flex; flex-wrap: wrap; justify-content: flex-end; align-items: center; gap: 16px 30px; }

    /* ==================== 栞紐 ==================== */
    .shiori { position: fixed; top: 0; right: max(14px, calc(50% - 620px + 20px)); z-index: 50; width: 7px; pointer-events: none; opacity: 0; transition: opacity .4s; }
    .shiori.on { opacity: 1; }
    .shiori span {
        display: block; width: 100%;
        height: calc(var(--p, 0) * 88vh + 30px);
        background: repeating-linear-gradient(to bottom, rgba(255,255,255,.1) 0 1px, transparent 1px 3px), var(--shu);
        clip-path: polygon(0 0, 100% 0, 100% 100%, 50% calc(100% - 7px), 0 100%);
    }

    @media (max-width: 800px) {
        .cover { grid-template-columns: 1fr; justify-items: center; }
        .cover .tome { --w: min(66vw, 290px); }
        .cover-text { width: 100%; }
        .doors { grid-template-columns: 1fr; }
        .door { height: 210px; }
        .colophon-book, .after { justify-content: flex-start; }
        .shiori { right: 8px; width: 5px; }
    }
</style>
</head>
<body>
<?php include __DIR__ . '/partials/prologue.php'; ?>

<div class="shiori" id="shiori" aria-hidden="true"><span></span></div>

<header class="masthead">
    <div class="inner">
        <a class="brand" href="index.php"><span class="seal">人生<br>小説</span><b>人生小説</b><small>墨流し製本所</small></a>
        <nav>
            <a href="index.php">書架</a>
            <a href="create.php">書く</a>
        </nav>
    </div>
    <div class="komochi"></div>
</header>

<main>
    <section class="cover col">
        <span class="tome" aria-hidden="true">
            <span class="marbled"><canvas data-marble="<?= e($id) ?>" data-palette="<?= e($palette) ?>"></canvas></span>
            <span class="daisen"><span class="t" style="--len:<?= title_len($title) ?>"><?= e($title) ?></span><span class="a"><?= e($author) ?></span></span>
            <span class="obi"><strong><?= e($tagline ?: $title) ?></strong><small>ハッピーエンド／バッドエンド収録</small></span>
        </span>

        <div class="cover-text">
            <h1><?= e($title) ?></h1>
            <div class="by"><span class="seal"><?= seal_html($author) ?></span><?= e($author) ?>　著</div>
            <?php if ($tagline): ?><p class="tag"><?= e($tagline) ?></p><?php endif; ?>
            <div class="biblio">
                <div class="komochi"></div>
                <dl>
                    <?php if ($genre): ?><dt>主題</dt><dd><?= e($genre) ?></dd><?php endif; ?>
                    <dt>分量</dt><dd>約<?= number_format($chars) ?>字　およそ<?= $minutes ?>分</dd>
                    <dt>収録</dt><dd>本編　ハッピーエンド　バッドエンド</dd>
                    <?php if ($date): ?><dt>刊行</dt><dd><?= e($date) ?></dd><?php endif; ?>
                </dl>
            </div>
            <div class="go">
                <a href="#tobira" class="btn ink"><span class="seal">読</span>読みはじめる</a>
                <button type="button" class="link" id="share">この本のURLをコピー</button>
            </div>
        </div>
    </section>

    <section class="endpaper marbled" id="endpaper" aria-label="見返し">
        <canvas id="endpaper-water" aria-hidden="true"></canvas>
        <p class="note" aria-hidden="true">この本の見返し。なぞると墨が流れます。</p>
    </section>

    <section class="tobira col" id="tobira" aria-label="扉">
        <div class="frame">
            <span class="t" style="--len:<?= title_len($title) ?>"><?= e($title) ?></span>
            <span class="a"><?= e($author) ?></span>
            <span class="seal"><?= seal_html($author) ?></span>
        </div>
    </section>

    <section class="col" id="honbun" aria-label="本文">
        <div class="reading">
            <div class="bar">
                <span class="hashira"><?= e($title) ?>　本編</span>
                <div class="mode" role="group" aria-label="組み方">
                    <button type="button" data-mode="yoko" aria-pressed="true">横組</button>
                    <button type="button" data-mode="tate" aria-pressed="false">縦組</button>
                </div>
            </div>
            <article class="js-page">
                <div class="chapter">一</div>
                <div class="prose"><span class="chapter-tate">一</span><?= paragraphs($present_story) ?></div>
            </article>
        </div>
    </section>

    <?php if ($happy_end || $bad_end): ?>
    <section class="fork col" aria-labelledby="fork-title">
        <div class="fork-head">
            <div class="komochi"></div>
            <h2 id="fork-title">ここから先は、<br>まだ起きていない物語。</h2>
            <p>どちらの未来から読みますか。</p>
        </div>
        <?php if ($future_intro): ?><div class="preface"><?= nl2br(e($future_intro)) ?></div><?php endif; ?>

        <div class="doors" id="doors">
            <?php if ($happy_end): ?>
                <button type="button" class="door light" aria-expanded="false" aria-controls="end-light" data-end="light">
                    <span class="marbled"><canvas data-marble="<?= e($id) ?>/hikari" data-palette="hikari" data-size=".9"></canvas></span>
                    <span class="label daisen"><b>ハッピーエンド</b><span>望んでいた未来</span></span>
                </button>
            <?php endif; ?>
            <?php if ($bad_end): ?>
                <button type="button" class="door shadow" aria-expanded="false" aria-controls="end-shadow" data-end="shadow">
                    <span class="marbled"><canvas data-marble="<?= e($id) ?>/yoru" data-palette="yoru" data-size=".9"></canvas></span>
                    <span class="label"><b>バッドエンド</b><span>恐れていた未来</span></span>
                </button>
            <?php endif; ?>
        </div>

        <?php if ($happy_end): ?>
            <div class="ending" id="end-light">
                <div class="reading">
                    <div class="bar"><span class="hashira"><?= e($title) ?>　ハッピーエンド</span></div>
                    <article class="js-page">
                        <div class="chapter">ハッピーエンド</div>
                        <div class="prose"><span class="chapter-tate">ハッピーエンド</span><?= paragraphs($happy_end) ?></div>
                        <div class="end-mark">了</div>
                    </article>
                    <?php if ($bad_end): ?><button type="button" class="link other" data-end="shadow">バッドエンドも読む</button><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($bad_end): ?>
            <div class="ending dark" id="end-shadow">
                <div class="reading">
                    <div class="bar" style="border-color:#6e6963;color:#a8a29a"><span class="hashira"><?= e($title) ?>　バッドエンド</span></div>
                    <article class="js-page">
                        <div class="chapter">バッドエンド</div>
                        <div class="prose"><span class="chapter-tate">バッドエンド</span><?= paragraphs($bad_end) ?></div>
                        <div class="end-mark">了</div>
                    </article>
                    <?php if ($happy_end): ?><button type="button" class="link other" data-end="light">ハッピーエンドも読む</button><?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="col" aria-label="この本の奥付">
        <div class="colophon-book" id="colophon-book">
            <div class="box">
                <div>
                    <div class="t">『<?= e($title) ?>』</div>
                    <dl>
                        <dt>著者</dt><dd><?= e($author) ?></dd>
                        <?php if ($date): ?><dt>刊行</dt><dd><?= e($date) ?></dd><?php endif; ?>
                        <dt>見返し</dt><dd>墨流し　第<?= sprintf('%05d', crc32($id) % 100000) ?>番</dd>
                        <dt>発行</dt><dd>人生小説 墨流し製本所</dd>
                    </dl>
                </div>
                <span class="seal"><?= seal_html($author) ?></span>
            </div>
        </div>
        <div class="after">
            <a href="index.php" class="link">書架へ戻る</a>
            <a href="create.php" class="btn ink"><span class="seal">書</span>自分の一冊を書く</a>
        </div>
    </section>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script>
(function () {
    // ── 見返し：表紙と同じ模様を、大きな紙で
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var cv = document.getElementById('endpaper-water');
    var paper = cv._marble = new Marble(cv, { palette: <?= json_encode($palette) ?>, maxLen: 3.5 });
    paper.render(paper.compose(<?= json_encode($id) ?>, { centers: 4, rings: 18, size: 0.7 }));
    if (!reduce) paper.interactive(document.getElementById('endpaper'));
    var rt;
    window.addEventListener('resize', function () {
        clearTimeout(rt);
        rt = setTimeout(function () {
            paper.drops = [];
            paper.resize();
            paper.render(paper.compose(<?= json_encode($id) ?>, { centers: 4, rings: 18, size: 0.7 }));
        }, 200);
    });

    // ── 横組 / 縦組
    var pages = document.querySelectorAll('.js-page');
    var buttons = document.querySelectorAll('.mode button');
    function setMode(mode) {
        pages.forEach(function (p) {
            p.classList.toggle('tate', mode === 'tate');
            var prose = p.querySelector('.prose');
            if (prose) prose.scrollLeft = 0;
        });
        buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.mode === mode)); });
        try { localStorage.setItem('reading-mode', mode); } catch (e) {}
    }
    buttons.forEach(function (b) { b.addEventListener('click', function () { setMode(b.dataset.mode); }); });
    try { if (localStorage.getItem('reading-mode') === 'tate') setMode('tate'); } catch (e) {}

    document.querySelectorAll('.prose').forEach(function (el) {
        el.addEventListener('wheel', function (e) {
            if (!el.closest('.tate') || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
            var max = el.scrollWidth - el.clientWidth;
            if (max <= 0) return;
            var pos = Math.abs(el.scrollLeft);
            if ((e.deltaY < 0 && pos <= 0) || (e.deltaY > 0 && pos >= max - 1)) return;
            e.preventDefault();
            el.scrollLeft -= e.deltaY;
        }, { passive: false });
    });

    // ── 結末を開く
    var doors = document.getElementById('doors');
    function openEnd(which) {
        if (!doors) return;
        doors.classList.add('chosen');
        doors.querySelectorAll('.door').forEach(function (d) { d.setAttribute('aria-expanded', String(d.dataset.end === which)); });
        document.querySelectorAll('.ending').forEach(function (s) { s.classList.toggle('show', s.id === 'end-' + which); });
        // 札の高さが変わるので、模様を描き直す
        setTimeout(function () {
            doors.querySelectorAll('canvas[data-marble]').forEach(function (cv) { cv._marble = null; });
            Marble.paintAll(doors);
        }, 360);
        var target = document.getElementById('end-' + which);
        if (target) setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 60);
    }
    document.querySelectorAll('[data-end]').forEach(function (b) {
        b.addEventListener('click', function () { openEnd(b.dataset.end); });
    });

    // ── 栞紐
    var shiori = document.getElementById('shiori');
    var start = document.getElementById('honbun');
    var end = document.getElementById('colophon-book');
    var ticking = false;
    function track() {
        ticking = false;
        var top = start.getBoundingClientRect().top + window.scrollY - window.innerHeight * .3;
        var bottom = end.getBoundingClientRect().top + window.scrollY - window.innerHeight * .7;
        var p = (window.scrollY - top) / Math.max(1, bottom - top);
        shiori.classList.toggle('on', p > 0 && p < 1.05);
        shiori.style.setProperty('--p', Math.min(1, Math.max(0, p)).toFixed(4));
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(track); } }, { passive: true });
    window.addEventListener('resize', track);
    track();

    // ── URLをコピー
    var share = document.getElementById('share');
    share.addEventListener('click', function () {
        var done = function () { share.textContent = 'コピーしました'; setTimeout(function () { share.textContent = 'この本のURLをコピー'; }, 2000); };
        if (navigator.clipboard) navigator.clipboard.writeText(location.href.split('#')[0]).then(done);
    });
})();
</script>
</body>
</html>
