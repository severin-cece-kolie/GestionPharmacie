<?php

declare(strict_types=1);

namespace App\Core;

/** Champs de formulaire : etiquette, valeur, aide et erreur toujours reliees. */
final class Form
{
    /**
     * @param array<string,mixed> $values
     * @param array<string,string> $errors
     */
    public function __construct(private readonly array $values, private readonly array $errors = [])
    {
    }

    /** @param array<string,string|int|bool> $attrs */
    public function input(string $name, string $label, string $type = 'text', array $attrs = [], string $help = ''): string
    {
        $value = $type === 'password' ? '' : (string) ($this->values[$name] ?? '');
        $control = '<input type="' . h($type) . '" name="' . h($name) . '" value="' . h($value) . '"' . $this->attributes($name, $attrs, $help) . '>';
        return $this->wrap($name, $label, $control, $attrs, $help);
    }

    public function money(string $name, string $label, array $attrs = [], string $help = ''): string
    {
        $value = (string) ($this->values[$name] ?? '');
        if (preg_match('/^-?\d*\.\d{2}$/', $value)) {
            $value = str_replace('.00', '', Money::decimal(Money::cents($value)));
        }
        $attrs += ['inputmode' => 'decimal', 'autocomplete' => 'off'];
        $control = '<span class="input-suffix"><input type="text" name="' . h($name) . '" value="' . h($value) . '"' . $this->attributes($name, $attrs, $help) . '><span>GNF</span></span>';
        return $this->wrap($name, $label, $control, $attrs, $help);
    }

    /** @param array<array-key,string> $options */
    public function select(string $name, string $label, array $options, array $attrs = [], string $placeholder = '', string $help = ''): string
    {
        $current = (string) ($this->values[$name] ?? '');
        $html = '<select name="' . h($name) . '"' . $this->attributes($name, $attrs, $help) . '>';
        if ($placeholder !== '') {
            $html .= '<option value="">' . h($placeholder) . '</option>';
        }
        foreach ($options as $value => $text) {
            $html .= '<option value="' . h($value) . '"' . ((string) $value === $current ? ' selected' : '') . '>' . h($text) . '</option>';
        }
        return $this->wrap($name, $label, $html . '</select>', $attrs, $help);
    }

    /** @param array<string,string|int|bool> $attrs */
    private function attributes(string $name, array $attrs, string $help): string
    {
        $attrs = ['id' => 'f-' . $name] + $attrs;
        $described = trim((isset($this->errors[$name]) ? "e-{$name} " : '') . ($help !== '' ? "a-{$name}" : ''));
        if ($described !== '') {
            $attrs['aria-describedby'] = $described;
        }
        if (isset($this->errors[$name])) {
            $attrs['aria-invalid'] = 'true';
        }
        $html = '';
        foreach ($attrs as $key => $value) {
            if ($value !== false) {
                $html .= ' ' . $key . ($value === true ? '' : '="' . h($value) . '"');
            }
        }
        return $html;
    }

    private function wrap(string $name, string $label, string $control, array $attrs, string $help): string
    {
        return '<div class="field"><label for="f-' . h($name) . '">' . h($label)
            . (empty($attrs['required']) ? ' <span class="optional">facultatif</span>' : '') . '</label>' . $control
            . ($help !== '' ? '<p class="help" id="a-' . h($name) . '">' . h($help) . '</p>' : '')
            . (isset($this->errors[$name]) ? '<p class="field-error" id="e-' . h($name) . '">' . h($this->errors[$name]) . '</p>' : '')
            . '</div>';
    }
}
