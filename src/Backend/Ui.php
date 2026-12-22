<?php

namespace IcemanFx\Seocheckup\Backend;

use Redaxo\Core\Security\CsrfToken;
use Redaxo\Core\View\Component\Section;
use Redaxo\Core\View\Component\SectionVariant;
use Redaxo\Core\View\Html;
use Redaxo\Core\View\HtmlAttributes;
use Redaxo\Core\View\Message;

use function Redaxo\Core\View\escape;

/** Bausteine der Backend-Seiten. */
final class Ui
{
    public static function csrf(): CsrfToken
    {
        return CsrfToken::factory('seocheckup_config');
    }

    public static function invalidToken(): string
    {
        return Message::error('Das Formular ist abgelaufen. Bitte die Seite neu laden und erneut speichern.');
    }

    public static function panel(string $title, string $body, string $footer = '', SectionVariant $variant = SectionVariant::Default): string
    {
        return new Section(Html::raw($title), body: Html::raw($body), footer: Html::raw($footer), variant: $variant, attributes: new HtmlAttributes(['class' => 'sc-panelbox']))->render();
    }

    public static function row(string $label, string $control, string $note = '', string $for = ''): string
    {
        return '<div class="sc-row"><label class="sc-label"' . ('' === $for ? '' : ' for="' . escape($for) . '"') . '>' . $label . '</label><div class="sc-control">'
            . $control . ('' === $note ? '' : '<p class="sc-note">' . $note . '</p>') . '</div></div>';
    }

    /** Schalter (Checkbox im Schalter-Look). @param array<string, mixed> $config */
    public static function toggle(array $config, string $name, string $label, string $hint = '', bool $default = false): string
    {
        $on = isset($config[$name]) ? '' !== $config[$name] : $default;

        return '<div class="sc-toggle-row"><label class="sc-toggle"><input type="checkbox" name="' . escape($name) . '" id="' . escape($name) . '" value="checked"' . ($on ? ' checked' : '') . '> <span>' . $label . '</span></label>'
            . ('' === $hint ? '' : '<p class="sc-note">' . $hint . '</p>') . '</div>';
    }

    /** Zahlenfeld mit Einheit. @param array<string, mixed> $config */
    public static function number(array $config, string $name, string $label, string $unit, int $default, string $hint = '', int $max = 4): string
    {
        $value = isset($config[$name]) && '' !== $config[$name] ? (int) $config[$name] : $default;

        return self::row($label, '<div class="sc-inputgroup"><input type="text" class="rex-input" inputmode="numeric" name="' . escape($name) . '" id="' . escape($name) . '" value="' . $value . '" maxlength="' . $max . '">'
            . ('' === $unit ? '' : '<span class="sc-unit">' . $unit . '</span>') . '</div>', $hint, $name);
    }

    /** @param array<int|string, string> $choices */
    public static function select(string $name, array $choices, string $selected): string
    {
        $html = '';
        foreach ($choices as $value => $label) {
            $html .= '<option value="' . escape((string) $value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . escape($label) . '</option>';
        }

        return '<select class="rex-input sc-short" name="' . escape($name) . '" id="' . escape($name) . '">' . $html . '</select>';
    }

    public static function saveButton(): string
    {
        return '<button type="submit" class="rex-button" data-variant="primary" name="save" value="1">Speichern</button>';
    }
}
