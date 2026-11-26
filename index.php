<?php
require __DIR__ . '/partials/book.php';

$files = glob('data/*.json') ?: [];
usort($files, fn($a, $b) => filemtime($b) - filemtime($a));

$novels = [];
foreach ($files as $file) {
    $data = json_decode(file_get_contents($file), true);
    if (!$data) continue;
    $data['id']      = basename($file, '.json');
    $clean           = preg_replace('/━+.*?━+/su', '', $data['story'] ?? '');
    $data['chars']   = mb_strlen($clean) + mb_strlen($data['happy_end'] ?? '') + mb_strlen($data['bad_end'] ?? '');
    $data['palette'] = book_palette($data['id']);
    $data['date']    = !empty($data['created_at']) ? date('Y年n月j日', strtotime($data['created_at'])) : '';
    $novels[] = $data;
}
$total = count($novels);
$page_title = '人生小説 ― あなたの人生を、一冊の小説に';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
function kanji_num(int $n): string {
    $d = ['〇','一','二','三','四','五','六','七','八','九'];
    if ($n < 10) return $d[$n];
    if ($n < 20) return '十' . ($n % 10 ? $d[$n % 10] : '');
    if ($n < 100) return $d[intdiv($n, 10)] . '十' . ($n % 10 ? $d[$n % 10] : '');
    return (string)$n;
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
<?php include __DIR__ . '/partials/head.php'; ?>
<style>
    .wrap { max-width: 1240px; margin: 0 auto; padding: 0 clamp(20px, 5vw, 48px); }

    /* ==================== 水面（ヒーロー） ==================== */
    .hero {
        position: relative;
        max-width: 1240px;
        margin: 22px auto 0;
        width: calc(100% - 2 * clamp(20px, 5vw, 48px));
        height: clamp(620px, calc(100svh - 120px), 900px);
        box-shadow: 0 0 0 1px rgba(29,27,26,.15), 0 30px 60px -40px rgba(29,27,26,.45);
        touch-action: pan-y;
    }
    .hero canvas { cursor: crosshair; }

    .hero .cover-slip {
        position: absolute;
        z-index: 2;
        top: clamp(34px, 7%, 70px);
        right: clamp(28px, 8%, 110px);
        padding: 44px 34px 40px;
        display: flex;
        flex-direction: row-reverse;
        gap: 6px;
    }
    .hero h1 {
        writing-mode: vertical-rl;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: clamp(40px, min(6.4vh, 5vw), 70px);
        line-height: 1.32;
        letter-spacing: .03em;
        white-space: nowrap;
    }
    .hero h1 span { display: block; }
    .hero h1 .lower { padding-top: 2.4em; }
    .hero h1 .p { display: inline; color: var(--shu); }
    .hero .cover-slip .seal {
        position: absolute;
        left: 22px; bottom: 26px;
        font-size: 12px;
        transform: rotate(-6deg);
    }

    /* 蔵書票のような紙片 */
    .bookplate {
        position: absolute;
        z-index: 2;
        left: clamp(24px, 5%, 64px);
        bottom: clamp(24px, 6%, 64px);
        width: min(440px, calc(100% - 48px));
        padding: 34px 36px 32px;
        background: var(--fiber), var(--kami-hi);
        box-shadow: inset 0 0 0 1px var(--sumi), inset 0 0 0 5px var(--kami-hi), inset 0 0 0 6px var(--kei), 0 18px 40px -22px rgba(29,27,26,.55);
    }
    .bookplate p {
        font-family: var(--mincho);
        font-size: 1.02rem;
        line-height: 2.05;
    }
    .bookplate p + p { margin-top: .6em; color: var(--usuzumi); font-size: .92rem; }
    .bookplate .acts { display: flex; flex-wrap: wrap; align-items: center; gap: 16px 26px; margin-top: 26px; }

    .hint {
        position: absolute;
        z-index: 2;
        left: clamp(24px, 5%, 64px);
        top: clamp(22px, 5%, 48px);
        font-family: var(--hand);
        font-size: .95rem;
        color: var(--ai);
        transform: rotate(-3deg);
        pointer-events: none;
        line-height: 1.6;
        background: rgba(239,237,231,.72);
        padding: 4px 10px;
    }
    .hint::before { content: '〰 '; color: var(--shu); }

    /* ==================== 一冊ができるまで ==================== */
    .making { margin-top: clamp(100px, 14vh, 170px); }
    .sec-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
        gap: 30px;
        margin-bottom: clamp(36px, 6vh, 60px);
    }
    .sec-head h2 {
        font-family: var(--mincho);
        font-weight: 800;
        font-size: clamp(1.9rem, 4vw, 3rem);
        letter-spacing: .04em;
        line-height: 1.3;
    }
    .sec-head p { font-family: var(--mincho); color: var(--usuzumi); max-width: 26em; line-height: 2; margin-top: 12px; }
    .sec-head .komochi { grid-column: 1 / -1; margin-top: 6px; }
    .sec-head .count { font-family: var(--mincho); font-size: .95rem; color: var(--usuzumi); white-space: nowrap; }
    .sec-head .count b { font-weight: 800; color: var(--sumi); font-size: 1.15rem; margin: 0 2px; }

    .steps {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: clamp(24px, 3.5vw, 48px);
        list-style: none;
    }
    .steps li { display: flex; flex-direction: column; }
    .steps .ex { position: relative; height: 330px; margin-bottom: 26px; }
    .steps h3 {
        display: flex;
        align-items: baseline;
        gap: 12px;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: 1.45rem;
        letter-spacing: .06em;
        padding-bottom: 10px;
        border-bottom: 1px solid var(--sumi);
        margin-bottom: 12px;
    }
    .steps h3 .n { font-size: .95rem; color: var(--shu); }
    .steps p { font-family: var(--mincho); line-height: 2; font-size: .96rem; }

    /* 其の一：原稿用紙に手書き */
    .ex-genko {
        position: absolute; inset: 0;
        background:
            linear-gradient(to right, rgba(184,53,44,.32) 1px, transparent 1px) 20px 22px / 22px 34px,
            linear-gradient(to bottom, rgba(184,53,44,.32) 1px, transparent 1px, transparent 27px, rgba(184,53,44,.32) 27px, rgba(184,53,44,.32) 28px, transparent 28px) 0 22px / 100% 34px,
            var(--fiber), #fbfaf6;
        background-repeat: repeat;
        box-shadow: inset 0 0 0 1px rgba(184,53,44,.5), 0 14px 26px -18px rgba(29,27,26,.5);
        transform: rotate(-1.6deg);
        padding: 22px 20px;
        overflow: hidden;
    }
    .ex-genko p {
        font-family: var(--hand);
        font-size: 19px;
        line-height: 34px;
        letter-spacing: 3px;
        color: #2a2b33;
        padding-top: 4px;
    }
    .ex-genko .ins { color: var(--ai); }
    .ex-genko s { text-decoration-color: #2a2b33; text-decoration-thickness: 2px; }

    /* 其の二：校正刷りに朱の赤字 */
    .ex-proof {
        position: absolute; inset: 0;
        background: var(--fiber), #fbfaf6;
        box-shadow: inset 0 0 0 1px var(--kei), 0 14px 26px -18px rgba(29,27,26,.5);
        transform: rotate(1.2deg);
        padding: 30px 26px 26px 26px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 92px;
        gap: 14px;
    }
    .ex-proof .galley {
        font-family: var(--mincho);
        font-size: 14.5px;
        line-height: 2.15;
        text-indent: 1em;
    }
    .ex-proof .mk { position: relative; }
    .ex-proof .circ { border: 1.5px solid var(--shu); border-radius: 50% 46% 52% 48%; padding: 0 3px; margin: 0 -4px; }
    .ex-proof .del { text-decoration: line-through; text-decoration-color: var(--shu); text-decoration-thickness: 1.5px; }
    .ex-proof .add { font-family: var(--hand); color: var(--shu); font-size: 13px; position: relative; top: -.9em; margin: 0 1px; }
    .ex-proof .margin {
        border-left: 1px dashed rgba(184,53,44,.5);
        padding-left: 12px;
        font-family: var(--hand);
        color: var(--shu);
        font-size: 13.5px;
        line-height: 1.7;
        display: flex;
        flex-direction: column;
        gap: 22px;
    }
    .ex-proof .margin span { transform: rotate(-2deg); display: block; }

    /* 其の三：製本された一冊 */
    .ex-book { position: absolute; inset: 0; display: grid; place-items: center; }

    /* ==================== 書架（面陳） ==================== */
    .library { margin-top: clamp(100px, 14vh, 170px); }
    .ledge {
        position: relative;
        display: flex;
        align-items: flex-end;
        gap: clamp(22px, 3vw, 40px);
        padding: 30px 10px 0;
        overflow-x: auto;
        overflow-y: visible;
        scrollbar-width: thin;
        scrollbar-color: var(--kei) transparent;
    }
    .ledge::after { content: ''; flex: 0 0 1px; }
    .ledge-board {
        height: 16px;
        background: var(--sumi);
        box-shadow: 0 1px 0 rgba(255,255,255,.08) inset, 0 18px 24px -12px rgba(29,27,26,.6);
        position: relative;
    }
    .ledge-board::before {
        content: '';
        position: absolute; left: 0; right: 0; top: -1px;
        border-top: 1px solid var(--kami-hi);
        opacity: .2;
    }
    .shelf-item { flex: none; padding-bottom: 0; }
    .shelf-item .tome { --w: clamp(150px, 15vw, 190px); }
    .shelf-item .tome:hover, .shelf-item .tome:focus-visible {
        transform: translateY(-12px) rotate(-1deg);
    }
    .shelf-item .meta {
        margin-top: 14px;
        font-family: var(--mincho);
        font-size: .8rem;
        color: var(--usuzumi);
        display: flex;
        flex-direction: column;
        line-height: 1.7;
        white-space: nowrap;
        width: clamp(150px, 15vw, 190px);
        padding-bottom: 12px;
    }
    .ledge-wrap { position: relative; }

    .empty-tome {
        width: clamp(150px, 15vw, 190px);
        aspect-ratio: 1 / 1.42;
        border: 1.5px dashed var(--usuzumi);
        display: grid;
        place-items: center;
        text-align: center;
        font-family: var(--mincho);
        color: var(--usuzumi);
        text-decoration: none;
        line-height: 2;
        margin-bottom: 12px;
    }
    .empty-tome:hover { color: var(--shu); border-color: var(--shu); }

    @media (max-width: 900px) {
        .steps { grid-template-columns: 1fr; }
        .steps .ex { height: 300px; max-width: 420px; }
    }
    @media (max-width: 700px) {
        .hero { height: auto; min-height: calc(100svh - 100px); display: flex; flex-direction: column; padding: 26px 16px 16px; gap: 22px; }
        .hero .cover-slip, .bookplate, .hint { position: relative; inset: auto; }
        .hero .cover-slip { align-self: flex-end; padding: 30px 20px 26px; }
        .hero .cover-slip .seal { left: -14px; bottom: 18px; font-size: 10px; }
        .hero h1 { font-size: clamp(28px, 8vw, 40px); }
        .hint { align-self: flex-start; margin-top: auto; text-align: left; transform: rotate(-2deg); font-size: .85rem; }
        .bookplate { width: 100%; padding: 24px 20px; }
        .sec-head { grid-template-columns: 1fr; }
    }
</style>
</head>
<body>
<?php include __DIR__ . '/partials/prologue.php'; ?>

<header class="masthead">
    <div class="inner">
        <a class="brand" href="index.php"><span class="seal">人生<br>小説</span><b>人生小説</b><small>墨流し製本所</small></a>
        <nav>
            <a href="index.php" aria-current="page">書架</a>
            <a href="create.php">書く</a>
        </nav>
    </div>
    <div class="komochi"></div>
</header>

<main>
    <section class="hero marbled" id="hero" aria-label="はじめに">
        <canvas id="water" aria-hidden="true"></canvas>

        <div class="cover-slip daisen">
            <h1><span>あなたの人生を<span class="p">、</span></span><span class="lower">一冊の小説に<span class="p">。</span></span></h1>
            <span class="seal" aria-hidden="true">人生<br>小説</span>
        </div>

        <div class="bookplate">
            <p>思い出すままに書いた、まとまりのない言葉でかまいません。起きたことはそのままに、一篇の短編小説に仕立てて綴じます。</p>
            <p>見返しには、一冊ごとに違う墨流しを。巻末にはハッピーエンドとバッドエンドを。</p>
            <div class="acts">
                <a href="create.php" class="btn ink"><span class="seal">書</span>物語を書きはじめる</a>
                <a href="#library" class="link">書架を見る</a>
            </div>
        </div>

        <p class="hint" aria-hidden="true">水面をなぞると、墨が流れます。<br>触れると、一滴。</p>
    </section>

    <section class="library wrap" id="library" aria-labelledby="library-title">
        <div class="sec-head">
            <div>
                <h2 id="library-title">書架</h2>
                <p>ここに並ぶのは、だれかが実際に歩いてきた人生です。</p>
            </div>
            <div class="count"><?= $total ? '収蔵<b>' . kanji_num($total) . '</b>冊' : 'まだ一冊もありません' ?></div>
            <div class="komochi"></div>
        </div>

        <div class="ledge-wrap">
            <div class="ledge">
                <?php foreach ($novels as $n): ?>
                    <div class="shelf-item">
                        <a class="tome" href="view.php?id=<?= e($n['id']) ?>" aria-label="<?= e(($n['title'] ?? '') . '　' . ($n['author'] ?? '') . ' 著') ?>">
                            <span class="marbled"><canvas data-marble="<?= e($n['id']) ?>" data-palette="<?= e($n['palette']) ?>"></canvas></span>
                            <span class="daisen"><span class="t" style="--len:<?= title_len($n['title'] ?? '') ?>"><?= e($n['title'] ?? '') ?></span><span class="a"><?= e($n['author'] ?? '') ?></span></span>
                            <span class="obi"><strong><?= e(($n['tagline'] ?? '') ?: ($n['title'] ?? '')) ?></strong><small><?= e(($n['genre'] ?? '') ?: '短編') ?>　約<?= number_format($n['chars']) ?>字</small></span>
                        </a>
                        <div class="meta"><span><?= e($n['author'] ?? '') ?> 著</span><span><?= e($n['date']) ?></span></div>
                    </div>
                <?php endforeach; ?>
                <div class="shelf-item">
                    <a class="empty-tome" href="create.php"><span>ここに<br>あなたの<br>一冊を</span></a>
                    <div class="meta">&nbsp;</div>
                </div>
            </div>
            <div class="ledge-board" aria-hidden="true"></div>
        </div>
    </section>
    <section class="making wrap" aria-labelledby="making-title">
        <div class="sec-head">
            <div>
                <h2 id="making-title">一冊ができるまで</h2>
                <p>あなたが書くのは、思い出したことだけ。あとは編集者と製本所が引き受けます。</p>
            </div>
            <div class="komochi"></div>
        </div>
        <ol class="steps">
            <li>
                <div class="ex" aria-hidden="true">
                    <div class="ex-genko">
                        <p>小さい頃は親が厳しくて、毎日のように怒られていた。中学では<s>ともだち</s><span class="ins">友達</span>ができず、学校へ行けない日が続いた。高校で、はじめて好きな人ができた。</p>
                    </div>
                </div>
                <h3><span class="n">其の一</span>書く</h3>
                <p>思い出した順に、原稿用紙へ。断片でも、順番がばらばらでもかまいません。</p>
            </li>
            <li>
                <div class="ex" aria-hidden="true">
                    <div class="ex-proof">
                        <div class="galley">
                            父の声が、部屋の壁を<span class="del">大きく</span>震わせる。<span class="circ">「お前は何をやってもダメだ」</span>。僕は身をすくめ、謝ることしかできなかった。<span class="add">∧冬の朝</span>あの頃、僕の世界はいつも暗く、父の怒鳴り声が太陽を遮っていた。
                        </div>
                        <div class="margin">
                            <span>このとき、何歳でしたか？</span>
                            <span>言い返したかった言葉は？</span>
                            <span>季節を入れたい</span>
                        </div>
                    </div>
                </div>
                <h3><span class="n">其の二</span>答える</h3>
                <p>編集者が原稿を読み、物語に足りないところだけを質問します。答えるほど、場面が鮮やかになります。</p>
            </li>
            <li>
                <div class="ex" aria-hidden="true">
                    <div class="ex-book">
                        <span class="tome" style="--w:200px">
                            <span class="marbled"><canvas data-marble="sample-making" data-palette="ai"></canvas></span>
                            <span class="daisen"><span class="t" style="--len:6">あなたの一冊</span><span class="a">著者名</span></span>
                            <span class="obi"><strong>帯には、この物語のひとこと</strong><small>ハッピーエンド／バッドエンド収録</small></span>
                        </span>
                    </div>
                </div>
                <h3><span class="n">其の三</span>製本</h3>
                <p>事実はそのままに、一篇の短編小説として綴じます。見返しの墨流しは、その一冊だけの模様です。</p>
            </li>
        </ol>
    </section>

</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<script>
(function () {
    // 水面：ページを開くたびに違う模様。なぞると流れ、触れると一滴落ちる
    var cv = document.getElementById('water');
    var water = cv._marble = new Marble(cv, { palette: 'sumi', maxLen: 3.5 });
    var plan = water.compose(Math.floor(Math.random() * 1e6), { centers: 5, rings: 22, size: 0.6, swirls: 2, specks: 6, blows: 1 });
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var root = document.documentElement;

    function begin() {
        if (reduce) water.render(plan);
        else water.play(plan, { dropSpan: 1400, grow: 520, swirlAt: 0.85, swirlDur: 1400 });
    }
    // 入場演出があるときは、頁がめくれたあとに墨を落としはじめる
    if (root.classList.contains('prologue-on') && document.getElementById('prologue')) {
        water.render(plan.slice(0, Math.floor(plan.length * 0.25)));
        var rest = plan.slice(Math.floor(plan.length * 0.25));
        document.addEventListener('prologue:done', function () {
            if (reduce) water.render(rest); else water.play(rest, { dropSpan: 1100, grow: 520, swirlAt: 0.8, swirlDur: 1400 });
        }, { once: true });
    } else {
        begin();
    }
    if (!reduce) water.interactive(document.getElementById('hero'));

    var t;
    window.addEventListener('resize', function () {
        clearTimeout(t);
        t = setTimeout(function () { water.resize(); water.redraw(); }, 150);
    });

    // 縦ホイールで書架を横に送る
    var ledge = document.querySelector('.ledge');
    ledge.addEventListener('wheel', function (e) {
        if (ledge.scrollWidth <= ledge.clientWidth || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
        var atStart = ledge.scrollLeft <= 0 && e.deltaY < 0;
        var atEnd = ledge.scrollLeft + ledge.clientWidth >= ledge.scrollWidth - 1 && e.deltaY > 0;
        if (atStart || atEnd) return;
        e.preventDefault();
        ledge.scrollLeft += e.deltaY;
    }, { passive: false });
})();
</script>
</body>
</html>
