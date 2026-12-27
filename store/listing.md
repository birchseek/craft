# Craft Plugin Store

Craft Console: https://console.craftcms.com. The rules below were read on 2026-12-27.

## Form

Craft Console reads the name, handle, package name, license, developer and links from `composer.json`.

| Field | Text |
| --- | --- |
| Name | BirchSeek |
| Package name | birchseek/craft-birchseek |
| Handle | birchseek |
| Repository | https://github.com/birchseek/craft |
| License | MIT |
| Price | Free plugin, one edition. A free plugin cannot become a paid one later |
| Icon | `src/icon.svg`, square |
| Changelog path | CHANGELOG.md |
| Documentation URL | https://github.com/birchseek/craft/blob/main/README.md |
| Support email | contact@birchseek.com |
| Categories | SEO, Integrations, Content Entry (select the nearest ones in the form) |
| Keywords | seo, articles, content, structured data, webhook, seomatic, ckeditor |
| Screenshots | `screenshot-1-connection.png`, `screenshot-2-entries.png`, `screenshot-3-entry.png`, `screenshot-4-page.png` (2560 x 1600 px) |

### Short description

Receives SEO articles from BirchSeek and saves them as entries. Needs a paid BirchSeek plan.

### Long description (Markdown)

BirchSeek writes SEO articles and checks each factual claim against the page it cites. This plugin
receives each approved article and saves it as an entry in the section, entry type and fields that you
select.

**What it does**

- Saves the text in a CKEditor, Redactor or plain text field. A plain text field can get Markdown.
- Copies the images into a volume, with their alt text, and sets the featured image.
- Makes the categories or tags that do not exist yet.
- Fills the SEO Settings field of SEOmatic, or plain text fields for the SEO title and description.
- Adds the structured data (JSON-LD) to the head of the entry page.
- Updates the same entry when BirchSeek refreshes an article. It keeps the status, author, slug and
  tags that you set.

New entries are disabled by default, so that you read each article first.

**What you need**

A BirchSeek account with a paid plan, see [the prices](https://birchseek.com/pricing/), and a site that
uses https.

**Security and privacy**

Each delivery must have a valid signature. The plugin gets images from api.birchseek.com and makes no
other external request. It has no tracking.

## Test without a BirchSeek account

Type a secret such as `whsec_test` in the plugin settings, select an entry type and an author, and save.
Then send a signed article with Node.js 20 or later:

```sh
git clone https://github.com/birchseek/integrations && cd integrations
node tools/deliver.mjs --url https://YOUR-SITE/birchseek/deliver --secret whsec_test --event article
```

## Steps

1. Sign in to Craft Console and make an organization "BirchSeek".
2. In the organization, turn on **Plugin Store** features and accept the terms.
3. Connect GitHub: install the "Craft Plugin Store" app on the repository `birchseek/craft`.
4. **Plugin Store > Plugins > Add a plugin**: select the repository, fill in the form with the text above
   and upload the screenshots.
5. **Submit for approval**. The team answers in about one work day.
6. Optional: add the package at https://packagist.org/packages/submit, so that `composer require` works
   outside the Plugin Store. The README has this command, so do it before you submit.

## Release

The store reads Git tags. Tag `1.0.0` is on GitHub. For the next one, add a heading such as
`## 1.0.1 - 2027-01-15` to `CHANGELOG.md`, change the version in `src/webhook/Receiver.php`, and push a
new tag. `git archive --format=zip --prefix=birchseek/ -o dist/craft-birchseek-1.0.0.zip 1.0.0` makes a
package file.
