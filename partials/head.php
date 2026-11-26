<?php
$page_title = $page_title ?? '人生小説';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#efede7">
<title><?= htmlspecialchars($page_title, ENT_QUOTES) ?></title>
<script>
// 外から訪れたときだけ入場演出を出す（サイト内の移動では出さない）
(function () {
    var d = document.documentElement, same = false;
    try { same = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch (e) {}
    if (location.search.indexOf('prologue=1') !== -1) same = false;
    d.classList.add(same ? 'no-prologue' : 'prologue-on');
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Shippori+Mincho+B1:wght@500;700;800&family=Klee+One:wght@400;600&family=Zen+Kaku+Gothic+New:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=7">
<script src="assets/marble.js?v=2"></script>
