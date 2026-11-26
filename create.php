<?php $page_title = '書く ― 人生小説'; ?>
<!DOCTYPE html>
<html lang="ja">
<head>
<?php include __DIR__ . '/partials/head.php'; ?>
<style>
    .desk { max-width: 1240px; margin: 0 auto; padding: clamp(46px, 8vh, 90px) clamp(20px, 5vw, 48px) 0; }

    .desk-head { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 30px; align-items: end; }
    .desk-head h1 { font-family: var(--mincho); font-weight: 800; font-size: clamp(2rem, 4.4vw, 3.3rem); line-height: 1.4; letter-spacing: .02em; }
    .desk-head p { margin-top: 14px; font-family: var(--mincho); color: var(--usuzumi); line-height: 2; max-width: 32em; }
    .desk-head .komochi { grid-column: 1 / -1; margin: 18px 0 50px; }

    /* 工程：其の一 書く／其の二 答える／其の三 製本（今の工程に圏点） */
    .process { display: flex; gap: 30px; list-style: none; font-family: var(--mincho); }
    .process li { display: flex; align-items: baseline; gap: 6px; color: #aaa49b; font-weight: 700; font-size: 1.05rem; letter-spacing: .06em; transition: color .3s; }
    .process li .n { font-size: .72rem; font-weight: 500; }
    .process li .n::before { content: '其の'; }
    .process li.on { color: var(--sumi); }
    .process li.on .w { -webkit-text-emphasis: filled sesame var(--shu); text-emphasis: filled sesame var(--shu); -webkit-text-emphasis-position: over right; text-emphasis-position: over right; }
    .process li.on .n { color: var(--shu); }
    .process li.done { color: var(--usuzumi); }
    .process li.done .w { text-decoration: line-through; text-decoration-color: var(--shu); }

    .table { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: clamp(36px, 5vw, 80px); align-items: start; }

    /* ---------- 原稿 ---------- */
    .field { display: grid; grid-template-columns: minmax(0, 1fr) 3em; gap: 26px; padding-bottom: 44px; }
    .field > .label {
        writing-mode: vertical-rl;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: 1.2rem;
        letter-spacing: .14em;
        justify-self: end;
        padding: 14px 8px;
        background: var(--sumi);
        color: var(--kami-hi);
        height: max-content;
    }
    .note { font-family: var(--hand); font-size: .98rem; color: var(--ai); line-height: 1.8; margin-bottom: 14px; }

    .signature input {
        width: 100%;
        background: transparent;
        border: none;
        border-bottom: 1px solid var(--sumi);
        padding: 8px 2px;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: 1.8rem;
        letter-spacing: .12em;
        color: var(--sumi);
        border-radius: 0;
    }
    .signature input::placeholder { color: #c3bdb3; font-weight: 500; }
    .signature input:focus { outline: none; border-bottom: 2px solid var(--shu); padding-bottom: 7px; }

    .genko-sheet {
        position: relative;
        background: var(--fiber), #fbfaf6;
        padding: 26px 22px 14px;
        box-shadow: 0 0 0 1px rgba(29,27,26,.12), 0 24px 40px -26px rgba(29,27,26,.5);
    }
    .genko-sheet::before {
        content: '原稿用紙';
        position: absolute; top: 6px; right: 22px;
        font-family: var(--mincho); font-size: .7rem; color: rgba(184,53,44,.7); letter-spacing: .3em;
    }
    .genko {
        --cell: 20px;
        --row: 40px;
        display: block;
        width: 100%;
        min-height: calc(var(--row) * 12);
        resize: vertical;
        font-family: var(--hand);
        font-size: var(--cell);
        line-height: var(--row);
        letter-spacing: 0;
        color: #2a2b33;
        padding: 0 var(--cell);
        border: 1.5px solid rgba(184,53,44,.7);
        border-radius: 0;
        background-color: transparent;
        background-image:
            linear-gradient(to bottom, #fbfaf6 0 5px, transparent 5px calc(var(--row) - 5px), #fbfaf6 calc(var(--row) - 5px)),
            linear-gradient(to bottom, transparent 5px, rgba(184,53,44,.45) 5px 6px, transparent 6px calc(var(--row) - 6px), rgba(184,53,44,.45) calc(var(--row) - 6px) calc(var(--row) - 5px), transparent calc(var(--row) - 5px)),
            linear-gradient(to right, rgba(184,53,44,.24) 1px, transparent 1px);
        background-size: 100% var(--row), 100% var(--row), var(--cell) var(--row);
        background-position: 0 0, 0 0, var(--cell) 0;
        background-attachment: local;
    }
    .genko::placeholder { color: #b9b2a8; }
    .genko:focus { outline: none; border-color: var(--shu); }
    .genko-foot { display: flex; justify-content: space-between; margin-top: 10px; font-family: var(--mincho); font-size: .8rem; color: var(--usuzumi); }

    /* ---------- 校正刷り：編集者の赤字 ---------- */
    .proof-head { display: flex; align-items: baseline; gap: 16px; margin-bottom: 8px; }
    .proof-head h2 { font-family: var(--mincho); font-weight: 800; font-size: 1.6rem; }
    .proof-head small { font-family: var(--mincho); font-weight: 700; color: var(--shu); }
    .proof-sub { font-family: var(--mincho); color: var(--usuzumi); line-height: 2; margin-bottom: 30px; max-width: 36em; }
    .q {
        position: relative;
        display: grid;
        grid-template-columns: 3em minmax(0, 1fr);
        gap: 22px;
        padding: 28px 0 30px;
        border-top: 1px solid var(--kei);
    }
    .q .mark {
        writing-mode: vertical-rl;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: 1.05rem;
        letter-spacing: .12em;
        color: var(--kami-hi);
        background: var(--shu);
        padding: 10px 6px;
        height: max-content;
        justify-self: start;
    }
    .q .ask {
        font-family: var(--hand);
        font-weight: 600;
        font-size: 1.22rem;
        line-height: 1.75;
        color: var(--shu);
        margin-bottom: 12px;
        display: block;
    }
    .q textarea {
        width: 100%;
        min-height: 140px;
        resize: vertical;
        font-family: var(--mincho);
        font-size: 1.02rem;
        line-height: 36px;
        color: var(--sumi);
        border: none;
        border-radius: 0;
        padding: 0 2px;
        background: repeating-linear-gradient(to bottom, transparent 0 35px, var(--kei) 35px 36px);
        background-attachment: local;
    }
    .q textarea::placeholder { color: #b9b2a8; }
    .q textarea:focus { outline: none; background: repeating-linear-gradient(to bottom, transparent 0 35px, var(--sumi) 35px 36px); background-attachment: local; }
    .editor-note {
        margin-bottom: 18px;
        padding: 16px 20px;
        font-family: var(--hand);
        font-size: 1.1rem;
        color: var(--shu);
        background: rgba(184,53,44,.06);
        border-left: 3px solid var(--shu);
    }

    .actions { display: flex; justify-content: flex-end; margin-top: 10px; }
    .error {
        display: none;
        margin-bottom: 30px;
        padding: 14px 18px;
        font-family: var(--mincho);
        color: var(--shu);
        background: rgba(184,53,44,.07);
        border-left: 3px solid var(--shu);
        line-height: 1.8;
    }
    .error.show { display: block; }
    .step { display: none; }
    .step.show { display: block; }

    /* ---------- 右：仕上がりの見本 ---------- */
    .aside { position: sticky; top: 30px; }
    .aside .tome { --w: 100%; margin-bottom: 26px; }
    .aside .memo {
        position: relative;
        padding: 20px 20px 18px;
        background: #fbf6dc;
        font-family: var(--hand);
        font-size: .98rem;
        line-height: 1.85;
        color: #3c3a33;
        transform: rotate(1.2deg);
        box-shadow: 0 10px 18px -12px rgba(29,27,26,.45);
    }
    .aside .memo::before {
        content: '';
        position: absolute; top: -9px; left: 50%;
        width: 70px; height: 18px;
        transform: translateX(-50%) rotate(-3deg);
        background: rgba(205,199,189,.75);
    }
    .aside .memo b { font-weight: 600; color: var(--shu); }
    .aside .memo .from { display: block; text-align: right; margin-top: 8px; font-size: .88rem; color: var(--usuzumi); }
    .aside .cap { font-family: var(--mincho); font-size: .8rem; color: var(--usuzumi); text-align: center; margin: -14px 0 26px; }

    /* ---------- 製本中の水面 ---------- */
    #curtain {
        position: fixed; inset: 0;
        z-index: 900;
        display: none;
        perspective: 2600px;
        perspective-origin: 100% 50%;
    }
    #curtain.show { display: block; }
    #curtain .leaf { position: absolute; inset: 0; transform-origin: 100% 50%; transition: transform 1.1s cubic-bezier(.68,0,.25,1); }
    #curtain .water { position: absolute; inset: 0; }
    #curtain .slip {
        position: absolute;
        left: 50%; top: 50%;
        transform: translate(-50%, -50%);
        z-index: 3;
        width: clamp(120px, 15vh, 160px);
        height: clamp(320px, 50vh, 470px);
        display: flex;
        flex-direction: row-reverse;
        justify-content: center;
        align-items: flex-start;
        gap: 10px;
        padding: 32px 0 26px;
    }
    #curtain .msg {
        writing-mode: vertical-rl;
        white-space: nowrap;
        font-family: var(--mincho);
        font-weight: 800;
        font-size: clamp(1.15rem, 2.6vh, 1.45rem);
        letter-spacing: .12em;
        transition: opacity .45s;
    }
    #curtain .msg.fade { opacity: 0; }
    #curtain .sub {
        writing-mode: vertical-rl;
        white-space: nowrap;
        align-self: flex-end;
        font-family: var(--mincho);
        font-size: .8rem;
        letter-spacing: .24em;
        color: var(--usuzumi);
    }
    #curtain .slip .seal { position: absolute; left: -24px; bottom: 30px; font-size: 16px; opacity: 0; transform: scale(2) rotate(-10deg); }
    #curtain.bound .slip .seal { animation: bound .32s cubic-bezier(.3,1.5,.5,1) forwards; }
    #curtain.turn .leaf { transform: rotateY(112deg); }
    @keyframes bound { to { opacity: 1; transform: scale(1) rotate(-10deg); } }

    @media (max-width: 960px) {
        .table { grid-template-columns: minmax(0, 1fr); }
        .aside { position: static; display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 22px; align-items: start; order: -1; }
        .aside .tome { margin: 0; }
        .aside .cap { display: none; }
    }
    @media (max-width: 680px) {
        .desk-head { grid-template-columns: 1fr; }
        .process { gap: 18px; }
        .field { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        .field > .label { writing-mode: horizontal-tb; justify-self: start; padding: 4px 12px; grid-row: 1; }
        .field > :not(.label) { grid-row: 2; }
        .q { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .q .mark { writing-mode: horizontal-tb; padding: 2px 10px; }
        .aside { grid-template-columns: 120px minmax(0, 1fr); }
        .actions .btn { width: 100%; }
    }
</style>
</head>
<body>

<?php include __DIR__ . '/partials/prologue.php'; ?>

<header class="masthead">
    <div class="inner">
        <a class="brand" href="index.php"><span class="seal">人生<br>小説</span><b>人生小説</b><small>墨流し製本所</small></a>
        <nav>
            <a href="index.php">書架</a>
            <a href="create.php" aria-current="page">書く</a>
        </nav>
    </div>
    <div class="komochi"></div>
</header>

<main class="desk">
    <div class="desk-head">
        <div>
            <h1>あなたの人生を、<br>聞かせてください。</h1>
            <p>断片でも、順番がばらばらでもかまいません。読んだうえで、物語に足りないところだけを質問します。</p>
        </div>
        <ol class="process" aria-label="進み具合">
            <li id="p1" class="on"><span class="n">一</span><span class="w">書く</span></li>
            <li id="p2"><span class="n">二</span><span class="w">答える</span></li>
            <li id="p3"><span class="n">三</span><span class="w">製本</span></li>
        </ol>
        <div class="komochi"></div>
    </div>

    <div class="table">
        <div>
            <div class="error" id="error" role="alert"></div>

            <section class="step show" id="step1">
                <div class="field">
                    <div class="signature">
                        <p class="note">表紙と背に入る名前です。ペンネームでもかまいません。</p>
                        <input type="text" id="author" placeholder="田中 太郎" autocomplete="nickname" maxlength="24" aria-labelledby="l-author">
                    </div>
                    <span class="label" id="l-author">著者名</span>
                </div>

                <div class="field">
                    <div>
                        <p class="note">子どもの頃のこと、仕事、恋、夢、つまずいたこと。思い出した順に、事実だけを。</p>
                        <div class="genko-sheet">
                            <textarea class="genko" id="rough_story" aria-labelledby="l-story" placeholder="小さい頃は親が厳しくて、毎日のように怒られていた。中学では友達ができず、学校へ行けない日が続いた。高校で初めて恋人ができたけれど、卒業前に振られた。いまは小さな会社でなんとか働いている。"></textarea>
                        </div>
                        <div class="genko-foot"><span>書き直しは何度でも</span><span><span id="char-count">0</span>字</span></div>
                    </div>
                    <span class="label" id="l-story">これまでの人生</span>
                </div>

                <div class="actions">
                    <button class="btn ink" id="btn1" type="button" onclick="submitStep1()"><span class="seal">渡</span>原稿を編集者に渡す</button>
                </div>
            </section>

            <section class="step" id="step2">
                <div class="proof-head"><h2 id="title2">編集者からの質問</h2><small id="count2"></small></div>
                <p class="proof-sub" id="sub2">原稿を読んで、物語にするために聞いておきたいことを赤で書き込みました。思ったままに答えてください。</p>
                <div id="questions"></div>
                <div class="actions">
                    <button class="btn ink" id="btn2" type="button" onclick="submitStep2()"><span class="seal">渡</span>回答を渡す</button>
                </div>
            </section>
        </div>

        <aside class="aside" aria-label="仕上がりの見本">
            <span class="tome" aria-hidden="true">
                <span class="marbled"><canvas id="preview-marble" data-palette="sumi"></canvas></span>
                <span class="daisen"><span class="t" style="--len:6" id="preview-title">題名は製本で</span><span class="a" id="preview-author">あなた</span></span>
                <span class="obi"><strong id="preview-obi">あなたの人生の一冊</strong><small>ハッピーエンド／バッドエンド収録</small></span>
            </span>
            <p class="cap">名前を入れると、見返しの墨流しが決まります</p>
            <div class="memo">
                <b>上手に書こうとしなくて大丈夫です。</b>思い出したことを、そのまま。足りないところは、あとでこちらから質問します。
                <span class="from">担当編集より</span>
            </div>
        </aside>
    </div>
</main>

<?php include __DIR__ . '/partials/footer.php'; ?>

<div id="curtain" role="status" aria-live="polite">
    <div class="leaf">
        <div class="water marbled"><canvas id="curtain-water"></canvas></div>
        <div class="slip daisen">
            <span class="msg" id="curtain-msg">原稿を読んでいます</span>
            <span class="sub" id="curtain-sub">少々お待ちください</span>
            <span class="seal">製本</span>
        </div>
    </div>
</div>

<script>
let savedAuthor = '';
let savedStory  = '';
let allQA = [];
let currentQuestions = [];
let followupAsked = false;

const kanjiNum = n => {
    const d = ['〇','一','二','三','四','五','六','七','八','九'];
    if (n < 10) return d[n];
    if (n < 20) return '十' + (n % 10 ? d[n % 10] : '');
    return d[Math.floor(n / 10)] + '十' + (n % 10 ? d[n % 10] : '');
};

// ── 仕上がりの見本：名前から見返しの墨流しが決まる
const previewCanvas = document.getElementById('preview-marble');
let preview = null, previewSeed = '';
function paintPreview(seed) {
    if (seed === previewSeed && preview) return;
    previewSeed = seed;
    preview = new Marble(previewCanvas, { palette: ['sumi', 'ai', 'shu'][Marble.hash(seed) % 3], maxLen: 3 });
    preview.render(preview.compose(seed || 'jinsei'));
}
paintPreview('jinsei');
let nameTimer;
document.getElementById('author').addEventListener('input', e => {
    const v = e.target.value.trim();
    document.getElementById('preview-author').textContent = v || 'あなた';
    clearTimeout(nameTimer);
    nameTimer = setTimeout(() => paintPreview(v || 'jinsei'), 220);
});

// ── 文字数
const story = document.getElementById('rough_story');
story.addEventListener('input', () => {
    document.getElementById('char-count').textContent = Array.from(story.value.replace(/\s/g, '')).length.toLocaleString();
});

// ── 製本中の水面：待っている間、墨が一滴ずつ落ちていく
let water = null, dripTimer = null, msgTimer = null;
const curtainEl = document.getElementById('curtain');
function curtain(on, phrases, sub) {
    const m = document.getElementById('curtain-msg');
    clearInterval(msgTimer);
    clearInterval(dripTimer);
    if (!on) { curtainEl.classList.remove('show'); return; }
    m.textContent = phrases[0];
    document.getElementById('curtain-sub').textContent = sub;
    curtainEl.classList.add('show');
    if (!water) {
        water = new Marble(document.getElementById('curtain-water'), { palette: 'sumi', maxLen: 4 });
    }
    const pal = water.palette;
    let k = 0, centers = [[.25, .3], [.72, .62], [.3, .78], [.78, .22]].map(c => [c[0] * water.w, c[1] * water.h]);
    const base = Math.sqrt(water.w * water.h) * 0.021;
    dripTimer = setInterval(() => {
        // 同じ場所に墨と水を交互に落とす
        const c = centers[(k >> 1) % centers.length];
        const color = (k % 2) ? water.bg : (Math.random() < .06 ? pal.accent : pal.inks[(k >> 1) % pal.inks.length]);
        water.drop(c[0] + (Math.random() - .5) * 6, c[1] + (Math.random() - .5) * 6, base * (0.75 + Math.random() * 0.5), color, 900);
        if (k % 16 === 15) water.swirl(water.w * (.3 + Math.random() * .4), water.h * (.3 + Math.random() * .4), (Math.random() < .5 ? -1 : 1) * 1.2, Math.sqrt(water.w * water.h) * .25, 2600);
        k++;
    }, 200);
    if (phrases.length > 1) {
        let i = 0;
        msgTimer = setInterval(() => {
            m.classList.add('fade');
            setTimeout(() => { i = (i + 1) % phrases.length; m.textContent = phrases[i]; m.classList.remove('fade'); }, 450);
        }, 4200);
    }
}

function showError(msg) {
    const box = document.getElementById('error');
    box.textContent = msg;
    box.classList.add('show');
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
function clearError() { document.getElementById('error').classList.remove('show'); }

function setStep(n) {
    [1, 2, 3].forEach(i => { document.getElementById('p' + i).className = i < n ? 'done' : (i === n ? 'on' : ''); });
}

async function post(params) {
    const fd = new FormData();
    Object.entries(params).forEach(([k, v]) => fd.append(k, v));
    allQA.forEach(qa => { fd.append('questions[]', qa.q); fd.append('answers[]', qa.a); });
    const res = await fetch('api.php', { method: 'POST', body: fd });
    return res.json();
}

// ── 其の一：原稿を渡す
async function submitStep1() {
    clearError();
    const author = document.getElementById('author').value.trim();
    const text   = story.value.trim();
    if (!author) { showError('著者名を入れてください。'); document.getElementById('author').focus(); return; }
    if (!text)   { showError('これまでの人生を、ひとことでも書いてください。'); story.focus(); return; }

    savedAuthor = author;
    savedStory  = text;
    document.getElementById('btn1').disabled = true;
    curtain(true, ['原稿を読んでいます', '登場人物を書き出しています', '聞きたいことを選んでいます'], '少々お待ちください');

    try {
        const data = await post({ action: 'generate_questions', rough_story: text });
        if (data.error) { showError(data.error); return; }
        currentQuestions = data.questions;
        renderQuestions(currentQuestions, false);
    } catch (e) {
        showError('通信できませんでした。接続を確かめて、もう一度お試しください。');
    } finally {
        curtain(false);
        document.getElementById('btn1').disabled = false;
    }
}

function renderQuestions(questions, isFollowup) {
    const wrap = document.getElementById('questions');
    wrap.innerHTML = '';
    if (isFollowup) {
        const note = document.createElement('div');
        note.className = 'editor-note';
        note.textContent = 'ありがとうございます。あと少しだけ、物語の芯になるところを聞かせてください。';
        wrap.appendChild(note);
    }
    const offset = isFollowup ? allQA.length : 0;
    questions.forEach((q, i) => {
        const block = document.createElement('div');
        block.className = 'q';
        block.innerHTML = `<span class="mark">問${kanjiNum(offset + i + 1)}</span><div><label class="ask" for="ans${i}"></label><textarea id="ans${i}" placeholder="思ったままに"></textarea></div>`;
        block.querySelector('.ask').textContent = q;
        wrap.appendChild(block);
    });
    document.getElementById('title2').textContent = isFollowup ? 'もう少しだけ' : '編集者からの質問';
    document.getElementById('count2').textContent = isFollowup ? '' : `全${kanjiNum(questions.length)}問`;
    document.getElementById('sub2').textContent = isFollowup
        ? 'ここまでの回答を読んだうえでの、追加の質問です。'
        : '原稿を読んで、物語にするために聞いておきたいことを赤で書き込みました。思ったままに答えてください。';
    document.getElementById('btn2').lastChild.textContent = isFollowup ? '回答を渡して製本する' : '回答を渡す';

    document.getElementById('step1').classList.remove('show');
    document.getElementById('step2').classList.add('show');
    setStep(2);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ── 其の二：回答を渡す
async function submitStep2() {
    clearError();
    const answers = currentQuestions.map((_, i) => (document.getElementById('ans' + i)?.value || '').trim());
    const empty = answers.findIndex(a => !a);
    if (empty !== -1) {
        showError('まだ答えていない質問があります。');
        document.getElementById('ans' + empty).focus();
        return;
    }
    const before = allQA.length;
    currentQuestions.forEach((q, i) => allQA.push({ q, a: answers[i] }));
    document.getElementById('btn2').disabled = true;

    try {
        if (!followupAsked) {
            curtain(true, ['回答を読んでいます', '物語の骨組みを確かめています'], '少々お待ちください');
            const data = await post({ action: 'generate_followup', rough_story: savedStory });
            if (data.error) { allQA.length = before; showError(data.error); return; }
            followupAsked = true;
            if (data.need_more && data.questions && data.questions.length) {
                currentQuestions = data.questions;
                renderQuestions(currentQuestions, true);
                return;
            }
        }
        if (!(await generateNovel())) allQA.length = before;
    } catch (e) {
        allQA.length = before;
        showError('通信できませんでした。接続を確かめて、もう一度お試しください。');
    } finally {
        if (!curtainEl.classList.contains('bound')) curtain(false);
        document.getElementById('btn2').disabled = false;
    }
}

// ── 其の三：製本
async function generateNovel() {
    curtain(true, [
        '書き出しの一文を探しています',
        'あの日の情景を描いています',
        '会話を書き起こしています',
        'ハッピーエンドを書いています',
        'バッドエンドを書いています',
        '題名を考えています',
        '糸で綴じています',
    ], '一分ほどかかります');

    const data = await post({ action: 'generate_novel', author: savedAuthor, rough_story: savedStory });
    if (data.error) { showError(data.error); return false; }

    setStep(3);
    clearInterval(msgTimer);
    clearInterval(dripTimer);
    document.getElementById('curtain-msg').textContent = '製本しました';
    curtainEl.classList.add('bound');
    setTimeout(() => curtainEl.classList.add('turn'), 900);
    setTimeout(() => { window.location.href = 'view.php?id=' + encodeURIComponent(data.id); }, 1700);
    return true;
}
</script>
</body>
</html>
