#!/usr/bin/env php
<?php declare(strict_types=1);
/*
 * Sample Sync Application written in PHP to test out GitHub Actions.
 * Copyright (C) 2024 Daniel Kelley
 * (main.php)
 */

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\JsonFormatter;
use Monolog\Level;
use React\EventLoop\StreamSelectLoop;
use React\EventLoop\LoopInterface;
use SampleSyncApp\Utils;

// Load dependencies
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/Utils.php';

/**
 * Load application configuration from environment variables.
 *
 * Configuration values are resolved in the following order of precedence:
 * 1. Passed `$server` array, if provided
 * 2. System environment variables, if provided
 * 3. Built-in fallback defaults
 * 
 * Defaults:
 * - syncInterval (`SA_SYNC_INTERVAL`): 60 seconds
 * - syncStart (`SA_START_SYNC`): '00:00:00'
 * - syncEnd (`SA_STOP_SYNC`): '23:59:59'
 * - timezone (`SA_TIME_ZONE`): 'UTC'
 *
 * @param array<string, mixed>|null $server Optional environment overrides (falls back to system getenv values).
 * @return array{syncInterval: int, syncStart: string, syncEnd: string, timezone: string}
 */
function getApplicationConfig(?array $server = null): array
{
    $server ??= [
        'SA_SYNC_INTERVAL' => getenv('SA_SYNC_INTERVAL') ?: null,
        'SA_START_SYNC' => getenv('SA_START_SYNC') ?: null,
        'SA_STOP_SYNC' => getenv('SA_STOP_SYNC') ?: null,
        'SA_TIME_ZONE' => getenv('SA_TIME_ZONE') ?: null,
    ];

    $interval = filter_var(
        $server['SA_SYNC_INTERVAL'] ?? 60,
        FILTER_VALIDATE_INT
    );

    return [
        'syncInterval' => $interval !== false ? $interval : 60,

        'syncStart' => is_string($server['SA_START_SYNC'] ?? null)
            ? $server['SA_START_SYNC']
            : '00:00:00',

        'syncEnd' => is_string($server['SA_STOP_SYNC'] ?? null)
            ? $server['SA_STOP_SYNC']
            : '23:59:59',

        'timezone' => is_string($server['SA_TIME_ZONE'] ?? null)
            ? $server['SA_TIME_ZONE']
            : 'UTC',
    ];
}

/**
 * Initialize the logger.
 *
 * @return Logger
 */
function initializeLogger(): Logger
{
    $logger = new Logger('SampleSyncApp');

    $streamHandler = new StreamHandler(
        'php://stdout',
        Level::Debug
    );

    $streamHandler->setFormatter(new JsonFormatter());

    $logger->pushHandler($streamHandler);

    return $logger;
}

/**
 * Perform synchronization tasks.
 *
 * @param Logger $log
 * @param callable|null $formatter
 * @return void
 */
 function performSync(
    Logger $log,
    ?callable $formatter = null
): void {
    try {
        $todayDt = new DateTime();

        $endDt = (new DateTime())->add(
            new DateInterval('P1D')
        );

        $formatter ??= static fn(
            DateTime $start,
            DateTime $end
        ): string => (new Utils())->toSyncString($start, $end);

        $log->info('*******************************************************');

        $log->info($formatter($todayDt, $endDt));

        $log->info('Please wait... doing meaningless pretend work.');
        $log->info('Synchronization is complete.');
        $log->info('*******************************************************');

    } catch (Exception $ex) {
        $log->error(
            'Exception: the interval_spec cannot be parsed as an interval.'
        );
    }
}

/**
 * Process one synchronization timer tick.
 *
 * Separating this logic makes it independently testable.
 *
 * @param Logger $log
 * @param int $syncInterval
 * @param string $syncStart
 * @param string $syncEnd
 * @param string|null $currentTime
 * @param callable|null $syncAction
 * @return void
 */
 function processSyncTick(
    Logger $log,
    int $syncInterval,
    string $syncStart,
    string $syncEnd,
    ?string $currentTime = null,
    ?callable $syncAction = null
): void {
    $dateToCompare = $currentTime ?? date('H:i:s');

    try {
        if ($dateToCompare >= $syncStart && $dateToCompare <= $syncEnd) {

            $log->info(
                sprintf(
                    'Tick - %d more seconds. Inside sync interval, start = %s and end = %s.',
                    $syncInterval,
                    $syncStart,
                    $syncEnd
                ),
                [
                    'memoryAllocated' => memory_get_usage(),
                    'peakMemoryAllocated' => memory_get_peak_usage()
                ]
            );

            if ($syncAction !== null) {
                $syncAction($log);
            } else {
                performSync($log);
            }

            gc_collect_cycles();
            gc_mem_caches();

        } else {

            $log->info(
                sprintf(
                    'Tick - skipped. Outside sync interval, start = %s and end = %s.',
                    $syncStart,
                    $syncEnd
                )
            );
        }

    } catch (TypeError $e) {
        $log->error('TypeError Exception: ' . $e->getMessage());
    }
}

/**
 * Start the synchronization application.
 *
 * Dependencies can be injected to support PHPUnit testing.
 *
 * @param LoopInterface|null $loop
 * @param Logger|null $log
 * @param array{syncInterval: int, syncStart: string, syncEnd: string, timezone: string}|null $config
 * @return void
 */
function runApplication(
    ?LoopInterface $loop = null,
    ?Logger $log = null,
    ?array $config = null
): void {

    $config ??= getApplicationConfig();

    // Set timezone before initializing logger so log timestamps use the configured zone
    $isTimezoneValid = @date_default_timezone_set($config['timezone']);
    if (!$isTimezoneValid) {
        date_default_timezone_set('UTC');
    }

    $loop ??= new StreamSelectLoop();
    $log ??= initializeLogger();

    // Log error with timezone, after logger initialized
    if (!$isTimezoneValid) {
        $log->error(
            sprintf(
                'Invalid timezone configuration: %s. Falling back to UTC.',
                $config['timezone']
            )
        );
    }

    try {
        $syncInterval = $config['syncInterval'];
        $syncStart = $config['syncStart'];
        $syncEnd = $config['syncEnd'];
        $projectRoot = realpath(__DIR__ . '/..') !== false ? realpath(__DIR__ . '/..') : '';
        $log->info(
            sprintf(
                'SampleSyncApp version %s started on PROJECT_ROOT=%s',
                'APP_VERSION',
                $projectRoot
            )
        );

        $log->debug(
            '*****************START**main.php*********************'
        );

        $loop->addPeriodicTimer(
            $syncInterval,
            function () use (
                $log,
                $syncInterval,
                $syncStart,
                $syncEnd
            ): void {
                processSyncTick(
                    $log,
                    $syncInterval,
                    $syncStart,
                    $syncEnd
                );
            }
        );

        $loop->run();

    } catch (Throwable $ex) {
        $log->error(
            'Unknown Exception: ' . $ex->getMessage()
        );
    }
}

/**
 * Determine whether main.php is being executed directly or by PHPUnit test.
 */
function isExecutedDirectly(): bool
{
    return PHP_SAPI === 'cli'
        && is_string($_SERVER['SCRIPT_FILENAME'])
        && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__);
}

/*
 * Only start the application when main.php is executed directly.
 *
 * Including main.php from PHPUnit will not start the event loop.
 */
// @codeCoverageIgnoreStart
if (isExecutedDirectly()) {
    runApplication();
}
// @codeCoverageIgnoreEnd
?>