<?php
set_time_limit(300);
ini_set('max_execution_time', 300);
ignore_user_abort(true);
header('Content-Type: application/json; charset=utf-8');

$config = is_file(__DIR__ . '/config.php') ? (require __DIR__ . '/config.php') : [];
$api_key            = $config['openai_api_key']     ?? (getenv('OPENAI_API_KEY')  ?: '');
$discord_webhook    = $config['discord_webhook']    ?? (getenv('DISCORD_WEBHOOK') ?: '');
$discord_view_url   = $config['discord_view_url']   ?? '';
$discord_create_url = $config['discord_create_url'] ?? '';

function getBaseUrl(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host  = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
    return $https . '://' . $host . $dir;
}

function extractJson(string $text): string {
    $text = preg_replace('/^```(?:json)?\s*/im', '', $text);
    $text = preg_replace('/```\s*$/im', '', $text);
    return trim($text);
}

function callGPT(string $prompt, string $apiKey, int $max_tokens = 2000): array {
    $body = [
        "model"           => "gpt-4.1-mini",
        "messages"        => [
            [
                "role"    => "system",
                "content" => "あなたは日本の実力派小説家です。素人が書いた荒削りな文章から、読者の心を動かす物語を引き出すのが得意です。JSONで回答を求められた場合は必ず有効なJSONのみを返してください。",
            ],
            ["role" => "user", "content" => $prompt],
        ],
        "max_tokens"      => $max_tokens,
        "temperature"     => 0.85,
        "response_format" => ["type" => "json_object"],
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_TIMEOUT        => 180,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $raw      = curl_exec($ch);
    $errno    = curl_errno($ch);
    $errmsg   = curl_error($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($errno) {
        return ['error' => "執筆の受付につながりませんでした。時間をおいてもう一度お試しください。（通信 #{$errno}）"];
    }

    $parsed = json_decode($raw, true);
    if (isset($parsed['error'])) {
        $msg = $parsed['error']['message'] ?? '不明なエラー';
        error_log("story api error {$httpcode}: {$msg}");
        return ['error' => "原稿を受け付けられませんでした。時間をおいてもう一度お試しください。（{$httpcode}）"];
    }

    $content = $parsed['choices'][0]['message']['content'] ?? null;
    if (!$content) {
        return ['error' => "原稿が白紙のまま戻ってきました。もう一度お試しください。（{$httpcode}）"];
    }

    return ['content' => extractJson($content)];
}

function discordEscape(string $s): string {
    return preg_replace('/([\\\\*_~`|>\[\]()])/u', '\\\\$1', $s);
}
function notifyDiscord(string $webhook, array $story, string $view_url, string $create_url): void {
    if (!$webhook || $webhook === 'YOUR_DISCORD_WEBHOOK_URL') return;

    $title   = $story['title']   ?? '無題';
    $author  = discordEscape($story['author'] ?? '');
    $tagline = discordEscape($story['tagline'] ?? '');
    $genre   = discordEscape($story['genre'] ?? '');
    $body    = preg_replace('/━+.*?━+/su', '', $story['story'] ?? '');
    $chars   = mb_strlen($body) + mb_strlen($story['happy_end'] ?? '') + mb_strlen($story['bad_end'] ?? '');

    $meta = array_filter([$genre, '約' . number_format($chars) . '字']);

    $description = ($tagline !== '' ? "> ***{$tagline}***\n\n" : '')
        . "**{$author}**　著\n"
        . implode('　／　', $meta) . "\n\n"
        . "**本を開く**\n{$view_url}\n\n"
        . "**書く**\n{$create_url}";

    $payload = [
        'username' => '人生小説',
        'embeds'   => [[
            'author'      => ['name' => '新刊が書架に並びました'],
            'title'       => "『{$title}』",
            'url'         => $view_url,
            'description' => $description,
            'color'       => 0xC0322A,
            'footer'      => ['text' => '人生小説　あなたの日々を綴る書架'],
            'timestamp'   => date('c'),
        ]],
    ];

    $ch = curl_init($webhook);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 10,
    ]);
    curl_exec($ch);
}

