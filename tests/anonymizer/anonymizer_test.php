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

namespace local_forumtranslation\anonymizer;

/**
 * Unit tests for the personal-data pseudonymisation (US-016).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\anonymizer\anonymizer
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\anonymizer\anonymizer::class)]
final class anonymizer_test extends \advanced_testcase {
    /** @var anonymizer The anonymizer under test. */
    private anonymizer $anonymizer;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('anonymise', 1, 'local_forumtranslation');
        set_config('anonymisecategories', 'email,phone,iban,ips,exturls,participantnames', 'local_forumtranslation');
        $this->anonymizer = new anonymizer();
    }

    public function test_is_enabled_reflects_config(): void {
        set_config('anonymise', 1, 'local_forumtranslation');
        $this->assertTrue(anonymizer::is_enabled());
        set_config('anonymise', 0, 'local_forumtranslation');
        $this->assertFalse(anonymizer::is_enabled());
    }

    public function test_mask_replaces_email_and_keeps_map(): void {
        $html = '<p>Schreib mir an max@example.de.</p>';
        $masked = $this->anonymizer->mask($html, SITEID);

        $this->assertStringNotContainsString('max@example.de', $masked->text);
        $this->assertStringContainsString('{{PII_email_', $masked->text);
        $this->assertContains('max@example.de', $masked->map);
    }

    public function test_mask_flat_map_is_associative(): void {
        $masked = $this->anonymizer->mask('<p>mail@example.de</p>', SITEID);
        $this->assertNotEmpty($masked->map);
        // The map must be token => value, never a list wrapped in another array.
        $this->assertFalse(array_is_list($masked->map));
        foreach ($masked->map as $token => $value) {
            $this->assertIsString($token);
            $this->assertIsString($value);
        }
    }

    /**
     * All supported categories are detected and restored losslessly.
     *
     * @return void
     */
    public function test_roundtrip_all_categories(): void {
        $html = '<p>Mail max@example.de, IBAN DE89 3704 0044 0532 0130 00, '
            . 'Tel +49 30 1234567, IP 192.168.0.10, Link https://example.com/x. Ende</p>';
        $masked = $this->anonymizer->mask($html, SITEID);

        // Every raw value must be gone from the masked text.
        $needles = ['max@example.de', 'DE89 3704 0044 0532 0130 00', '+49 30 1234567', '192.168.0.10', 'https://example.com/x'];
        foreach ($needles as $needle) {
            $this->assertStringNotContainsString($needle, $masked->text);
        }

        // Unmasking restores the exact original.
        $this->assertSame($html, $this->anonymizer->unmask($masked->text, $masked));
    }

    public function test_external_url_excludes_trailing_punctuation(): void {
        $masked = $this->anonymizer->mask('<p>Link https://example.com/x. Ende</p>', SITEID);
        // The sentence-ending dot must stay outside the captured URL.
        $this->assertContains('https://example.com/x', $masked->map);
        $this->assertNotContains('https://example.com/x.', $masked->map);
    }

    public function test_mask_participant_names(): void {
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student', [
            'firstname' => 'Erika',
            'lastname' => 'Musterfrau',
        ]);
        $fullname = fullname($user);

        $masked = $this->anonymizer->mask("<p>Frage an {$fullname} bitte.</p>", $course->id);

        $this->assertStringNotContainsString($fullname, $masked->text);
        $this->assertContains($fullname, $masked->map);
        $this->assertSame(
            "<p>Frage an {$fullname} bitte.</p>",
            $this->anonymizer->unmask($masked->text, $masked)
        );
    }

    public function test_only_enabled_categories_are_masked(): void {
        set_config('anonymisecategories', 'iban', 'local_forumtranslation');
        $masked = $this->anonymizer->mask('<p>max@example.de and DE89 3704 0044 0532 0130 00</p>', SITEID);

        // IBAN masked, e-mail left untouched.
        $this->assertStringContainsString('max@example.de', $masked->text);
        $this->assertStringNotContainsString('DE89 3704 0044 0532 0130 00', $masked->text);
    }

    public function test_unmask_throws_when_token_lost(): void {
        $masked = $this->anonymizer->mask('<p>max@example.de</p>', SITEID);
        // Simulate a backend that dropped the placeholder from its response.
        $mangled = preg_replace('/\{\{PII_email[^}]*\}\}/', 'REMOVED', $masked->text);

        $this->expectException(\moodle_exception::class);
        $this->anonymizer->unmask($mangled, $masked);
    }

    public function test_dates_times_and_markup_are_not_masked(): void {
        $html = '<p>Abgabe bis 01.02.2026 um 10:30:45, Version 2026-01-02 '
            . '<span style="color:#012345">farbig</span></p>';
        $masked = $this->anonymizer->mask($html, SITEID);

        $this->assertSame([], $masked->map);
        $this->assertSame($html, $masked->text);
    }

    public function test_invalid_iban_checksum_is_not_masked(): void {
        set_config('anonymisecategories', 'iban', 'local_forumtranslation');
        $masked = $this->anonymizer->mask('<p>DE00 3704 0044 0532 0130 00 und DE89 3704 0044 0532 0130 00</p>', SITEID);
        $this->assertSame(['DE89 3704 0044 0532 0130 00'], array_values($masked->map));
    }

    public function test_tokens_in_text_are_wrapped_for_backends(): void {
        $masked = $this->anonymizer->mask('<p>max@example.de</p>', SITEID);
        $this->assertMatchesRegularExpression('~<span translate="no">\{\{PII_email_[0-9a-f]{32}\}\}</span>~', $masked->text);
    }

    public function test_mailto_link_is_masked_and_restored(): void {
        $html = '<p><a href="mailto:max@example.de">Schreib mir</a> &amp; ruf an</p>';
        $masked = $this->anonymizer->mask($html, SITEID);

        $this->assertStringNotContainsString('max@example.de', $masked->text);
        $this->assertSame($html, $this->anonymizer->unmask($masked->text, $masked));
    }

    public function test_unmask_accepts_tokens_without_their_wrapper(): void {
        $masked = $this->anonymizer->mask('<p>max@example.de</p>', SITEID);
        // Simulate a backend that dropped the span but kept the token itself.
        $translated = preg_replace('~</?span[^>]*>~', '', $masked->text);

        $this->assertSame('<p>max@example.de</p>', $this->anonymizer->unmask($translated, $masked));
    }

    public function test_longer_participant_names_and_last_names_are_masked(): void {
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Max', 'lastname' => 'Muster']);
        $this->getDataGenerator()->create_and_enrol($course, 'student', ['firstname' => 'Max', 'lastname' => 'Mustermann']);
        $html = '<p>Max Mustermann und Max Muster fragen, Frau Muster antwortet.</p>';

        $masked = $this->anonymizer->mask($html, $course->id);

        // The longer name is masked as a whole, not cut by the shorter one.
        $this->assertContains('Max Mustermann', $masked->map);
        $this->assertContains('Max Muster', $masked->map);
        // A last name alone is masked too.
        $this->assertContains('Muster', $masked->map);
        $this->assertStringNotContainsString('Muster', strip_tags($masked->text));
        $this->assertSame($html, $this->anonymizer->unmask($masked->text, $masked));
    }

    public function test_unmask_without_tokens_returns_input(): void {
        $masked = $this->anonymizer->mask('<p>Nothing personal here.</p>', SITEID);
        $this->assertSame([], $masked->map);
        $this->assertSame('<p>Bonjour, rien.</p>', $this->anonymizer->unmask('<p>Bonjour, rien.</p>', $masked));
    }
}
