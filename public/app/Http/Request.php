<?php
declare(strict_types=1);

namespace App\Http;

final class Request
{
    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     * @param array<string,mixed> $cookies
     * @param array<string,mixed> $server
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $post = [],
        public readonly array $cookies = [],
        public readonly array $server = [],
        public readonly array $files = [],
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            self::normalizePath(is_string($path) ? $path : '/'),
            $_GET,
            $_POST,
            $_COOKIE,
            $_SERVER,
            $_FILES,
        );
    }

    public static function normalizePath(string $path): string
    {
        $path = rawurldecode($path);
        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }
        return '/' . trim($path, '/');
    }

    /** A posted text field. Arrays and other unexpected shapes become an empty string. */
    public function input(string $name): string
    {
        $value = $this->post[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    /**
     * A posted list of records, such as blocks[0][text]. Keeps only string fields; anything else becomes ''.
     * @param list<string> $fields
     * @return list<array<string,string>>
     */
    public function records(string $name, array $fields, int $max = 500): array
    {
        $value = $this->post[$name] ?? [];
        if (!is_array($value)) {
            return [];
        }
        $records = [];
        foreach (array_slice($value, 0, $max) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $record = [];
            foreach ($fields as $field) {
                $record[$field] = is_string($row[$field] ?? null) ? $row[$field] : '';
            }
            $records[] = $record;
        }
        return $records;
    }

    /** The uploaded file with this field name, or null when none was chosen. @return array<string,mixed>|null */
    public function file(string $name): ?array
    {
        $file = $this->files[$name] ?? null;
        if (!is_array($file) || !is_string($file['tmp_name'] ?? null) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    public function cookie(string $name): string
    {
        $value = $this->cookies[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isHttps(): bool
    {
        $https = strtolower((string) ($this->server['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') {
            return true;
        }
        // Shared hosts often terminate TLS in front of the web server.
        if (strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        return str_contains((string) ($this->server['HTTP_CF_VISITOR'] ?? ''), '"https"');
    }

    /** Only the address the web server saw: forwarding headers can be forged by the visitor. */
    public function ip(): string
    {
        return (string) ($this->server['REMOTE_ADDR'] ?? '');
    }
}
