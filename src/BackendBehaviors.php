<?php

declare(strict_types=1);

namespace Dotclear\Plugin\cleanURLs;

use Dotclear\App;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Html;
use Dotclear\Interface\Core\BlogSettingsInterface;
use Dotclear\Plugin\maintenance\Maintenance;

/**
 * @brief       cleanURLs backend behaviors.
 * @ingroup     cleanURLs
 *
 * @author      Jean-Christian Denis (latest)
 * @copyright   GPL-3.0 https://www.gnu.org/licenses/gpl-3.0.html
 */
class BackendBehaviors
{
    /**
     * Blog setting form.
     *
     * @param   BlogSettingsInterface   $settings   The blog settings
     */
    public static function adminBlogPreferencesForm(BlogSettingsInterface $settings): string
    {
        $chars = $settings->get(My::id())->getStr('chars', false);

        echo (new Fieldset(My::id() . '_params'))
            ->legend(new Legend(My::name()))
            ->fields([
                (new Para())
                    ->items([
                        (new Checkbox(My::id() . '_lowercase', $settings->get(My::id())->getBool('lowercase', false)))
                            ->value(1)
                            ->label((new Label(__('Convert URLs of new entries to lower case'), Label::INSIDE_TEXT_AFTER))),
                    ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('Existing entries are not changed. To convert their URLs, use the maintenance task "Convert all entries URLs to lower case".')),
                (new Para())
                    ->items([
                        (new Checkbox(My::id() . '_core_accents', $settings->get(My::id())->getBool('core_accents', false)))
                            ->value(1)
                            ->label((new Label(__('Remove accents with the Dotclear table, more complete'), Label::INSIDE_TEXT_AFTER))),
                    ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('It knows more letters, and converts "ß" to "ss" instead of "s".')),
                (new Para())
                    ->items([
                        (new Input(My::id() . '_chars'))
                            ->size(50)
                            ->maxlength(255)
                            ->value(Html::escapeHTML($chars !== '' ? $chars : CleanURLs::CONVERT_FROM_CHARS))
                            ->translate(false)
                            ->label(new Label(__('Characters replaced by a dash:'), Label::OUTSIDE_LABEL_BEFORE)),
                    ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('Leave empty to restore the default list. Letters, digits, spaces and slashes are ignored.')),
            ])
        ->render();

        return '';
    }

    /**
     * Save blog setting.
     *
     * @param   BlogSettingsInterface   $settings   The blog settings
     */
    public static function adminBeforeBlogSettingsUpdate(BlogSettingsInterface $settings): string
    {
        $settings->get(My::id())->put(
            'lowercase',
            !empty($_POST[My::id() . '_lowercase']),
            App::blogWorkspace()::NS_BOOL,
            'Convert URLs of new entries to lower case'
        );
        $settings->get(My::id())->put(
            'core_accents',
            !empty($_POST[My::id() . '_core_accents']),
            App::blogWorkspace()::NS_BOOL,
            'Remove accents with the Dotclear table'
        );

        // Default list is not saved, to follow its changes
        $chars = isset($_POST[My::id() . '_chars']) && is_string($_POST[My::id() . '_chars']) ? CleanURLs::sanitizeChars($_POST[My::id() . '_chars']) : '';
        $settings->get(My::id())->put(
            'chars',
            $chars === CleanURLs::CONVERT_FROM_CHARS ? '' : $chars,
            App::blogWorkspace()::NS_STRING,
            'Characters replaced by a dash'
        );

        return '';
    }

    /**
     * Add maintenance task.
     *
     * @param   Maintenance     $maintenance    The maintenance instance
     */
    public static function dcMaintenanceInit(Maintenance $maintenance): string
    {
        $maintenance->addTask(Task\LowercaseUrls::class);

        return '';
    }
}
