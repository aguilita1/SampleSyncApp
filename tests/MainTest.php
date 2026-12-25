<?php declare(strict_types=1);
/*
 * Main unit tests for main.php.
 * Copyright (C) 2024 Daniel Kelley
 * (MainTest.php)
 */
use PHPUnit\Framework\TestCase;
use Monolog\Logger;
use Monolog\Level;
use Monolog\Handler\StreamHandler;
use Monolog\Formatter\JsonFormatter;

require_once __DIR__ . '/../src/main.php';

final class MainTest extends TestCase
{
    private string $originalTimezone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalTimezone = date_default_timezone_get();
    }

    protected function tearDown(): void
    {
        date_default_timezone_set($this->originalTimezone);
        parent::tearDown();
    }

    /**
     * Test that initializeLogger returns a properly configured logger.
     */
    public function testInitializeLoggerReturnsLogger(): void
    {
        $logger = initializeLogger();

        $this->assertInstanceOf(Logger::class, $logger);
        $this->assertSame('SampleSyncApp', $logger->getName());

        $handlers = $logger->getHandlers();

        $this->assertCount(1, $handlers);
        $this->assertInstanceOf(StreamHandler::class, $handlers[0]);
        $this->assertInstanceOf(
            JsonFormatter::class,
            $handlers[0]->getFormatter()
        );
    }

    /**
     * Test that performSync logs the synchronization messages.
     */
    public function testPerformSyncLogsExpectedMessages(): void
    {
        $logger = new Logger('TestLogger');

        $stream = fopen('php://memory', 'w+');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        performSync($logger);

        rewind($stream);
        $output = stream_get_contents($stream);

        $expectedMessages = [
            '*******************************************************',
            'Synchronizing data between',
            'Please wait... doing meaningless pretend work.',
            'Synchronization is complete.'
        ];

        foreach ($expectedMessages as $message) {
            $this->assertStringContainsString(
                $message,
                $output
            );
        }

        fclose($stream);
    }

    /**
     * Test that initializeLogger creates a logger with Debug level.
     */
    public function testInitializeLoggerUsesDebugLevel(): void
    {
        $logger = initializeLogger();

        $handlers = $logger->getHandlers();

        $this->assertSame(
            Level::Debug,
            $handlers[0]->getLevel()
        );
    }

    /**
     * Test default application configuration.
     */
    public function testGetApplicationConfigUsesDefaults(): void
    {
        $config = getApplicationConfig([]);

        $this->assertSame(60, $config['syncInterval']);
        $this->assertSame('00:00:00', $config['syncStart']);
        $this->assertSame('23:59:59', $config['syncEnd']);
        $this->assertSame('UTC', $config['timezone']);
    }

    /**
     * Test application configuration from environment values.
     */
    public function testGetApplicationConfigUsesEnvironmentValues(): void
    {
        $config = getApplicationConfig([
            'SA_SYNC_INTERVAL' => '30',
            'SA_START_SYNC' => '08:00:00',
            'SA_STOP_SYNC' => '17:00:00',
            'SA_TIME_ZONE' => 'America/New_York'
        ]);

        $this->assertSame(30, $config['syncInterval']);
        $this->assertSame('08:00:00', $config['syncStart']);
        $this->assertSame('17:00:00', $config['syncEnd']);
        $this->assertSame('America/New_York', $config['timezone']);
    }

    /**
     * Test invalid synchronization interval defaults to 60.
     */
    public function testInvalidSyncIntervalUsesDefault(): void
    {
        $config = getApplicationConfig([
            'SA_SYNC_INTERVAL' => 'invalid'
        ]);

        $this->assertSame(60, $config['syncInterval']);
    }

    /**
     * Test synchronization is skipped outside the configured window.
     */
    public function testProcessSyncTickSkipsOutsideSyncWindow(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');
        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        processSyncTick(
            $logger,
            60,
            '08:00:00',
            '17:00:00',
            '20:00:00'
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString(
            'Tick - skipped.',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that performSync catches and logs exceptions.
     */
    public function testPerformSyncHandlesException(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        // Inject a formatter that throws an exception.
        $formatter = static function (
            DateTime $start,
            DateTime $end
        ): string {
            throw new RuntimeException('Test synchronization failure');
        };

        performSync($logger, $formatter);

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertIsString($output);

        $this->assertStringContainsString(
            'Exception: the interval_spec cannot be parsed as an interval.',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that processSyncTick catches and logs TypeError.
     */
    public function testProcessSyncTickHandlesTypeError(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        // Inject a synchronization action that throws TypeError.
        $syncAction = static function (Logger $log): void {
            throw new TypeError('Test synchronization TypeError');
        };

        processSyncTick(
            $logger,
            60,
            '08:00:00',
            '17:00:00',
            '12:00:00',
            $syncAction
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertIsString($output);

        $this->assertStringContainsString(
            'TypeError Exception: Test synchronization TypeError',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that processSyncTick executes performSync when no
     * synchronization callback is provided.
     *
     * Also exercises gc_collect_cycles() and gc_mem_caches().
     */
    public function testProcessSyncTickExecutesDefaultSyncAction(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        processSyncTick(
            $logger,
            60,
            '08:00:00',
            '17:00:00',
            '12:00:00'
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertIsString($output);

        $this->assertStringContainsString(
            'Tick - 60 more seconds. Inside sync interval, start = 08:00:00 and end = 17:00:00.',
            $output
        );

        $this->assertStringContainsString(
            'Synchronization is complete.',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that runApplication starts successfully.
     */
    public function testRunApplicationStartsSuccessfully(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        $loop = $this->createMock(
            \React\EventLoop\LoopInterface::class
        );

        $loop->expects($this->once())
            ->method('addPeriodicTimer')
            ->with(
                60,
                $this->isInstanceOf(Closure::class)
            );

        $loop->expects($this->once())
            ->method('run');

        runApplication(
            $loop,
            $logger,
            [
                'syncInterval' => 60,
                'syncStart' => '08:00:00',
                'syncEnd' => '17:00:00',
                'timezone' => 'UTC'
            ]
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString(
            'SampleSyncApp version APP_VERSION started',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that runApplication registers a working timer callback.
     */
    public function testRunApplicationRegistersTimerCallback(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        $callback = null;

        $loop = $this->createMock(
            \React\EventLoop\LoopInterface::class
        );

        $loop->expects($this->once())
            ->method('addPeriodicTimer')
            ->willReturnCallback(
                function ($interval, $timerCallback) use (&$callback): void {
                    $this->assertSame(60, $interval);
                    $callback = $timerCallback;
                }
            );

        $loop->expects($this->once())
            ->method('run');

        runApplication(
            $loop,
            $logger,
            [
                'syncInterval' => 60,
                'syncStart' => '00:00:00',
                'syncEnd' => '23:59:59',
                'timezone' => 'UTC'
            ]
        );

        $this->assertNotNull($callback);
        $this->assertIsCallable($callback);

        // Execute the timer callback manually.
        $callback();

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString(
            'Inside sync interval',
            $output
        );

        $this->assertStringContainsString(
            'Synchronization is complete.',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that runApplication handles event loop exceptions.
     */
    public function testRunApplicationHandlesException(): void
    {
        $stream = fopen('php://memory', 'w+');

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        $loop = $this->createMock(
            \React\EventLoop\LoopInterface::class
        );

        $loop->expects($this->once())
            ->method('addPeriodicTimer');

        $loop->expects($this->once())
            ->method('run')
            ->willThrowException(
                new RuntimeException('Test event loop failure')
            );

        runApplication(
            $loop,
            $logger,
            [
                'syncInterval' => 60,
                'syncStart' => '08:00:00',
                'syncEnd' => '17:00:00',
                'timezone' => 'UTC'
            ]
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertStringContainsString(
            'Unknown Exception: Test event loop failure',
            $output
        );

        fclose($stream);
    }

    /**
     * Test that including main.php from PHPUnit
     * does not execute the application directly.
     */
    public function testMainIsNotExecutedDirectlyWhenIncluded(): void
    {
        $this->assertFalse(isExecutedDirectly());
    }

    /**
     * Test that execution is not considered direct
     * when SCRIPT_FILENAME points to another file.
     */
    public function testMainIsNotExecutedWhenAnotherScriptIsRunning(): void
    {
        $originalScript = $_SERVER['SCRIPT_FILENAME'] ?? null;

        try {
            $_SERVER['SCRIPT_FILENAME'] = __FILE__;

            $this->assertFalse(isExecutedDirectly());

        } finally {
            if ($originalScript === null) {
                unset($_SERVER['SCRIPT_FILENAME']);
            } else {
                $_SERVER['SCRIPT_FILENAME'] = $originalScript;
            }
        }
    }


    /**
     * Test that runApplication catches invalid timezone configuration,
     * falls back to UTC, and logs the error.
     */
    public function testRunApplicationHandlesInvalidTimezone(): void
    {
        $stream = fopen('php://memory', 'w+');
        $this->assertIsResource($stream);

        $logger = new Logger('TestLogger');

        $handler = new StreamHandler($stream, Level::Debug);
        $handler->setFormatter(new JsonFormatter());

        $logger->pushHandler($handler);

        $loop = $this->createMock(
            \React\EventLoop\LoopInterface::class
        );

        $loop->expects($this->once())
            ->method('addPeriodicTimer');

        $loop->expects($this->once())
            ->method('run');

        runApplication(
            $loop,
            $logger,
            [
                'syncInterval' => 60,
                'syncStart' => '08:00:00',
                'syncEnd' => '17:00:00',
                'timezone' => 'Invalid/Timezone'
            ]
        );

        rewind($stream);
        $output = stream_get_contents($stream);

        $this->assertIsString($output);
        $this->assertSame('UTC', date_default_timezone_get());
        $this->assertStringContainsString(
            'Invalid timezone configuration:',
            $output
        );
        $this->assertStringContainsString(
            'SampleSyncApp version APP_VERSION started',
            $output
        );

        fclose($stream);
    }


}