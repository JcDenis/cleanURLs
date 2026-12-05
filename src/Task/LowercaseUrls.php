<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cleanURLs\Task;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Database\Statement\SelectStatement;
use Dotclear\Helper\Html\Html;
use Dotclear\Plugin\maintenance\MaintenanceTask;

/**
 * @brief       cleanURLs maintenance task to convert all entries URLs to lower case.
 * @ingroup     cleanURLs
 *
 * Steps (code):
 * - null: count URLs to change, then show a warning (nothing is changed yet);
 * - 1 and more: convert URLs by batches, code - 1 being the offset.
 *
 * @author      Jean-Christian Denis (latest)
 * @copyright   GPL-3.0 https://www.gnu.org/licenses/gpl-3.0.html
 */
class LowercaseUrls extends MaintenanceTask
{
    protected ?string $id = 'cleanURLsLowercase';

    protected bool $blog = true;

    protected ?string $perm = 'admin';

    protected string $group = 'other';

    /**
     * Number of entries to process by step.
     */
    protected int $limit = 200;

    /**
     * Number of URLs to change (warning step).
     */
    protected int $to_change = 0;

    protected function init(): void
    {
        $this->name        = __('Lower case URLs');
        $this->task        = __('Convert all entries URLs to lower case');
        $this->success     = __('Entries URLs converted to lower case.');
        $this->error       = __('Failed to convert entries URLs.');
        $this->description = __('Convert URLs of all entries of this blog to lower case. Old addresses will no longer work.');
    }

    public function task(): string
    {
        return match (true) {
            $this->code === 1 => __('Yes, convert URLs'),
            $this->code !== null && $this->code > 1 => __('Next'),
            default           => $this->task,
        };
    }

    public function step(): ?string
    {
        if ($this->code === null) {
            return null;
        }

        if ($this->code === 1) {
            return '<p class="warning">' . sprintf(
                __('URLs to convert to lower case: %1$d of %2$d entries.'),
                $this->to_change,
                $this->count
            ) . '</p><p>' . Html::escapeHTML(__('Links to the old addresses, from other sites, search engines or your own entries, will no longer work. This cannot be undone. Do you want to continue?')) . '</p>';
        }

        return sprintf(
            __('Entries %1$d to %2$d of %3$d processed.'),
            $this->code - $this->limit,
            min($this->code - 1, $this->count),
            $this->count
        );
    }

    public function success(): string
    {
        return $this->to_change === 0 && $this->code === null ?
            __('All entries URLs are already in lower case.') :
            $this->success;
    }

    public function execute(): bool|int
    {
        if (App::blog()->id() === '') {
            return false;
        }

        if ($this->code === null) {
            // First step: count, change nothing
            $this->countUrls();
            if ($this->to_change === 0) {
                return true;
            }

            // The maintenance page reads the step from the task
            return $this->code = 1;
        }

        $next = $this->convertUrls($this->code - 1);
        App::blog()->triggerBlog();

        if ($next === null) {
            return true;
        }

        return $this->code = $next + 1;
    }

    /**
     * Select entries of the current blog.
     */
    protected function selectPosts(?int $start = null): ?MetaRecord
    {
        $sql = new SelectStatement();
        $sql
            ->columns(['post_id', 'post_url', 'post_dt', 'post_title'])
            ->from(App::db()->con()->prefix() . App::blog()::POST_TABLE_NAME)
            ->where('blog_id = ' . $sql->quote(App::blog()->id()))
            ->order('post_id ASC');

        if ($start !== null) {
            $sql->limit([$start, $this->limit]);
        }

        $rs = $sql->select();

        return $rs instanceof MetaRecord ? $rs : null;
    }

    /**
     * Count entries and URLs to change.
     */
    protected function countUrls(): void
    {
        $this->count     = 0;
        $this->to_change = 0;

        $rs = $this->selectPosts();
        while ($rs instanceof MetaRecord && $rs->fetch()) {
            $this->count++;
            $url = $rs->strField('post_url');
            if ($url !== mb_strtolower($url, 'UTF-8')) {
                $this->to_change++;
            }
        }
    }

    /**
     * Convert URLs of a batch of entries.
     *
     * @param   int     $start  The offset
     *
     * @return  null|int    The next offset, null when done
     */
    protected function convertUrls(int $start): ?int
    {
        $rs = $this->selectPosts($start);
        if (!$rs instanceof MetaRecord) {
            return null;
        }

        $cur = App::blog()->openPostCursor();
        while ($rs->fetch()) {
            $url   = $rs->strField('post_url');
            $lower = mb_strtolower($url, 'UTF-8');
            if ($url === $lower) {
                continue;
            }

            // Keep URL unique (two entries may differ only by case)
            $id    = $rs->intField('post_id');
            $lower = App::blog()->getPostURL($lower, $rs->strField('post_dt'), $rs->strField('post_title'), $id);

            $cur->setField('post_url', $lower);
            $cur->update('WHERE post_id = ' . $id);
            $cur->clean();
        }

        if ($this->count === 0) {
            $this->countUrls();
        }

        return $start + $this->limit >= $this->count ? null : $start + $this->limit;
    }
}
