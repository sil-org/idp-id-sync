<?php

namespace Sil\Idp\IdSync\_tests\phpunit;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use Sil\Idp\IdSync\common\components\Monitor;

/**
 * Monitor that sends its heartbeat to a Guzzle MockHandler.
 */
class TestMonitor extends Monitor
{
    /** @var MockHandler */
    public $mockHandler;

    protected function getHandlerStack(): HandlerStack
    {
        return HandlerStack::create($this->mockHandler);
    }
}
