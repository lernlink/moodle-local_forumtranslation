# Automatic forum translation (local_forumtranslation)

Automatic, per-forum AI translation of forum posts for Moodle 4.5+.
Trainers enable translation per forum; each participant picks an
individual target language. German, English, Spanish, Italian and French
are active by default; administrators can activate any other DeepL target
language in the plugin settings. Posts not written in the chosen language
are translated asynchronously via ad-hoc tasks and cached.

Developed by lern.link GmbH (Moodle Premium Partner).

## Features

- Per-forum activation by trainers, global default by admins
- Individual target language per user (global user preference)
- Two backends: the Moodle AI subsystem (`core_ai`, uses whichever AI
  provider the site has configured, e.g. OpenAI, Azure OpenAI, Ollama)
  and DeepL Pro
- Automatic source language detection
- Pseudonymisation of personal data (e-mail, phone, IBAN, participant
  names) before content is sent to external services
- Translation cache (multiple target languages per post)
- One-time info dialog, hint banner, original/translation toggle
- WCAG 2.1 AA accessible UI
- GDPR: privacy notice, request logging, cache purge, Privacy API

## Requirements

- Moodle 4.5+ (tested up to 5.1)
- PHP 8.2+ (PHP 8.1 is end-of-life and no longer receives security fixes)
- For the Moodle AI subsystem backend: an enabled AI provider that
  supports the "Generate text" action
- For DeepL: a DeepL Pro API key

## Installation

1. Copy this directory to `local/forumtranslation` in your Moodle root.
2. Visit Site administration → Notifications to install.
3. Configure the plugin under Site administration → Plugins → Local
   plugins → Automatic forum translation.

## Documentation

See [docs/user-stories.md](docs/user-stories.md) for the full
requirements specification (German).

## License

GNU GPL v3 or later — see <https://www.gnu.org/licenses/>.
