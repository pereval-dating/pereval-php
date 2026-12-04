<?php
declare(strict_types=1);

namespace Pereval;

final class Mcp extends Service
{
    /** For tools/call, also check the result's isError field. */
    public function call(string $method, ?array $params = null)
    {
        $request = ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method];
        if ($params !== null) {
            $request['params'] = (object) $params;
        }
        $reply = $this->http->request('POST', '/mcp', $request);
        if (isset($reply['error'])) {
            throw new RpcException($reply['error']['message'], $reply['error']['code']);
        }
        if (($reply['jsonrpc'] ?? null) !== '2.0' || ($reply['id'] ?? null) !== 1
            || !array_key_exists('result', $reply)) {
            throw new \UnexpectedValueException('Invalid JSON-RPC response');
        }
        return $reply['result'];
    }
}
