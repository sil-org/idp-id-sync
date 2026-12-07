<?php

namespace Sil\Idp\IdSync\_tests\phpunit;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use yii\log\Logger;

class MonitorTest extends TestCase
{
    private const CHECK_DISABLED_BODY =
        '{"error":"check disabled","config":{"NodePingAgent_enabled":false,"check_enabled":false}}';

    private const URL = 'https://monitor.example.com/heartbeat';

    /** @var Logger the global logger before this test replaced it */
    private $previousLogger;

    public function __construct()
    {
        parent::__construct();
        require_once __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
    }

    protected function setUp(): void
    {
        $this->previousLogger = \Yii::getLogger();
        \Yii::setLogger(new Logger());
    }

    protected function tearDown(): void
    {
        \Yii::setLogger($this->previousLogger);
    }

    public function testCheckDisabledIsLoggedAsInfo()
    {
        $this->sendHeartbeat(new Response(409, [], self::CHECK_DISABLED_BODY));

        $this->assertSame([Logger::LEVEL_INFO], $this->getLoggedLevels());
    }

    public function testOtherConflictIsLoggedAsInfo()
    {
        $this->sendHeartbeat(new Response(409, [], 'not json'));

        $this->assertSame([Logger::LEVEL_INFO], $this->getLoggedLevels());
    }

    public function testTooManyRequestsIsLoggedAsInfo()
    {
        $this->sendHeartbeat(new Response(429));

        $this->assertSame([Logger::LEVEL_INFO], $this->getLoggedLevels());
    }

    public function testOtherClientErrorIsLoggedAsError()
    {
        $this->sendHeartbeat(new Response(404));

        $this->assertSame([Logger::LEVEL_ERROR], $this->getLoggedLevels());
    }

    public function testServerErrorIsLoggedAsError()
    {
        $this->sendHeartbeat(new Response(500, [], self::CHECK_DISABLED_BODY));

        $this->assertSame([Logger::LEVEL_ERROR], $this->getLoggedLevels());
    }

    public function testSuccessLogsNothing()
    {
        $this->sendHeartbeat(new Response(200));

        $this->assertSame([], $this->getLoggedLevels());
    }

    public function testConnectionErrorIsLoggedAsError()
    {
        $this->sendHeartbeat(new ConnectException('cURL error 28: timed out', new Request('POST', self::URL)));

        $this->assertSame([Logger::LEVEL_ERROR], $this->getLoggedLevels());
    }

    public function testEmptyUrlSendsNothingAndLogsNothing()
    {
        $monitor = new TestMonitor(['heartbeatUrl' => '']);
        $monitor->mockHandler = new MockHandler([new Response(200)]);

        $monitor->Heartbeat();

        $this->assertSame(1, $monitor->mockHandler->count(), 'A request was sent');
        $this->assertSame([], $this->getLoggedLevels());
    }

    /**
     * @param Response|\Throwable $response what the mock returns (or throws) for the heartbeat request
     */
    private function sendHeartbeat($response): void
    {
        $monitor = new TestMonitor(['heartbeatUrl' => self::URL]);
        $monitor->mockHandler = new MockHandler([$response]);

        $monitor->Heartbeat();

        $this->assertSame(0, $monitor->mockHandler->count(), 'The heartbeat request did not use the mock');
    }

    private function getLoggedLevels(): array
    {
        return array_map(fn ($message) => $message[1], \Yii::getLogger()->messages);
    }
}
