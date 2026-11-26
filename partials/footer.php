<?php
$__count = count(glob(__DIR__ . '/../data/*.json') ?: []);
?>
<footer class="okuzuke-site" aria-label="奥付">
    <div class="box">
        <div class="name">人生小説</div>
        <dl>
            <dt>内容</dt><dd>あなたの人生を、事実はそのままに短編小説へ仕立てて綴じる書架</dd>
            <dt>収蔵</dt><dd><?= $__count ?>冊</dd>
            <dt>見返し</dt><dd>墨流し（一冊ごとに異なる模様）</dd>
            <dt>巻末</dt><dd>ハッピーエンド／バッドエンド</dd>
        </dl>
        <span class="seal">人生<br>小説</span>
    </div>
    <p class="fine">人生小説 墨流し製本所</p>
</footer>
