<?php

namespace App\Libraries;

/**
 * Auto-detects whether a Redis server is available for this request.
 *
 * Used by Config\Cache and Config\Session so that the application
 * automatically uses Redis on servers where it is installed and running,
 * while safely falling back to file storage when it is not.
 */
class RedisAutoDetector
{
    /**
     * Cached availability results keyed by connection signature.
     *
     * @var array<string, bool>
     */
    private static array $availability = [];

    /**
     * Resolve Redis connection parameters from defaults, REDIS_URL and
     * individual REDIS_* environment variables.
     *
     * @param array<string, mixed> $defaults
     *
     * @return array{host: string, port: int, password: string|null, database: int, timeout: int|float}
     */
    public static function connectionParams(array $defaults = []): array
    {
        $params = array_merge([
            'host'     => '127.0.0.1',
            'port'     => 6379,
            'password' => null,
            'database' => 0,
            'timeout'  => 0,
        ], $defaults);

        $params['host']     = (string) $params['host'];
        $params['port']     = (int) $params['port'];
        $params['database'] = (int) $params['database'];
        $params['password'] = ($params['password'] === null || $params['password'] === '')
            ? null
            : (string) $params['password'];

        $url = self::env('REDIS_URL');

        if ($url !== null) {
            $parsed = parse_url($url);

            if (is_array($parsed)) {
                if (! empty($parsed['host'])) {
                    $params['host'] = $parsed['host'];
                }
                if (! empty($parsed['port'])) {
                    $params['port'] = (int) $parsed['port'];
                }
                if (isset($parsed['pass']) && $parsed['pass'] !== '') {
                    $params['password'] = rawurldecode($parsed['pass']);
                }
                if (! empty($parsed['path']) && preg_match('#^/(\d+)$#', $parsed['path'], $matches)) {
                    $params['database'] = (int) $matches[1];
                }
                if (! empty($parsed['query'])) {
                    parse_str($parsed['query'], $query);
                    if (isset($query['database'])) {
                        $params['database'] = (int) $query['database'];
                    }
                    if (isset($query['timeout'])) {
                        $params['timeout'] = $query['timeout'];
                    }
                    if (isset($query['auth'])) {
                        $params['password'] = (string) $query['auth'];
                    }
                }
            }
        }

        $host = self::env('REDIS_HOST');
        if ($host !== null) {
            $params['host'] = $host;
        }

        $port = self::env('REDIS_PORT');
        if ($port !== null) {
            $params['port'] = (int) $port;
        }

        $password = self::env('REDIS_PASSWORD');
        if ($password !== null) {
            $params['password'] = $password;
        }

        $database = self::env('REDIS_DATABASE');
        if ($database !== null) {
            $params['database'] = (int) $database;
        }

        $timeout = self::env('REDIS_TIMEOUT');
        if ($timeout !== null) {
            $params['timeout'] = $timeout;
        }

        if ($params['password'] === '') {
            $params['password'] = null;
        }

        return $params;
    }

    /**
     * Whether the phpredis extension is loaded and Redis accepts a connection
     * with the given parameters. Result is cached per request.
     *
     * @param array{host: string, port: int, password: string|null, database: int} $params
     */
    public static function isAvailable(array $params): bool
    {
        $key = self::cacheKey($params);

        if (array_key_exists($key, self::$availability)) {
            return self::$availability[$key];
        }

        if (! extension_loaded('redis') && ! class_exists('Redis')) {
            return self::$availability[$key] = false;
        }

        $redis = null;

        try {
            $redis = new \Redis();

            if (! @$redis->connect($params['host'], (int) $params['port'], 0.5)) {
                return self::$availability[$key] = false;
            }

            if ($params['password'] !== null && ! @$redis->auth($params['password'])) {
                return self::$availability[$key] = false;
            }

            if ((int) $params['database'] !== 0 && ! @$redis->select((int) $params['database'])) {
                return self::$availability[$key] = false;
            }

            $pong = @$redis->ping();

            return self::$availability[$key] = ($pong === true || $pong === '+PONG' || $pong === 1);
        } catch (\Throwable) {
            return self::$availability[$key] = false;
        } finally {
            if ($redis instanceof \Redis) {
                try {
                    @$redis->close();
                } catch (\Throwable) {
                    // Ignore close errors on a failed connection.
                }
            }
        }
    }

    /**
     * Whether the Predis library is installed and can reach Redis.
     *
     * @param array{host: string, port: int, password: string|null, database: int} $params
     */
    public static function isPredisAvailable(array $params): bool
    {
        if (! class_exists(\Predis\Client::class)) {
            return false;
        }

        try {
            $options = [
                'scheme'   => 'tcp',
                'host'     => $params['host'],
                'port'     => (int) $params['port'],
                'database' => (int) $params['database'],
                'timeout'  => 0.5,
            ];

            if ($params['password'] !== null && $params['password'] !== '') {
                $options['password'] = $params['password'];
            }

            $client = new \Predis\Client($options);
            $pong   = $client->ping();

            return $pong === true || $pong === 'PONG' || $pong === '+PONG';
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Build the savePath URL expected by CodeIgniter's session RedisHandler.
     *
     * @param array{host: string, port: int, password: string|null, database: int} $params
     */
    public static function buildSessionSavePath(array $params): string
    {
        $host = (string) $params['host'];

        if (str_contains($host, ':') && ! str_starts_with($host, '[')) {
            $host = '[' . $host . ']';
        }

        $query = [
            'database' => (int) $params['database'],
            'timeout'  => 1,
        ];

        if ($params['password'] !== null && $params['password'] !== '') {
            $query['auth'] = $params['password'];
        }

        return 'tcp://' . $host . ':' . (int) $params['port'] . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @param array{host: string, port: int, password: string|null, database: int} $params
     */
    private static function cacheKey(array $params): string
    {
        return implode('|', [
            $params['host'],
            (int) $params['port'],
            (int) $params['database'],
            $params['password'] === null ? '' : sha1($params['password']),
        ]);
    }

    /**
     * Read an environment variable from $_ENV, $_SERVER or getenv().
     */
    private static function env(string $key): ?string
    {
        foreach ([$_ENV, $_SERVER] as $source) {
            if (array_key_exists($key, $source) && $source[$key] !== null && $source[$key] !== '') {
                return (string) $source[$key];
            }
        }

        $value = getenv($key);

        return ($value === false || $value === '') ? null : (string) $value;
    }
}
