<?php

declare(strict_types=1);

namespace App\Core;

/** Lecture typee de la requete : un tableau inattendu (q[]=1) ne peut pas provoquer d'erreur. */
final class Request
{
    public function __construct(
        public readonly string $method,
        private readonly array $get,
        private readonly array $post,
        public readonly string $ip
    ) {
    }

    public static function fromGlobals(): self
    {
        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST, $_SERVER['REMOTE_ADDR'] ?? '');
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function query(string $key, string $default = ''): string
    {
        return self::text($this->get[$key] ?? $default) ?: $default;
    }

    public function input(string $key): string
    {
        return self::text($this->post[$key] ?? '');
    }

    /** Mot de passe : jamais modifie. */
    public function raw(string $key): string
    {
        return is_string($this->post[$key] ?? null) ? $this->post[$key] : '';
    }

    /** @return array<array-key,mixed> */
    public function list(string $key): array
    {
        return is_array($this->post[$key] ?? null) ? $this->post[$key] : [];
    }

    /** @return array<string,string> */
    public function only(string ...$keys): array
    {
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $this->input($key);
        }
        return $values;
    }

    /** Identifiant dans l'adresse ; 404 s'il est absent ou invalide. */
    public function id(): int
    {
        $id = self::text($this->get['id'] ?? '');
        if (!preg_match('/^[1-9]\d{0,8}$/', $id)) {
            throw HttpException::notFound();
        }
        return (int) $id;
    }

    public function pageNumber(): int
    {
        return max(1, min(1_000_000, (int) $this->query('p', '1')));
    }

    /** Date AAAA-MM-JJ valide, ou $default. */
    public function date(string $key, string $default = ''): string
    {
        $value = $this->query($key);
        return Validator::isDate($value) ? $value : $default;
    }

    public static function text(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = mb_scrub((string) $value, 'UTF-8');
        return trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value));
    }
}
