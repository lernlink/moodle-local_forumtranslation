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

namespace local_forumtranslation\tests\fixtures;

use local_forumtranslation\translator\translation_result;
use local_forumtranslation\translator\translator_interface;

/**
 * In-memory translator backend used by unit tests.
 *
 * It records the calls it receives and returns a configurable result so
 * tests can drive the manager pipeline without hitting an external API.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_translator implements translator_interface {
    /** @var string Detected source language returned in the result. */
    private string $sourcelang;

    /** @var \Throwable|null Exception to throw instead of translating. */
    private ?\Throwable $exception;

    /** @var int Number of the first call that throws the exception (1 = every call). */
    private int $failfromcall;

    /** @var array<int, array{html: string, targetlang: string, contextid: int, userid: int}> Recorded calls. */
    public array $calls = [];

    /**
     * Constructor.
     *
     * @param string          $sourcelang Source language reported back to the manager.
     * @param \Throwable|null  $exception  Optional error to simulate a backend failure.
     * @param int             $failfromcall The first call that fails; earlier calls succeed.
     */
    public function __construct(string $sourcelang = 'de', ?\Throwable $exception = null, int $failfromcall = 1) {
        $this->sourcelang = $sourcelang;
        $this->exception = $exception;
        $this->failfromcall = $failfromcall;
    }

    #[\Override]
    public function translate(string $html, string $targetlang, \context $context, int $userid): translation_result {
        $this->calls[] = ['html' => $html, 'targetlang' => $targetlang, 'contextid' => $context->id, 'userid' => $userid];
        if ($this->exception !== null && count($this->calls) >= $this->failfromcall) {
            throw $this->exception;
        }
        return new translation_result('[' . $targetlang . '] ' . $html, $this->sourcelang);
    }

    #[\Override]
    public function is_available(): bool {
        return true;
    }

    #[\Override]
    public function get_name(): string {
        return 'fake';
    }
}