$action = $_POST['action'] ?? '';

if ($action === 'generate_questions') {
    $rough_story = trim($_POST['rough_story'] ?? '');
    if (!$rough_story) {
        echo json_encode(['error' => 'これまでの人生を、ひとことでも書いてください。']);
        exit;
    }

    $prompt = <<<PROMPT
あなたはプロの小説編集者です。
素人のユーザーが「これまでの人生」を下記のように書いてきました。

【ユーザーが書いた人生の記録】
{$rough_story}

このストーリーを読んで、以下を行ってください：

■ ステップ1：ストーリーを分析する
- どんな出来事・人物・感情が登場しているか把握する
- 小説として成立させるために何が不足しているかを見極める
  （例：登場人物の気持ち、出来事の背景、具体的な会話や情景、転換点、結末など）

■ ステップ2：質問を作る
質問の目的は「ユーザーが実際に歩んできた人生を、事実に忠実なまま、より豊かで面白い小説にすること」です。
固定のテンプレートや質問数に縛られず、このストーリーにとって本当に必要な質問だけを、必要なだけ作ってください。
（情報が少なければ5問程度、出来事が多く複雑なら12問程度になっても構いません。数を揃えるためだけの質問は絶対に足さないこと）

良い質問の例：
- 登場人物の感情や心理を深掘りする質問
- 重要な場面の具体的な描写（会話・情景・時期・場所）を引き出す質問
- 人生の転機・きっかけを明確にする質問
- 伏線や背景を補う質問
- 読者に伝えたいテーマ・メッセージを引き出す質問

悪い質問の例：
- ストーリーと無関係な「幼少期はどうでしたか？」のような固定テンプレート質問
- 「何歳ですか？」のような小説に不要な情報
- 数合わせのためだけの質問

JSON形式のみで出力（questions配列。数はストーリーの内容に応じて可変とする。以下は形式の例であり数の指定ではない）:
{"questions":["質問1","質問2","..."]}
PROMPT;

    $result = callGPT($prompt, $api_key, 1200);
    if (isset($result['error'])) {
        echo json_encode(['error' => $result['error']]);
        exit;
    }

    $data = json_decode($result['content'], true);
    if (empty($data['questions'])) {
        echo json_encode(['error' => '質問をうまく用意できませんでした。もう一度お試しください。']);
        exit;
    }

    echo json_encode(['questions' => array_values($data['questions'])]);
    exit;
}

if ($action === 'generate_followup') {
    $rough_story = trim($_POST['rough_story'] ?? '');
    $questions   = $_POST['questions'] ?? [];
    $answers     = $_POST['answers']   ?? [];

    $qa = '';
    foreach ($questions as $i => $q) {
        $a   = trim($answers[$i] ?? '（回答なし）');
        $qa .= 'Q' . ($i + 1) . ': ' . $q . "\nA: " . $a . "\n\n";
    }

    $prompt = <<<PROMPT
あなたはプロの小説編集者です。
以下は、ユーザーの人生の記録と、それを深掘りするためのこれまでのQ&Aです。

【元のストーリー】
{$rough_story}

【これまでのQ&A】
{$qa}

この情報だけで「事実に忠実で、かつ読者を引き込む面白い短編小説」を書けるか判断してください。

もし重要な感情・場面・転機・背景のいずれかがまだ曖昧で、小説の完成度を大きく左右すると思われる場合のみ、
それを補うための追加質問を2〜4問作ってください（本当に必要な場合のみ。無理に質問を増やさないこと）。
すでに十分な材料が揃っている場合は、追加質問は不要としてください。

固定のテンプレートは使わず、この物語特有の「まだ聞けていないこと」だけを聞いてください。

JSON形式のみで出力:
{"need_more": true または false, "questions": ["追加質問1", "追加質問2"]}
（need_more が false の場合、questions は空配列にする）
PROMPT;

    $result = callGPT($prompt, $api_key, 800);
    if (isset($result['error'])) {
        echo json_encode(['error' => $result['error']]);
        exit;
    }

    $data = json_decode($result['content'], true);
    $followup_questions = array_values($data['questions'] ?? []);
    echo json_encode([
        'need_more' => !empty($data['need_more']) && !empty($followup_questions),
        'questions' => $followup_questions,
    ]);
    exit;
}

