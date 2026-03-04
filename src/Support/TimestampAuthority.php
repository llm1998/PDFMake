<?php

declare(strict_types=1);

namespace LMoreli\LaravelPDF\Support;

/**
 * RFC 3161 Timestamp Authority configuration.
 */
readonly class TimestampAuthority
{
    public function __construct(
        public string $host,
        public string $username = '',
        public string $password = '',
        public string $certPath = '',
    ) {}

    /**
     * Request a timestamp token from the TSA.
     *
     * @param string $digest SHA-256 hash of the data to timestamp
     * @return string|null DER-encoded timestamp token, or null on failure
     */
    public function requestTimestamp(string $digest): ?string
    {
        // Build the TSA request (RFC 3161)
        $tsaRequest = $this->buildTSARequest($digest);

        if ($tsaRequest === null) {
            return null;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->host);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $tsaRequest);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/timestamp-query',
            'Content-Length: ' . strlen($tsaRequest),
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        if ($this->username) {
            curl_setopt($ch, CURLOPT_USERPWD, $this->username . ':' . $this->password);
        }

        if ($this->certPath) {
            curl_setopt($ch, CURLOPT_CAINFO, $this->certPath);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            return null;
        }

        return $this->parseTSAResponse($response);
    }

    /**
     * Build a DER-encoded TimeStampReq.
     */
    private function buildTSARequest(string $digest): ?string
    {
        // SHA-256 OID: 2.16.840.1.101.3.4.2.1
        $sha256Oid = hex2bin('0609608648016503040201');

        if ($sha256Oid === false) {
            return null;
        }

        // MessageImprint: SEQUENCE { AlgorithmIdentifier, OCTET STRING hash }
        $algorithmIdentifier = "\x30" . chr(strlen($sha256Oid) + 2) . $sha256Oid . "\x05\x00";
        $hashOctetString = "\x04" . chr(strlen($digest)) . $digest;
        $messageImprint = "\x30" . chr(strlen($algorithmIdentifier) + strlen($hashOctetString))
            . $algorithmIdentifier . $hashOctetString;

        // Version: INTEGER 1
        $version = "\x02\x01\x01";

        // CertReq: BOOLEAN TRUE
        $certReq = "\x01\x01\xff";

        // TimeStampReq: SEQUENCE { version, messageImprint, certReq }
        $body = $version . $messageImprint . $certReq;
        $request = "\x30" . $this->derLength(strlen($body)) . $body;

        return $request;
    }

    /**
     * Parse TSA response and extract the TimeStampToken.
     */
    private function parseTSAResponse(string $response): ?string
    {
        // The response is a TimeStampResp which contains:
        // SEQUENCE { PKIStatusInfo, [TimeStampToken OPTIONAL] }
        // We need to extract the TimeStampToken (a ContentInfo SEQUENCE)

        if (strlen($response) < 10) {
            return null;
        }

        // Simple DER parser to extract the token
        $offset = 0;

        // Outer SEQUENCE
        if (ord($response[$offset]) !== 0x30) {
            return null;
        }
        $offset++;
        $this->readDerLength($response, $offset);

        // PKIStatusInfo SEQUENCE
        if (ord($response[$offset]) !== 0x30) {
            return null;
        }
        $statusOffset = $offset;
        $offset++;
        $statusLen = $this->readDerLength($response, $offset);

        // Check status value (first element should be INTEGER with value 0 = granted)
        if (ord($response[$offset]) !== 0x02) {
            return null;
        }

        $offset = $statusOffset + 1;
        $offset += $this->readDerLength($response, $offset);
        $offset += $statusLen;

        // Remaining bytes are the TimeStampToken
        if ($offset >= strlen($response)) {
            return null;
        }

        return substr($response, $offset);
    }

    private function derLength(int $length): string
    {
        if ($length < 128) {
            return chr($length);
        }

        $bytes = '';
        $temp = $length;
        while ($temp > 0) {
            $bytes = chr($temp & 0xFF) . $bytes;
            $temp >>= 8;
        }

        return chr(0x80 | strlen($bytes)) . $bytes;
    }

    private function readDerLength(string $data, int &$offset): int
    {
        $byte = ord($data[$offset]);
        $offset++;

        if ($byte < 128) {
            return $byte;
        }

        $numBytes = $byte & 0x7F;
        $length = 0;

        for ($i = 0; $i < $numBytes; $i++) {
            $length = ($length << 8) | ord($data[$offset]);
            $offset++;
        }

        return $length;
    }
}
