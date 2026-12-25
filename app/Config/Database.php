<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 */
class Database extends Config
{
	/**
	 * The directory that holds the Migrations
	 * and Seeds directories.
	 *
	 * @var string
	 */
	public $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

	/**
	 * Lets you choose which connection group to
	 * use if no other is specified.
	 *
	 * @var string
	 */
	public $defaultGroup = 'default';

	/**
	 * The default database connection.
	 *
	 * @var array
	 */
	public $default = [
		'DSN'      => '',
		'hostname' => 'localhost',
		'username' => 'root',
		'password' => 'mysql',
		'database' => 'factor_db2',
		'DBDriver' => 'MySQLi',
		'DBPrefix' => '',
		'pConnect' => false,
		'DBDebug'  => (ENVIRONMENT !== 'production'),
		// 'charset'  => 'utf8',
		// 'DBCollat' => 'utf8_general_ci',

		'charset'  => 'utf8mb4',
		'DBCollat' => 'utf8mb4_unicode_ci',
		'swapPre'  => '',
		'encrypt'  => false,
		'compress' => false,
		'strictOn' => false,
		'failover' => [],
		'port'     => 3306,
	];

	/**
	 * Authoritative Procurement connection group.
	 *
	 * Environment overrides use PROCUREMENT_DB_HOST, PROCUREMENT_DB_PORT,
	 * PROCUREMENT_DB_DATABASE, PROCUREMENT_DB_USERNAME, PROCUREMENT_DB_PASSWORD,
	 * and PROCUREMENT_DB_CHARSET. The database is intentionally not allowed to
	 * fall back to the default ERP website database.
	 *
	 * @var array
	 */
	public $procurement = [
		'DSN'      => '',
		'hostname' => '127.0.0.1',
		'username' => 'root',
		'password' => 'mysql',
		'database' => 'procurement_db',
		'DBDriver' => 'MySQLi',
		'DBPrefix' => '',
		'pConnect' => false,
		'DBDebug'  => (ENVIRONMENT !== 'production'),
		'charset'  => 'utf8mb4',
		'DBCollat' => 'utf8mb4_unicode_ci',
		'swapPre'  => '',
		'encrypt'  => false,
		'compress' => false,
		'strictOn' => false,
		'failover' => [],
		'port'     => 3306,
	];

	/**
	 * Authoritative Central Messaging connection group.
	 *
	 * Messaging persistence is isolated from factor_db2 and all module-owned
	 * databases. Production values may be supplied with MESSAGING_DB_*.
	 *
	 * @var array
	 */
	public $messaging_db = [
		'DSN'      => '',
		'hostname' => '127.0.0.1',
		'username' => 'root',
		'password' => 'mysql',
		'database' => 'messaging_db',
		'DBDriver' => 'MySQLi',
		'DBPrefix' => '',
		'pConnect' => false,
		'DBDebug'  => (ENVIRONMENT !== 'production'),
		'charset'  => 'utf8mb4',
		'DBCollat' => 'utf8mb4_unicode_ci',
		'swapPre'  => '',
		'encrypt'  => false,
		'compress' => false,
		'strictOn' => false,
		'failover' => [],
		'port'     => 3306,
	];


	/**
	 * This database connection is used when
	 * running PHPUnit database tests.
	 *
	 * @var array
	 */
	public $tests = [
		'DSN'      => '',
		'hostname' => '127.0.0.1',
		'username' => '',
		'password' => '',
		'database' => ':memory:',
		'DBDriver' => 'SQLite3',
		'DBPrefix' => 'db_',  // Needed to ensure we're working correctly with prefixes live. DO NOT REMOVE FOR CI DEVS
		'pConnect' => false,
		'DBDebug'  => (ENVIRONMENT !== 'production'),
		'charset'  => 'utf8',
		'DBCollat' => 'utf8_general_ci',
		'swapPre'  => '',
		'encrypt'  => false,
		'compress' => false,
		'strictOn' => false,
		'failover' => [],
		'port'     => 3306,
	];

	//--------------------------------------------------------------------

	public function __construct()
	{
		parent::__construct();

		$this->applyProcurementEnvironment();
		$this->applyMessagingEnvironment();

		// Ensure that we always set the database group to 'tests' if
		// we are currently running an automated test suite, so that
		// we don't overwrite live data on accident.
		if (ENVIRONMENT === 'testing') {
			$this->defaultGroup = 'tests';
		}
	}

	/**
	 * Apply the legacy Procurement-specific environment variable names to the
	 * single CodeIgniter connection group. Standard CI configuration overrides
	 * are already applied by BaseConfig before this method runs.
	 */
	private function applyProcurementEnvironment(): void
	{
		$map = [
			'hostname' => 'PROCUREMENT_DB_HOST',
			'username' => 'PROCUREMENT_DB_USERNAME',
			'password' => 'PROCUREMENT_DB_PASSWORD',
			'database' => 'PROCUREMENT_DB_DATABASE',
			'charset'  => 'PROCUREMENT_DB_CHARSET',
			'port'     => 'PROCUREMENT_DB_PORT',
		];

		foreach ($map as $field => $environmentKey) {
			$value = getenv($environmentKey);
			if ($value === false || ($field !== 'password' && trim((string) $value) === '')) {
				continue;
			}

			$this->procurement[$field] = $field === 'port' ? (int) $value : (string) $value;
		}
	}

	/** Apply Messaging-specific environment values to the dedicated group. */
	private function applyMessagingEnvironment(): void
	{
		$map = [
			'hostname' => 'MESSAGING_DB_HOST',
			'username' => 'MESSAGING_DB_USERNAME',
			'password' => 'MESSAGING_DB_PASSWORD',
			'database' => 'MESSAGING_DB_DATABASE',
			'charset'  => 'MESSAGING_DB_CHARSET',
			'DBCollat' => 'MESSAGING_DB_COLLATION',
			'port'     => 'MESSAGING_DB_PORT',
		];

		foreach ($map as $field => $environmentKey) {
			$value = getenv($environmentKey);
			if ($value === false || ($field !== 'password' && trim((string) $value) === '')) {
				continue;
			}

			$this->messaging_db[$field] = $field === 'port' ? (int) $value : (string) $value;
		}
	}

	/**
	 * Mysqli handle for the default Factor connection.
	 * Module launch and finance use this instead of a second database group.
	 *
	 * @return \mysqli
	 */
	public static function defaultMysqli()
	{
		$db = self::connect();
		if (is_object($db) && method_exists($db, 'initialize')) {
			$db->initialize();
		}
		$mysqli = is_object($db) ? $db->connID : null;
		if (!$mysqli instanceof \mysqli) {
			throw new \RuntimeException('Database connection failed.');
		}

		return $mysqli;
	}

	//--------------------------------------------------------------------

}