if ($action === 'generate_novel') {
    $author      = trim($_POST['author'] ?? '名無し');
    $rough_story = trim($_POST['rough_story'] ?? '');
    $questions   = $_POST['questions'] ?? [];
    $answers     = $_POST['answers']   ?? [];

    $qa = '';
    foreach ($questions as $i => $q) {
        $a   = trim($answers[$i] ?? '（回答なし）');
        $qa .= 'Q' . ($i + 1) . ': ' . $q . "\nA: " . $a . "\n\n";
    }

    $prompt = <<<PROMPT
あなたは日本文学の賞を獲るレベルのプロ小説家です。
素人のユーザーが語った「実際の人生の出来事」と、編集者との「Q&A」をもとに、
事実に忠実でありながら、読者の心を強く動かす本格的な短編小説を完成させてください。

【元のストーリー（実際にあった/ある人生の出来事）】
{$rough_story}

【Q&A（ストーリーを深掘りした内容）】
{$qa}

━━ 執筆ルール ━━

■ 事実への忠実さ（最重要・絶対条件）:
- ユーザーが語った出来事・人物・結末を勝手に変えたり、なかったことを起きたことにしてはならない
- 自由に創作してよいのは「情景描写」「心理描写」「会話の再現」「比喩」など、事実を豊かに見せる表現のみ
- 事実そのものは変えず、伝え方（構成・視点・言葉選び）の力だけで「面白い小説」に仕上げること

■ story（現在の物語）:
- 2000字以上。ストーリーに合う視点（三人称または一人称）を選ぶ
- 説明から入らず、冒頭の一文で読者を引き込む
- 起承転結、あるいは伏線と回収を意識した構成にする
- 五感の描写・具体的な会話・間や沈黙も使い、感情の起伏を丁寧に描く
- Q&Aで得た情報を、事実を変えずに肉付けとして活かす
- 最後は必ず以下のセパレーター行で終えること（それ以降は書かない）:

\n\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n✦ ここから未来の物語が始まる ✦\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

■ happy_end / bad_end（未来の物語、いずれも1000字以上）:
- 現在の物語で描かれたテーマや伏線と呼応させ、地続きの未来として書く
- happy_end: 主人公が望む未来が叶った、具体的で生き生きとした場面
- bad_end: 主人公が恐れている未来が現実になった、読後に何かを考えさせる結末
- どちらも「ありえそうだ」と思わせる説得力と、感情を動かす力を持たせること

■ title:
- ストーリー全体を象徴する、詩的で忘れがたいタイトル

■ tagline:
- 本の帯に載るような、15字前後の一行キャッチコピー

■ genre:
- この物語を一言で表すジャンル・テーマ（例：再生、初恋、家族、挑戦、喪失と再生 など2〜6文字程度）

JSON形式のみで出力:
{"title":"タイトル","tagline":"一行キャッチコピー","genre":"ジャンル","story":"本文（セパレーター含む）","happy_end":"ハッピーエンド","bad_end":"バッドエンド"}
PROMPT;

    $result = callGPT($prompt, $api_key, 5000);
    if (isset($result['error'])) {
        echo json_encode(['error' => $result['error']]);
        exit;
    }

    $story = json_decode($result['content'], true);
    if (empty($story['title']) || empty($story['story'])) {
        echo json_encode(['error' => '原稿をうまく綴じられませんでした。もう一度お試しください。']);
        exit;
    }

    $story['author']     = $author;
    $story['created_at'] = date('Y-m-d H:i:s');

    if (!is_dir('data')) mkdir('data', 0755, true);
    $id = uniqid('story_');
    file_put_contents(
        'data/' . $id . '.json',
        json_encode($story, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
    );

    notifyDiscord($discord_webhook, $story, $discord_view_url, $discord_create_url);

    echo json_encode(['id' => $id]);
    exit;
}

echo json_encode(['error' => '不正なリクエストです (action=' . htmlspecialchars($action) . ')']);
