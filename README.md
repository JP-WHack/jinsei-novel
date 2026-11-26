<div align="center">

# 人生小説

**あなたへの問いから、一冊の物語を綴る AI 小説ジェネレーター**

![PHP](https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![OpenAI](https://img.shields.io/badge/OpenAI-GPT-412991?style=for-the-badge&logo=openai&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![License](https://img.shields.io/badge/License-MIT-3DA639?style=for-the-badge)

</div>

---

## 📖 概要

人生小説は、いくつかの問いに答えていくだけで、あなた自身を主人公にした短い物語を生成する Web アプリケーションです。回答をもとに OpenAI の言語モデルが文章を紡ぎ、和紙と墨をイメージした誌面に一冊の本として綴じられます。

---

## ✨ 主な機能

* **対話形式の問いかけ** — 回答に応じて追加の質問を重ね、物語の素材を集める
* **AI による物語生成** — 集めた回答からタイトルと本文を自動で生成
* **本としての表示** — 題簽・子持ち罫・朱の印をあしらった縦書き風の誌面
* **共有リンク** — 生成した物語を固有の URL で閲覧・共有
* **Discord 通知**（任意） — 新しい物語の完成を Webhook で通知

---

## 🛠️ 技術仕様

| 項目 | 詳細 |
|------|------|
| 言語 | PHP 8.0 以上 |
| 生成 | OpenAI Chat Completions API |
| フロントエンド | Vanilla JavaScript / CSS |
| データ保存 | ファイルベース（`data/*.json`） |
| 依存ライブラリ | なし |

---

## 📋 必要環境

* PHP 8.0 以上（cURL 拡張）
* OpenAI API キー
* `data/` ディレクトリへの書き込み権限

---

## 🚀 セットアップ

1. リポジトリを配置:

```bash
git clone https://github.com/JP-WHack/jinsei-novel.git
```

2. 設定ファイルを用意し、API キーを記入:

```bash
cp config.example.php config.php
```

```php
<?php
return [
    'openai_api_key'     => 'sk-...',   // 自分の OpenAI API キー
    'discord_webhook'    => '',          // 任意
    'discord_view_url'   => '',          // 任意
    'discord_create_url' => '',          // 任意
];
```

3. `data/` に書き込み権限を付与し、ブラウザでアクセスします。

> 🔑 `config.php` は `.gitignore` 対象です。API キーは環境変数 `OPENAI_API_KEY` からも読み込めます。

---

## 💻 使い方

1. トップページから「書く」を選ぶ
2. 表示される問いに順番に答える
3. 回答が揃うと物語が生成され、一冊の本として表示される
4. 発行された URL で物語を共有する

---

## 📁 ディレクトリ構成

```
jinsei/
├── index.php          トップ
├── create.php         問いかけ・生成画面
├── view.php           物語の閲覧
├── api.php            生成 API（OpenAI 連携）
├── config.example.php 設定テンプレート
├── partials/          共通パーツ（本・題字・奥付）
├── assets/            CSS / JS
└── data/              生成した物語（.gitignore 対象）
```

---

## 🔒 設定とキーの扱い

* API キーやトークンはコードに直接書かず、`config.php` または環境変数で渡してください
* 生成には OpenAI の API 利用料が発生します

---

## 📄 ライセンス

MIT License

---

<div align="center">
  <sub><i>あなたへの問いから、一冊の物語を。</i></sub><br>
  <sub>© 2026 <a href="https://github.com/JP-WHack">JP-WHack</a></sub>
</div>
