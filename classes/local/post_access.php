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

namespace local_forumtranslation\local;

use mod_forum\local\container;
use mod_forum\local\entities\post as post_entity;

/**
 * Post visibility checks for the translation web services.
 *
 * Post ids sent by the browser are untrusted. Access is delegated to the
 * mod_forum capability manager so the same rules apply as for the original
 * posts: forum membership, group mode, timed discussions and private replies.
 *
 * @package    local_forumtranslation
 * @copyright  2026 lern.link GmbH | Vadym Nersesov <nersesov.vadim@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class post_access {
    /**
     * Reduce the requested post ids to the posts of a forum the user may see.
     *
     * Posts of other forums, deleted posts and posts hidden from the user
     * (other groups, private replies to someone else) are dropped silently,
     * so callers cannot probe whether a post id exists.
     *
     * @param int       $forumid Forum instance id the posts must belong to.
     * @param int[]     $postids Requested post ids (untrusted input).
     * @param \stdClass $user    The user requesting access.
     * @return post_entity[] Visible posts keyed by post id.
     */
    public static function get_visible_posts(int $forumid, array $postids, \stdClass $user): array {
        $postids = array_values(array_unique(array_filter(array_map('intval', $postids))));
        if (empty($postids)) {
            return [];
        }

        $vaultfactory = container::get_vault_factory();
        $forum = $vaultfactory->get_forum_vault()->get_from_id($forumid);
        if ($forum === null) {
            return [];
        }

        $posts = $vaultfactory->get_post_vault()->get_from_ids($postids);
        if (empty($posts)) {
            return [];
        }

        $discussionids = array_values(array_unique(array_map(
            fn(post_entity $post): int => $post->get_discussion_id(),
            $posts
        )));
        $discussions = [];
        foreach ($vaultfactory->get_discussion_vault()->get_from_ids($discussionids) as $discussion) {
            $discussions[$discussion->get_id()] = $discussion;
        }

        $capabilitymanager = container::get_manager_factory()->get_capability_manager($forum);
        $visible = [];
        foreach ($posts as $post) {
            $discussion = $discussions[$post->get_discussion_id()] ?? null;
            if ($discussion === null || $discussion->get_forum_id() !== $forumid || $post->is_deleted()) {
                continue;
            }
            if (!$capabilitymanager->can_view_post($user, $discussion, $post)) {
                continue;
            }
            $visible[$post->get_id()] = $post;
        }
        return $visible;
    }
}
