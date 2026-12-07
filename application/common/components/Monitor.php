<?php

namespace Sil\Idp\IdSync\common\components;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\HandlerStack;
use yii\base\Component;

class Monitor extends Component
{
    /**
     * @var null|string the URL to request for a heartbeat check
     */
    public $heartbeatUrl = '';

    /**
     * @var null|string the HTTP request method (verb) to use for a heartbeat check
     */
    public $heartbeatMethod = '';

    public function Heartbeat()
    {
        if (empty($this->heartbeatUrl)) {
            return;
        }

        $client = new Client(['handler' => $this->getHandlerStack()]);

        $method = 'POST';
        if (!empty($this->heartbeatMethod)) {
            $method = $this->heartbeatMethod;
        }

        try {
            $client->request($method, $this->heartbeatUrl);
        } catch (ClientException $e) {
            if (in_array($e->getResponse()->getStatusCode(), [409, 429], true)) {
                // The monitoring service declined the heartbeat, e.g. because the
                // check is disabled during a scheduled maintenance window (409) or
                // because of rate limiting (429). Not an error.
                \Yii::info('heartbeat declined: ' . $e->getMessage());
                return;
            }
            \Yii::error('heartbeat error: ' . $e->getMessage());
        } catch (\Throwable $e) {
            \Yii::error('heartbeat error: ' . $e->getMessage());
        }
    }

    protected function getHandlerStack(): HandlerStack
    {
        return HandlerStack::create();
    }
}
