<?php

namespace Bukxy\HytaleGateway;

use RuntimeException;

class HytaleGatewayQuery
{

    private string $servername;
    private string $host;
    private int $port;
    private int $timeout;

    public function __construct(?string $serverKey = null)
    {
        $key = $serverKey ?? config('hytale-gateway.default', 'default');

        $server = config("hytale-gateway.servers.$key");

        if (!is_array($server)) {
            throw new RuntimeException("Hytale Gateway server [$key] not configured.");
        }

        $this->servername = $server['servername'] ?? '';
        $this->host = (string) ($server['host'] ?? '127.0.0.1');
        $this->port = (int) ($server['port'] ?? 8080);
        $this->timeout = 3;
    }

    private function query() {
        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        if ($sock === false) {
            $isOnline = false;
        }

        socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, [
            'sec'  => $this->timeout,
            'usec' => 0,
        ]);

        $sessionId = random_int(1, 0x0FFFFFFF);

        $sock = socket_create(AF_INET, SOCK_DGRAM, SOL_UDP);
        socket_set_option($sock, SOL_SOCKET, SO_RCVTIMEO, ['sec' => $this->timeout, 'usec' => 0]);

        $sessionId = rand(1, 0x0FFFFFFF);

        // Send handshake packet
        $handshake = pack('n', 0xFEFD) . chr(0x09) . pack('N', $sessionId);
        socket_sendto($sock, $handshake, strlen($handshake), 0, $this->host, $this->port);

        // Catch error to return false when server is offline
        $response = '';
        $ok = @socket_recvfrom($sock, $response, 256, 0, $from, $fromPort);
        if ($ok === false) {
            $errorCode = socket_last_error($sock);
            socket_clear_error($sock);

            // Windows UDP reset (WSAECONNRESET)
            if ($errorCode === 10054) {
                socket_close($sock);
                return false; // closed / not reachable
            }

            // Timeout UDP (Linux)
            if (in_array($errorCode, [11, 110], true)) {
                socket_close($sock);
                return false;
            }

            socket_close($sock);
            throw new \RuntimeException(
                'socket_recvfrom failed [' . $errorCode . ']: ' . socket_strerror($errorCode)
            );
        }

        // Parse challenge token from handshake response
        $challenge = (int) rtrim(substr($response, 5), "\x00");

        // Send full stat request
        $statRequest = pack('n', 0xFEFD) . chr(0x00) . pack('N', $sessionId) . pack('N', $challenge) . pack('N', 0);
        socket_sendto($sock, $statRequest, strlen($statRequest), 0, $this->host, $this->port);

        $response = '';
        if (!socket_recvfrom($sock, $response, 4096, 0, $from, $fromPort)) {
            socket_close($sock);
            return false;
        }

        socket_close($sock);

        // Skip 16-byte header and parse key/value pairs
        $data  = substr($response, 16);
        $parts = explode("\x00\x00\x01player_\x00\x00", $data);
        $pairs = explode("\x00", $parts[0]);

        $info = [];
        for ($i = 0; $i < count($pairs) - 1; $i += 2) {
            $key = $pairs[$i];
            $val = $pairs[$i + 1];
            if ($key !== '') {
                $info[$key] = $val;
            }
        }

        return $info;
    }

    public function resultQuery() {

        $result = $this->query();

        if (!$result) {
            return [
                'is_online'   => false,
                'hostname'    => $this->servername,
                'maxplayers'  => 0,
                'numplayers'  => 0,
                'map'         => 'Unknown',
            ];
        }

        return array_merge(['is_online' => true], $result);
    }

}
