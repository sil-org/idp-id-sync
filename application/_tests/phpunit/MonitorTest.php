<?php

namespace Sil\Idp\IdSync\_tests\phpunit;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use yii\log\Logger;

class MonitorTest extends TestCase
{
    private const CHECK_DISABLED_BODY =
        '{"error":"check disabled","config":{"NodePingAgent_enabled":false,"check_enabled":false}}';

    public function __construct()
    {
        parent::__construct();
        require_once __DIR__ . '/../../vendor/yiisoft/yii2/Yii.php';
    }

    protected function setUp(): void
    {
        \Yii::setLogger(new Logger());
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

    private function sendHeartbeat(Response $response): void
    {
        $monitor = new TestMonitor(['heartbeatUrl' => 'https://monitor.example.com/heartbeat']);
        $monitor->mockHandler = new MockHandler([$response]);
        $monitor->Heartbeat();
    }

    private function getLoggedLevels(): array
    {
        return array_map(fn ($message) => $message[1], \Yii::getLogger()->messages);
    }
}
