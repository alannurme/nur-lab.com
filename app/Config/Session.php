<?php

namespace Config;

use App\Libraries\RedisAutoDetector;
use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Session\Handlers\BaseHandler;
use CodeIgniter\Session\Handlers\FileHandler;
use CodeIgniter\Session\Handlers\RedisHandler;

class Session extends BaseConfig
{
    /**
     * --------------------------------------------------------------------------
     * Session Driver
     * --------------------------------------------------------------------------
     *
     * The session storage driver to use:
     * - `CodeIgniter\Session\Handlers\ArrayHandler` (for testing)
     * - `CodeIgniter\Session\Handlers\FileHandler`
     * - `CodeIgniter\Session\Handlers\DatabaseHandler`
     * - `CodeIgniter\Session\Handlers\MemcachedHandler`
     * - `CodeIgniter\Session\Handlers\RedisHandler`
     *
     * @var class-string<BaseHandler>
     */
    public string $driver = FileHandler::class;

    /**
     * --------------------------------------------------------------------------
     * Session Cookie Name
     * --------------------------------------------------------------------------
     *
     * The session cookie name, must contain only [0-9a-z_-] characters
     */
    public string $cookieName = 'ci_session';

    /**
     * --------------------------------------------------------------------------
     * Session Expiration
     * --------------------------------------------------------------------------
     *
     * The number of SECONDS you want the session to last.
     * Setting to 0 (zero) means expire when the browser is closed.
     */
    // 7 days of inactivity: logged out only if the user does not browse for 7 days.
    // Each request refreshes the cookie and session file, so activity keeps the session alive.
    public int $expiration = 604800;

    /**
     * --------------------------------------------------------------------------
     * Session Save Path
     * --------------------------------------------------------------------------
     *
     * The location to save sessions to and is driver dependent.
     *
     * For the 'files' driver, it's a path to a writable directory.
     * WARNING: Only absolute paths are supported!
     *
     * For the 'database' driver, it's a table name.
     * Please read up the manual for the format with other session drivers.
     *
     * IMPORTANT: You are REQUIRED to set a valid save path!
     */
    public string $savePath = WRITEPATH . 'session';

    /**
     * --------------------------------------------------------------------------
     * Session Match IP
     * --------------------------------------------------------------------------
     *
     * Whether to match the user's IP address when reading the session data.
     *
     * WARNING: If you're using the database driver, don't forget to update
     *          your session table's PRIMARY KEY when changing this setting.
     */
    public bool $matchIP = false;

    /**
     * --------------------------------------------------------------------------
     * Session Time to Update
     * --------------------------------------------------------------------------
     *
     * How many seconds between CI regenerating the session ID.
     */
    // 0 = disable automatic session ID regeneration to prevent accidental logouts.
    public int $timeToUpdate = 0;

    /**
     * --------------------------------------------------------------------------
     * Session Regenerate Destroy
     * --------------------------------------------------------------------------
     *
     * Whether to destroy session data associated with the old session ID
     * when auto-regenerating the session ID. When set to FALSE, the data
     * will be later deleted by the garbage collector.
     */
    public bool $regenerateDestroy = true;

    /**
     * --------------------------------------------------------------------------
     * Session Database Group
     * --------------------------------------------------------------------------
     *
     * DB Group for the database session.
     */
    public ?string $DBGroup = null;

    /**
     * --------------------------------------------------------------------------
     * Lock Retry Interval (microseconds)
     * --------------------------------------------------------------------------
     *
     * This is used for RedisHandler.
     *
     * Time (microseconds) to wait if lock cannot be acquired.
     * The default is 100,000 microseconds (= 0.1 seconds).
     */
    public int $lockRetryInterval = 100_000;

    /**
     * --------------------------------------------------------------------------
     * Lock Max Retries
     * --------------------------------------------------------------------------
     *
     * This is used for RedisHandler.
     *
     * Maximum number of lock acquisition attempts.
     * The default is 300 times. That is lock timeout is about 30 (0.1 * 300)
     * seconds.
     */
    public int $lockMaxRetries = 300;

    /**
     * Automatically store sessions in Redis on servers where it is available.
     *
     * If `session.driver` is explicitly set in .env it is respected as-is.
     * Otherwise we probe Redis (phpredis extension) and use RedisHandler when
     * reachable, falling back to file sessions when it is not.
     */
    public function __construct()
    {
        parent::__construct();

        $explicitDriver = $this->getEnvValue('driver', static::class, 'session');
        $explicitDriver = ($explicitDriver === null || $explicitDriver === '')
            ? null
            : (string) $explicitDriver;

        $isRedisDriver = static fn (string $driver): bool => $driver === 'redis'
            || str_contains($driver, 'RedisHandler');

        if ($explicitDriver !== null && ! $isRedisDriver($explicitDriver)) {
            return;
        }

        $redis = RedisAutoDetector::connectionParams([
            'host'     => '127.0.0.1',
            'port'     => 6379,
            'password' => null,
            'database' => 0,
        ]);

        if (! RedisAutoDetector::isAvailable($redis)) {
            // Redis driver was requested explicitly but Redis is unreachable:
            // keep file sessions instead of failing.
            if ($explicitDriver !== null) {
                $this->driver = FileHandler::class;
            }

            return;
        }

        $this->driver = RedisHandler::class;

        $explicitSavePath = $this->getEnvValue('savePath', static::class, 'session');
        $explicitSavePath = ($explicitSavePath === null) ? '' : (string) $explicitSavePath;

        if (
            $explicitSavePath === ''
            || (! str_starts_with($explicitSavePath, 'tcp://') && ! str_starts_with($explicitSavePath, 'unix://'))
        ) {
            $this->savePath = RedisAutoDetector::buildSessionSavePath($redis);
        }
    }
}
