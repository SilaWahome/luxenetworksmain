<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CloudflareService
{
    protected string $baseUrl = 'https://api.cloudflare.com/client/v4';

    public function isConfigured(): bool
    {
        return !empty(config('services.cloudflare.api_token'));
    }

    protected function http()
    {
        $client = Http::withToken((string) config('services.cloudflare.api_token'))
            ->acceptJson()
            ->timeout(15);

        if (app()->environment('local')) {
            $client = $client->withoutVerifying();
        }

        return $client;
    }

    public function resolveAccountId(): ?string
    {
        $configured = trim((string) config('services.cloudflare.account_id'));
        if ($configured !== '') {
            return $configured;
        }

        try {
            $res = $this->http()->get("{$this->baseUrl}/accounts", ['per_page' => 5]);
            $json = $res->json();
            if ($res->successful() && !empty($json['success']) && !empty($json['result'][0]['id'])) {
                return (string) $json['result'][0]['id'];
            }
        } catch (\Throwable $e) {
            Log::warning('Cloudflare resolveAccountId failed', ['error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * Find an existing Cloudflare zone for the domain or create one.
     */
    public function ensureZone(string $domainName): array
    {
        if (!$this->isConfigured()) {
            return ['success' => false, 'message' => 'Cloudflare API token is not configured.'];
        }

        $domainName = strtolower(trim($domainName));

        try {
            $lookup = $this->http()->get("{$this->baseUrl}/zones", ['name' => $domainName]);
            $lookupJson = $lookup->json();

            if ($lookup->successful() && !empty($lookupJson['success']) && !empty($lookupJson['result'][0])) {
                $zone = $lookupJson['result'][0];
                return [
                    'success' => true,
                    'zone_id' => $zone['id'],
                    'status' => $zone['status'] ?? 'pending',
                    'nameservers' => $zone['name_servers'] ?? [],
                ];
            }

            $payload = [
                'name' => $domainName,
                'type' => 'full',
            ];

            $accountId = $this->resolveAccountId();
            if ($accountId) {
                $payload['account'] = ['id' => $accountId];
            }

            $create = $this->http()->post("{$this->baseUrl}/zones", $payload);
            $createJson = $create->json();

            if ($create->successful() && !empty($createJson['success']) && !empty($createJson['result']['id'])) {
                $zone = $createJson['result'];
                return [
                    'success' => true,
                    'zone_id' => $zone['id'],
                    'status' => $zone['status'] ?? 'pending',
                    'nameservers' => $zone['name_servers'] ?? [],
                ];
            }

            $errMsg = $createJson['errors'][0]['message'] ?? 'Failed to create Cloudflare zone.';
            Log::warning('Cloudflare ensureZone error', ['domain' => $domainName, 'response' => $createJson]);

            return ['success' => false, 'message' => $errMsg];
        } catch (\Throwable $e) {
            Log::error('Cloudflare ensureZone exception', ['domain' => $domainName, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Create default root A and www CNAME records if a server IP is configured and records don't already exist.
     */
    public function ensureDefaultDnsRecords(string $zoneId, string $domainName, ?string $ip = null): array
    {
        $targetIp = trim((string) ($ip ?: config('services.cloudflare.default_server_ip')));
        if ($targetIp === '' || !filter_var($targetIp, FILTER_VALIDATE_IP)) {
            return ['success' => true, 'skipped' => true];
        }

        $existing = $this->listDnsRecords($zoneId);
        $records = $existing['records'] ?? [];

        $hasRootA = collect($records)->contains(fn ($r) => ($r['type'] ?? '') === 'A' && ($r['name'] ?? '') === $domainName);
        $hasWww = collect($records)->contains(fn ($r) => in_array($r['type'] ?? '', ['A', 'CNAME'], true) && ($r['name'] ?? '') === "www.{$domainName}");

        if (!$hasRootA) {
            $this->createDnsRecord($zoneId, [
                'type' => 'A',
                'name' => '@',
                'content' => $targetIp,
                'ttl' => 1,
                'proxied' => true,
            ]);
        }

        if (!$hasWww) {
            $this->createDnsRecord($zoneId, [
                'type' => 'CNAME',
                'name' => 'www',
                'content' => $domainName,
                'ttl' => 1,
                'proxied' => true,
            ]);
        }

        return ['success' => true];
    }

    public function listDnsRecords(string $zoneId): array
    {
        if (!$this->isConfigured() || trim($zoneId) === '') {
            return ['success' => false, 'records' => []];
        }

        try {
            $res = $this->http()->get("{$this->baseUrl}/zones/{$zoneId}/dns_records", ['per_page' => 100]);
            $json = $res->json();

            if ($res->successful() && !empty($json['success'])) {
                return ['success' => true, 'records' => $json['result'] ?? []];
            }

            return ['success' => false, 'records' => [], 'message' => $json['errors'][0]['message'] ?? 'Unable to fetch DNS records.'];
        } catch (\Throwable $e) {
            Log::warning('Cloudflare listDnsRecords failed', ['zone_id' => $zoneId, 'error' => $e->getMessage()]);
            return ['success' => false, 'records' => [], 'message' => $e->getMessage()];
        }
    }

    public function createDnsRecord(string $zoneId, array $data): array
    {
        if (!$this->isConfigured() || trim($zoneId) === '') {
            return ['success' => false, 'message' => 'Cloudflare is not configured for this zone.'];
        }

        $type = strtoupper(trim((string) ($data['type'] ?? 'A')));
        $payload = [
            'type' => $type,
            'name' => trim((string) ($data['name'] ?? '@')),
            'content' => trim((string) ($data['content'] ?? '')),
            'ttl' => (int) ($data['ttl'] ?? 1),
        ];

        if (in_array($type, ['A', 'AAAA', 'CNAME'], true)) {
            $payload['proxied'] = (bool) ($data['proxied'] ?? false);
        }

        if ($type === 'MX') {
            $payload['priority'] = (int) ($data['priority'] ?? 10);
        }

        try {
            $res = $this->http()->post("{$this->baseUrl}/zones/{$zoneId}/dns_records", $payload);
            $json = $res->json();

            if ($res->successful() && !empty($json['success'])) {
                return ['success' => true, 'record' => $json['result'] ?? []];
            }

            return ['success' => false, 'message' => $json['errors'][0]['message'] ?? 'Failed to add DNS record.'];
        } catch (\Throwable $e) {
            Log::error('Cloudflare createDnsRecord failed', ['zone_id' => $zoneId, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    public function deleteDnsRecord(string $zoneId, string $recordId): array
    {
        if (!$this->isConfigured() || trim($zoneId) === '' || trim($recordId) === '') {
            return ['success' => false, 'message' => 'Cloudflare zone or record ID missing.'];
        }

        try {
            $res = $this->http()->delete("{$this->baseUrl}/zones/{$zoneId}/dns_records/{$recordId}");
            $json = $res->json();

            if ($res->successful() && !empty($json['success'])) {
                return ['success' => true];
            }

            return ['success' => false, 'message' => $json['errors'][0]['message'] ?? 'Failed to delete DNS record.'];
        } catch (\Throwable $e) {
            Log::error('Cloudflare deleteDnsRecord failed', ['zone_id' => $zoneId, 'record_id' => $recordId, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
}

