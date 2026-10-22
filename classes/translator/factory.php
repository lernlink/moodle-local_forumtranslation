<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_forumtranslation\translator;

/**
 * Factory returning the translator configured by the administrator (US-001).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class factory {
    /** @var translator_interface|null Backend injected by unit tests. */
    private static ?translator_interface $testtranslator = null;

    /**
     * Create the configured translator backend.
     *
     * @return translator_interface The configured backend instance.
     * @throws \moodle_exception If the configured backend is unknown.
     */
    public static function create(): translator_interface {
        if (defined('PHPUNIT_TEST') && PHPUNIT_TEST && self::$testtranslator !== null) {
            return self::$testtranslator;
        }
        $service = get_config('local_forumtranslation', 'service') ?: 'coreai';
        return match ($service) {
            'coreai' => new coreai_translator(),
            'deepl' => new deepl_translator(),
            default => throw new \moodle_exception('errornoprovider', 'local_forumtranslation'),
        };
    }

    /**
     * Inject a fake translator backend for unit tests.
     *
     * @param translator_interface|null $translator Backend to return from create(), null to reset.
     * @return void
     * @throws \coding_exception If called outside the PHPUnit environment.
     */
    public static function phpunit_set_translator(?translator_interface $translator): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('phpunit_set_translator() is only available in unit tests');
        }
        self::$testtranslator = $translator;
    }
}
