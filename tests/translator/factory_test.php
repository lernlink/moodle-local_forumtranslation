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

#[\PHPUnit\Framework\Attributes\CoversClass(\local_forumtranslation\translator\factory::class)]
/**
 * Unit tests for the translator backend factory (US-001).
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_forumtranslation\translator\factory
 */
final class factory_test extends \advanced_testcase {
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        factory::phpunit_set_translator(null);
    }

    public function test_create_defaults_to_coreai(): void {
        unset_config('service', 'local_forumtranslation');
        $translator = factory::create();
        $this->assertInstanceOf(coreai_translator::class, $translator);
        $this->assertSame('coreai', $translator->get_name());
    }

    public function test_create_returns_configured_backend(): void {
        set_config('service', 'coreai', 'local_forumtranslation');
        $this->assertInstanceOf(coreai_translator::class, factory::create());

        set_config('service', 'deepl', 'local_forumtranslation');
        $translator = factory::create();
        $this->assertInstanceOf(deepl_translator::class, $translator);
        $this->assertSame('deepl', $translator->get_name());
    }

    public function test_create_rejects_unknown_backend(): void {
        // The legacy 'openai' identifier is migrated by the upgrade step and no longer accepted.
        set_config('service', 'openai', 'local_forumtranslation');
        $this->expectException(\moodle_exception::class);
        factory::create();
    }
}
