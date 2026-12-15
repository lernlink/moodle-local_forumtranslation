# Automatic forum translation (local_forumtranslation)

Automatic, per-forum machine translation of forum posts for Moodle.
Trainers enable translation per forum; each participant picks an
individual target language. Posts not written in that language are
translated in the background by ad-hoc tasks, cached and shown in place
of the original, with a switch back to the original text.

Developed at lern.link GmbH (Moodle Premium Partner) by Vadym Nersesov and
Lukas "MuLu" Müller (pseudonymisation layer).

## Features

- Per-forum activation by trainers, global default by admins
- Individual target language per participant (site-wide user preference)
- Two backends: the Moodle AI subsystem (`core_ai`, any enabled AI
  provider such as OpenAI, Azure OpenAI, Gemini, Ollama) and DeepL (Pro
  or Free API)
- Target languages: German, English, Spanish, Italian and French are
  active by default; any other DeepL target language (about 100,
  including regional variants such as en-us, pt-br, zh-hant) can be
  activated in the plugin settings
- Automatic source language detection
- Pseudonymisation of personal data (e-mail, phone, IBAN, IP addresses,
  external URLs, participant names) before content is sent to the
  external service; restored after translation
- Post subjects and discussion titles are translated too (discussion
  list, discussion heading, post headers); replies repeating the title
  ("Re: ...") reuse its translation. Can be switched off in the settings.
- Right-to-left target languages (Arabic, Hebrew, Persian, Urdu) are
  shown with the correct text direction
- Translation cache per post and language; edited posts are translated
  again, unchanged content never twice
- Cost control: retroactive translation limited to the newest posts of a
  forum, translation report with service usage and statistics
- One-time info dialog, optional hint banner, original/translation
  toggle, keyboard and screen-reader support
- GDPR: privacy notice, Privacy API (export and deletion of translations
  with the author's data), translations deleted with their posts, forums
  and courses, request logging via Moodle events, cache purge

## Requirements

- This plugin requires Moodle 5.3+. Sites on Moodle 4.5 to 5.2 use the
  `MOODLE_405_STABLE` branch (see "Moodle release support" below).
- PHP 8.3+ (the minimum of Moodle 5.3)
- **Cron running at least every minute.** Translations are performed by
  ad-hoc tasks. The forum page polls for finished translations for up to
  five minutes after a participant picks a language; with a slower cron
  the pending state remains until the page is reloaded.
- For the Moodle AI subsystem backend: an enabled AI provider instance
  that supports the "Generate text" action
- For DeepL: a DeepL API key (keys ending in `:fx` use the Free API
  endpoint automatically)

## Installation

1. Copy this directory to `local/forumtranslation` in your Moodle root
   (or add it as a git submodule).
2. Visit Site administration → Notifications to install.
3. Configure the plugin under Site administration → Plugins → Local
   plugins → Automatic forum translation.

## Configuration

### Translation service

- **Moodle AI subsystem**: uses whichever provider instance the site has
  enabled for "Generate text". Choose a model that reliably returns the
  requested JSON and keeps HTML intact; lightweight "lite" models proved
  unreliable. Note that the AI subsystem does not apply a timeout to
  provider requests: a provider that stops responding blocks the task
  runner until the request returns. Model availability, quotas and
  latency are governed by the provider account.
- **DeepL**: direct API calls with the configured key. DeepL preserves
  HTML (`tag_handling=html`) and honours the `translate="no"` markers the
  plugin uses for pseudonymisation placeholders.

### Target languages

Active languages are managed as chips in the settings; add a language
from the dropdown and remove one with its ×. At least two languages must
stay active. Participants see the languages sorted alphabetically in
their interface language, like Moodle's own language menu.

### Cost control

- **Posts translated retroactively per forum** (default 200): when a
  participant chooses a language, only the newest N posts of the forum
  are translated into it. New posts are always translated for all
  languages chosen by participants of the forum. Set 0 to translate the
  whole forum. Posts outside this window are translated on demand when a
  participant with a target language opens them.
- **Translation report** (Site administration → Plugins → Local plugins →
  Translation report): DeepL characters used in the current billing
  period (from the DeepL usage API), translations and characters sent per
  period and per language, queued tasks and the most recent failures with
  links to the posts, plus a button that queues all failed translations
  again after a configuration fix. With the AI subsystem backend the report links to
  Moodle's own AI usage report.
- Each translation is one request per post and language. DeepL bills per
  character of the pseudonymised source text, including requests that
  find the post already in the target language.

### Logging and retention

With **Log translation requests** enabled (default), the plugin triggers
the events `\local_forumtranslation\event\post_translated` and
`\local_forumtranslation\event\translation_failed` for every request.
The events contain the post, discussion and author ids, the languages
and the service name, never the post content. They are stored by the
site's log stores and are removed by the standard log retention (Site
administration → Plugins → Logging → Standard log → *Keep logs for*),
so no plugin-specific cleanup is needed. Translations themselves stay in
the cache until the post is deleted or the cache is purged; they are
covered by the Privacy API.

### Pseudonymisation

Enabled by default. Personal data in posts is replaced by placeholder
tokens before the text leaves the site and restored afterwards. Last
names of course participants are matched case-sensitively, so a
participant called "Koch" also masks the common noun in a post; disable
the "Course participant names" category if this is a problem for your
courses.

## Limitations

- Web interface only; the Moodle mobile app shows the original posts.
- Forum notification e-mails, the breadcrumb, the links to the previous
  and next discussion and search results show the original subject and
  text.
- A discussion that was split off keeps its own, untranslated title: its
  name differs from the subject of its first post.
- Translations are not included in course backups; they are created again
  after a restore.
- Translations appear on the forum pages (discussion list and
  discussions), not on the course page of the social format or in
  dashboard blocks.

## Moodle release support

This plugin is maintained for the most recent Moodle LTS release and the
LTS release before it. Each supported Moodle release has its own branch:

| Moodle      | Branch              | Plugin releases |
| ----------- | ------------------- | --------------- |
| 5.3         | `MOODLE_503_STABLE` | v5.3-rN         |
| 4.5 to 5.2  | `MOODLE_405_STABLE` | 1.3.x           |

New features go into `main`, which currently equals `MOODLE_503_STABLE`
and will move on to the next Moodle release. Sites that install the
plugin with git should follow the branch of their Moodle release. The
`MOODLE_405_STABLE` branch receives bug fixes only. Changes are listed in
[CHANGES.md](CHANGES.md).

## License

This plugin is free software: you can redistribute it and/or modify it
under the terms of the GNU General Public License as published by the
Free Software Foundation, either version 3 of the License, or (at your
option) any later version. The full text is in [LICENSE](LICENSE).
