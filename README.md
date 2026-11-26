# 人生小説

> いくつかの問いに答えるだけで、あなたを主人公にした物語が生まれる。

`PHP 8`&nbsp;&nbsp;`OpenAI`&nbsp;&nbsp;`MIT`

───────────────

## Overview

人生小説は、いくつかの問いに答えていくだけで、あなた自身を主人公にした短い物語を生成する Web アプリケーション。回答をもとに OpenAI の言語モデルが文章を紡ぎ、和紙と墨をイメージした誌面に一冊の本として綴じられる。

## Features

- 回答に応じて問いを重ね、物語の素材を集める対話形式
- 集めた回答からタイトルと本文を自動生成
- 題簽・子持ち罫・朱の印をあしらった縦書き風の誌面
- 固有の URL で閲覧・共有
- Discord Webhook による完成通知（任意）

## Requirements

- PHP 8.0 以上（cURL 拡張）
- OpenAI API キー
- `data/` への書き込み権限

## Setup

```bash
git clone https://github.com/JP-WHack/jinsei-novel.git
cp config.example.php config.php
```

`config.php` に API キーを記入する。`.gitignore` 対象なので公開されない。環境変数 `OPENAI_API_KEY` からも読み込める。

```php
<?php
return [
    'openai_api_key'     => 'sk-...',
    'discord_webhook'    => '',
    'discord_view_url'   => '',
    'discord_create_url' => '',
];
```

## Usage

トップページから「書く」を選び、表示される問いに順番に答える。回答が揃うと物語が生成され、一冊の本として表示される。発行された URL で共有できる。

## Notes

API キーやトークンはコードに直接書かず、`config.php` または環境変数で渡す。生成には OpenAI の API 利用料が発生する。

## License

MIT License — 誰でも自由に利用・改変・再配布できる。詳細は [LICENSE](LICENSE) を参照。

───────────────

<sub>MIT License · JP-WHack</sub>
