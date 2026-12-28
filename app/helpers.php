<?php

declare(strict_types=1);

use App\Core\Csrf;

/** Echappement HTML : obligatoire pour toute valeur affichee. */
function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Affiche les centimes seulement lorsqu'il y en a. */
function formatMoney(mixed $value): string
{
    $value = (float) $value;
    $decimals = abs($value - round($value)) >= 0.005 ? 2 : 0;
    return number_format($value, $decimals, ',', "\u{00A0}") . "\u{00A0}GNF";
}

function formatNumber(mixed $value): string
{
    return number_format((float) $value, 0, ',', "\u{00A0}");
}

function formatDateValue(mixed $value): string
{
    $timestamp = $value === null ? false : strtotime((string) $value);
    return $timestamp ? date('d/m/Y', $timestamp) : '–';
}

function formatDateTimeValue(mixed $value): string
{
    $timestamp = $value === null ? false : strtotime((string) $value);
    return $timestamp ? date('d/m/Y H:i', $timestamp) : '–';
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['page' => $page] + $params);
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    return 'assets/' . $path . '?v=' . (is_file($file) ? filemtime($file) : 0);
}

function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="' . h(asset('icons.svg')) . '#' . h($name) . '"></use></svg>';
}

function badge(string $label, string $tone = 'neutral'): string
{
    return '<span class="badge badge-' . h($tone) . '">' . h($label) . '</span>';
}

function csrfField(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(Csrf::token()) . '">';
}
