<?php
declare(strict_types=1);

namespace App;

final class Config
{
    /** The example file ships with this value; setup refuses to run until it is replaced. */
    public const PLACEHOLDER_KEY = 'CHANGE-ME';

    private const MIN_SETUP_KEY_LENGTH = 16;

    /** @param array<string,mixed> $values */
    public function __construct(private array $values)
    {
    }

    public static function load(): ?self
    {
        $path = getenv('SAVION_CONFIG') ?: PUBLIC_DIR . '/config/config.php';
        if (!is_file($path)) {
            return null;
        }
        $values = require $path;
        return is_array($values) ? new self($values) : null;
    }

    /** @return array{host:string,port:int,name:string,user:string,password:string} */
    public function database(): array
    {
        $db = $this->values['db'] ?? [];
        return [
            'host' => (string) ($db['host'] ?? '127.0.0.1'),
            'port' => (int) ($db['port'] ?? 3306),
            'name' => (string) ($db['name'] ?? ''),
            'user' => (string) ($db['user'] ?? ''),
            'password' => (string) ($db['password'] ?? ''),
        ];
    }

    /** Null while the key is missing, too short or still the placeholder. */
    public function setupKey(): ?string
    {
        $key = (string) ($this->values['setup_key'] ?? '');
        if (strlen($key) < self::MIN_SETUP_KEY_LENGTH || str_starts_with($key, self::PLACEHOLDER_KEY)) {
            return null;
        }
        return $key;
    }

    /** Where uploads and the private log live. Blocked from the web by .htaccess; never deployed over. */
    public function uploadsDir(): string
    {
        return rtrim((string) ($this->values['uploads_dir'] ?? PUBLIC_DIR . '/uploads'), '/');
    }

    /** Only a local development copy may serve the admin over plain HTTP. */
    public function requireHttps(): bool
    {
        return (bool) ($this->values['require_https'] ?? true);
    }

    /** Seconds browsers should insist on HTTPS; 0 disables the header. */
    public function hstsSeconds(): int
    {
        return max(0, (int) ($this->values['hsts_seconds'] ?? 0));
    }
}
