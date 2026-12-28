# BirchSeek for Craft CMS

Receives articles from [BirchSeek](https://birchseek.com) and saves them as entries.

BirchSeek writes SEO articles and checks each claim against its source. Article delivery needs a paid
BirchSeek plan.

## Requirements

Craft CMS 5.8 or later, PHP 8.2 or later, and a site that uses https.

## Installation

From the Plugin Store: search for "BirchSeek" and click **Install**.

With Composer:

```sh
composer require birchseek/craft-birchseek
php craft plugin/install birchseek
```

## Set up

1. In Craft, go to **Settings → Plugins → BirchSeek**.
2. In BirchSeek, add a **Webhook** connector with the endpoint URL from this page.
3. Paste the signing secret of the connector. To keep it out of the project config files, save it in
   an environment variable and type its name, for example `$BIRCHSEEK_SECRET`.
4. Select the section and entry type, the fields, the volume for images and the author. Save.
5. In BirchSeek, click **Send a test**.

## What it saves

| BirchSeek | Craft |
| --- | --- |
| Title | Title |
| Address | Slug. Craft adds a number to a slug that is taken |
| Text, tables, YouTube video | A CKEditor, Redactor or plain text field, or a Markdown field of another plugin |
| Summary | A plain text, CKEditor or Redactor field |
| Featured image with alt text | An assets field |
| Images in the text | Assets in the folder `birchseek` of the volume |
| Tags | Categories or tags. One that does not exist is made |
| SEO title, description, image | The SEO Settings field of SEOmatic, or plain text fields |
| Structured data | JSON-LD in the head of the entry page |

The text from BirchSeek starts with the title as an h1. The plugin takes this heading out, because the
page already has the title. It keeps a different h1.

CKEditor and Redactor fields get HTML. A plain text field gets Markdown or HTML, as you select. To
show the Markdown with its tables, use `{{ entry.myField|md('gfm') }}`.

When SEOmatic is not installed, the plugin also adds the description, the Open Graph tags and the
canonical link to the entry page. Turn off **Meta tags** when your templates have them.

On a multi-site install, an article goes to the site with its language.

## Updates of an article

New entries are disabled until you enable them. Turn on **Enable new entries** to publish them at once.

BirchSeek sends an article again after a refresh. The plugin then saves a new revision with the new
title, text, summary, images, SEO fields and structured data. It keeps the status, the author, the slug,
the post date, the tags and all other fields. When you delete the entry, the next delivery makes it
again.

## CKEditor fields

The entry page shows the full article. But when a person edits the entry, CKEditor removes the parts that
its toolbar has no button for. Add these buttons to the toolbar of the field: headings, lists, block
quote, table, image and media embed.

The YouTube videos of an article are on `www.youtube-nocookie.com`. The plugin adds this address to the
HTML Purifier rules of the CKEditor and Redactor fields that allow videos.

## Security

- A request needs a valid HMAC-SHA256 signature that is not older than 5 minutes.
- HTML goes through HTML Purifier. It takes out scripts, frames and event attributes. Only YouTube
  embeds from `www.youtube-nocookie.com` stay.
- The plugin gets images from `api.birchseek.com` only: https, no redirects, 10 MB at most, and only
  WebP, PNG, JPEG, GIF or AVIF. It makes no other external request.
- The settings page does not show the saved secret.

Report a security problem to contact@birchseek.com. Do not open a public issue.

## Problems

**Last delivery** in the settings shows the result of the last article. Errors are in `storage/logs`,
in the category `birchseek`.

- `401`: the secret is not the one of this connector, or the clock of the server is wrong.
- "Craft did not accept the entry": the message has the field that Craft refused, for example a required
  field with no value.
- An image still has an `api.birchseek.com` address: the copy failed. The next delivery tries again.

## Development

```sh
composer install
composer test
composer check-cs
composer phpstan
```

MIT license.
