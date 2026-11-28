<?php

namespace App\Services\Scanner;

use App\Models\Asset;
use App\Models\AssetType;
use App\Models\EventSource;
use App\Models\Integration;
use App\Models\RiskAssessment;
use App\Models\SecurityEvent;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\UrlScan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class WebsiteScannerService
{
    public function __construct(
        public UrlValidationService $urlValidator
    ) {}

    /**
     * Execute the 4-step Website Threat Detection pipeline and persist SOC records.
     */
    public function scanAndPersist(
        string $submittedUrl,
        ?int $userId = null,
        string $assetCriticality = 'medium',
        ?string $notes = null,
        bool $resolveDns = true
    ): UrlScan {
        $startedAt = now();

        // Step 1: URL Normalization & Safety Check (SSRF Guard)
        $target = $this->urlValidator->normalizeAndValidate($submittedUrl, $resolveDns);

        // Step 2: Built-In Passive Analyzers
        $heuristics = $this->analyzeHeuristics($target['normalized_url'], $target['domain'], $target['scheme']);
        $dns = $resolveDns ? $this->analyzeDns($target['domain'], $target['resolved_ip']) : [
            'resolved_ip' => $target['resolved_ip'],
            'a_records' => $target['resolved_ip'] ? [$target['resolved_ip']] : [],
            'mx_records' => [],
            'has_spf' => false,
            'has_dmarc' => false,
        ];
        $http = $this->analyzeHttpAndRedirects($target['normalized_url'], $resolveDns);
        $headersAudit = $this->analyzeSecurityHeaders($http['headers'] ?? [], $http['final_scheme'] ?? $target['scheme']);
        $ssl = $this->analyzeSslCertificate($target['domain'], ($http['final_scheme'] ?? $target['scheme']) === 'https', $resolveDns);

        // Step 3: VirusTotal Threat Intelligence Lookup (Optional)
        $virusTotal = $this->lookupVirusTotal($target['normalized_url']);

        // Step 4: Automated Detection, Risk Scoring & SOC Persistence
        $detectedIssues = $this->buildFindingsList(
            $target,
            $heuristics,
            $dns,
            $http,
            $headersAudit,
            $ssl,
            $virusTotal
        );

        $criticalityFactor = $this->mapCriticalityToFactor($assetCriticality);
        $maxRiskScore = 0.0;

        foreach ($detectedIssues as &$issue) {
            $score = round((0.40 * $issue['likelihood'] + 0.40 * $issue['impact'] + 0.20 * $criticalityFactor) * 20, 2);
            $issue['risk_score'] = $score;
            $issue['risk_level'] = $this->mapScoreToRiskLevel($score);
            if ($score > $maxRiskScore) {
                $maxRiskScore = $score;
            }
        }
        unset($issue);

        $verdict = count($detectedIssues) === 0
            ? 'safe'
            : $this->mapScoreToRiskLevel($maxRiskScore);

        $scanSummary = [
            'notes' => $notes,
            'asset_criticality' => $assetCriticality,
            'heuristics' => $heuristics,
            'dns' => $dns,
            'http' => [
                'status_code' => $http['status_code'],
                'final_url' => $http['final_url'],
                'final_scheme' => $http['final_scheme'],
                'redirect_count' => count($http['redirects']),
                'redirects' => $http['redirects'],
                'server_banner' => $http['server_banner'],
                'powered_by' => $http['powered_by'],
                'has_password_form_over_http' => $http['has_password_form_over_http'],
                'insecure_cookies_count' => $http['insecure_cookies_count'],
                'reachable' => $http['reachable'],
                'fetch_note' => $http['fetch_note'],
            ],
            'security_headers' => $headersAudit,
            'ssl' => $ssl,
            'virustotal' => $virusTotal,
        ];

        return DB::transaction(function () use (
            $target,
            $userId,
            $assetCriticality,
            $http,
            $verdict,
            $maxRiskScore,
            $detectedIssues,
            $scanSummary,
            $virusTotal,
            $criticalityFactor,
            $startedAt
        ): UrlScan {
            $asset = $this->resolveOrCreateWebsiteAsset(
                $target['domain'],
                $target['normalized_url'],
                $target['resolved_ip'],
                $assetCriticality,
                $userId
            );

            $scan = UrlScan::create([
                'submitted_by_user_id' => $userId,
                'asset_id' => $asset->id,
                'submitted_url' => $target['submitted_url'],
                'normalized_url' => $target['normalized_url'],
                'final_url' => $http['final_url'],
                'domain' => $target['domain'],
                'resolved_ip' => $target['resolved_ip'],
                'http_status_code' => $http['status_code'],
                'status' => 'completed',
                'verdict' => $verdict,
                'risk_score' => count($detectedIssues) > 0 ? $maxRiskScore : 0.00,
                'findings_count' => count($detectedIssues),
                'scan_summary' => $scanSummary,
                'started_at' => $startedAt,
                'completed_at' => now(),
            ]);

            $scannerSource = EventSource::firstOrCreate(
                ['name' => 'ThreatRadar Built-In URL Scanner'],
                [
                    'source_type' => 'url_scanner',
                    'description' => 'Automated passive website security analyzer (heuristics, DNS, HTTP headers, SSL/TLS, redirects).',
                ]
            );

            $passiveEvent = SecurityEvent::create([
                'url_scan_id' => $scan->id,
                'event_source_id' => $scannerSource->id,
                'created_by' => $userId,
                'external_event_id' => $scan->scan_number.'-PASSIVE',
                'event_type' => 'url_scan.passive_audit',
                'raw_payload' => [
                    'scan_number' => $scan->scan_number,
                    'target_url' => $scan->normalized_url,
                    'domain' => $scan->domain,
                    'resolved_ip' => $scan->resolved_ip,
                    'verdict' => $scan->verdict,
                    'summary' => $scanSummary,
                ],
                'occurred_at' => $startedAt,
                'received_at' => now(),
            ]);

            $vtEvent = null;
            if (($virusTotal['status'] ?? '') === 'completed') {
                $vtSource = EventSource::firstOrCreate(
                    ['name' => 'VirusTotal URL Intelligence'],
                    [
                        'source_type' => 'virustotal',
                        'description' => 'External multi-engine URL reputation lookup via VirusTotal v3 API.',
                    ]
                );

                $vtEvent = SecurityEvent::create([
                    'url_scan_id' => $scan->id,
                    'event_source_id' => $vtSource->id,
                    'created_by' => $userId,
                    'external_event_id' => $scan->scan_number.'-VT',
                    'event_type' => 'virustotal.url_report',
                    'raw_payload' => $virusTotal,
                    'occurred_at' => $startedAt,
                    'received_at' => now(),
                ]);
            }

            $categoriesByName = ThreatCategory::pluck('id', 'name');
            $createdFindingIds = [];

            foreach ($detectedIssues as $issue) {
                $categoryId = $this->resolveCategoryId($issue['category'], $categoriesByName->all());
                $eventId = ($issue['source'] === 'virustotal' && $vtEvent) ? $vtEvent->id : $passiveEvent->id;

                $finding = ThreatFinding::create([
                    'url_scan_id' => $scan->id,
                    'threat_category_id' => $categoryId,
                    'security_event_id' => $eventId,
                    'created_by' => $userId,
                    'title' => $issue['title'],
                    'description' => $issue['description'],
                    'severity' => $issue['severity'],
                    'status' => 'new',
                    'detected_at' => now(),
                ]);

                $createdFindingIds[] = $finding->id;

                $findingAssetId = DB::table('finding_assets')->insertGetId([
                    'finding_id' => $finding->id,
                    'asset_id' => $asset->id,
                    'relationship_type' => 'affected',
                    'created_at' => now(),
                ]);

                RiskAssessment::create([
                    'finding_id' => $finding->id,
                    'finding_asset_id' => $findingAssetId,
                    'assessed_by' => $userId,
                    'likelihood' => $issue['likelihood'],
                    'impact' => $issue['impact'],
                    'asset_criticality' => $criticalityFactor,
                    'risk_score' => $issue['risk_score'],
                    'risk_level' => $issue['risk_level'],
                    'justification' => sprintf(
                        'Automated website scan assessment (%s): %s',
                        $scan->scan_number,
                        $issue['title']
                    ),
                    'assessed_at' => now(),
                ]);
            }

            if (count($createdFindingIds) > 0) {
                $this->autoProposeCorrelation($scan, $asset, $createdFindingIds, $userId);
            }

            DB::table('audit_logs')->insert([
                'user_id' => $userId,
                'action' => 'url_scan.completed',
                'entity_type' => 'url_scans',
                'entity_id' => $scan->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'scan_number' => $scan->scan_number,
                    'normalized_url' => $scan->normalized_url,
                    'verdict' => $scan->verdict,
                    'risk_score' => $scan->risk_score,
                    'findings_count' => $scan->findings_count,
                ]),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'created_at' => now(),
            ]);

            return $scan;
        });
    }

    /**
     * Analyze URL structure & phishing heuristics.
     *
     * @return array<string, mixed>
     */
    public function analyzeHeuristics(string $url, string $domain, string $scheme): array
    {
        $flags = [];
        $isIpHost = filter_var($domain, FILTER_VALIDATE_IP) !== false;
        $hasPunycode = str_contains($domain, 'xn--');
        $hasAtSymbol = str_contains($url, '@');
        $dotCount = substr_count($domain, '.');
        $excessiveSubdomains = ! $isIpHost && $dotCount >= 4;
        $isLongUrl = strlen($url) > 120;

        $suspiciousTlds = ['.xyz', '.top', '.tk', '.ml', '.gq', '.cf', '.zip', '.mov', '.click', '.work', '.loan'];
        $hasSuspiciousTld = false;
        foreach ($suspiciousTlds as $tld) {
            if (str_ends_with($domain, $tld)) {
                $hasSuspiciousTld = true;
                break;
            }
        }

        $phishingKeywords = ['login', 'signin', 'verify', 'verification', 'secure', 'account', 'update', 'confirm', 'wallet', 'banking', 'password'];
        $matchedKeywords = [];
        $lowerUrl = strtolower($url);
        foreach ($phishingKeywords as $kw) {
            if (str_contains($lowerUrl, $kw)) {
                $matchedKeywords[] = $kw;
            }
        }

        if ($isIpHost) {
            $flags[] = 'URL uses a raw IP address instead of a registered domain name.';
        }
        if ($hasPunycode) {
            $flags[] = 'Domain uses IDN Punycode (xn--), which can indicate a homoglyph spoofing attack.';
        }
        if ($hasAtSymbol) {
            $flags[] = 'URL contains an "@" credential-redirection character.';
        }
        if ($excessiveSubdomains) {
            $flags[] = sprintf('Domain contains %d subdomain levels, a common phishing obfuscation pattern.', $dotCount);
        }
        if ($hasSuspiciousTld) {
            $flags[] = 'Domain uses a high-risk top-level domain frequently abused in phishing campaigns.';
        }
        if ($isLongUrl) {
            $flags[] = sprintf('URL length (%d chars) exceeds 120 characters, often used to hide redirect parameters.', strlen($url));
        }
        if (count($matchedKeywords) > 0 && ($scheme === 'http' || $isIpHost || $hasPunycode || $hasSuspiciousTld)) {
            $flags[] = 'URL contains sensitive credential keywords ('.implode(', ', $matchedKeywords).') combined with untrusted transport or domain signals.';
        }

        return [
            'is_ip_host' => $isIpHost,
            'has_punycode' => $hasPunycode,
            'has_at_symbol' => $hasAtSymbol,
            'subdomain_depth' => $dotCount,
            'excessive_subdomains' => $excessiveSubdomains,
            'has_suspicious_tld' => $hasSuspiciousTld,
            'is_long_url' => $isLongUrl,
            'matched_keywords' => $matchedKeywords,
            'flags' => $flags,
        ];
    }

    /**
     * Resolve DNS & email authentication posture (SPF / DMARC).
     *
     * @return array<string, mixed>
     */
    public function analyzeDns(string $domain, ?string $resolvedIp): array
    {
        if (filter_var($domain, FILTER_VALIDATE_IP)) {
            return [
                'resolved_ip' => $domain,
                'a_records' => [$domain],
                'mx_records' => [],
                'has_spf' => false,
                'has_dmarc' => false,
            ];
        }

        $aRecords = $resolvedIp ? [$resolvedIp] : [];
        $mxRecords = [];
        $hasSpf = false;
        $hasDmarc = false;

        try {
            $txt = @dns_get_record($domain, DNS_TXT);
            if (is_array($txt)) {
                foreach ($txt as $record) {
                    $val = strtolower((string) ($record['txt'] ?? ''));
                    if (str_contains($val, 'v=spf1')) {
                        $hasSpf = true;
                    }
                }
            }

            $dmarcTxt = @dns_get_record('_dmarc.'.$domain, DNS_TXT);
            if (is_array($dmarcTxt)) {
                foreach ($dmarcTxt as $record) {
                    $val = strtolower((string) ($record['txt'] ?? ''));
                    if (str_contains($val, 'v=dmarc1')) {
                        $hasDmarc = true;
                    }
                }
            }

            $mx = @dns_get_record($domain, DNS_MX);
            if (is_array($mx)) {
                foreach ($mx as $record) {
                    if (! empty($record['target'])) {
                        $mxRecords[] = $record['target'];
                    }
                }
            }
        } catch (Throwable) {
            // Gracefully continue if DNS queries fail in restricted environments
        }

        return [
            'resolved_ip' => $resolvedIp,
            'a_records' => $aRecords,
            'mx_records' => array_slice($mxRecords, 0, 5),
            'has_spf' => $hasSpf,
            'has_dmarc' => $hasDmarc,
        ];
    }

    /**
     * Perform bounded HTTP inspection and follow up to 5 safe redirects.
     *
     * @return array<string, mixed>
     */
    public function analyzeHttpAndRedirects(string $initialUrl, bool $resolveDns = true): array
    {
        $currentUrl = $initialUrl;
        $redirects = [];
        $maxHops = 5;
        $statusCode = null;
        $normalizedHeaders = [];
        $bodySample = '';
        $reachable = false;
        $fetchNote = null;
        $insecureCookiesCount = 0;

        for ($hop = 0; $hop <= $maxHops; $hop++) {
            try {
                $response = Http::timeout(6)
                    ->connectTimeout(4)
                    ->withoutRedirecting()
                    ->withHeaders([
                        'User-Agent' => 'ThreatRadar-SecurityScanner/1.0 (+PassiveAudit)',
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    ])
                    ->get($currentUrl);

                $reachable = true;
                $statusCode = $response->status();
                $rawHeaders = $response->headers();
                $normalizedHeaders = [];

                foreach ($rawHeaders as $k => $values) {
                    $lowerKey = strtolower((string) $k);
                    $normalizedHeaders[$lowerKey] = is_array($values) ? implode('; ', $values) : (string) $values;
                }

                if (isset($rawHeaders['Set-Cookie']) || isset($rawHeaders['set-cookie'])) {
                    $cookies = $rawHeaders['Set-Cookie'] ?? $rawHeaders['set-cookie'];
                    foreach ((array) $cookies as $cookieLine) {
                        $lowerCookie = strtolower((string) $cookieLine);
                        if (! str_contains($lowerCookie, 'secure') || ! str_contains($lowerCookie, 'httponly')) {
                            $insecureCookiesCount++;
                        }
                    }
                }

                if (in_array($statusCode, [301, 302, 303, 307, 308], true) && ! empty($normalizedHeaders['location'])) {
                    $location = trim(explode(';', $normalizedHeaders['location'])[0]);
                    $nextUrl = $this->resolveRelativeUrl($currentUrl, $location);

                    // Re-verify SSRF on every redirect hop
                    $validatedHop = $this->urlValidator->normalizeAndValidate($nextUrl, $resolveDns);
                    $redirects[] = [
                        'from' => $currentUrl,
                        'to' => $validatedHop['normalized_url'],
                        'status' => $statusCode,
                    ];
                    $currentUrl = $validatedHop['normalized_url'];

                    continue;
                }

                $bodySample = substr($response->body(), 0, 65536);
                break;
            } catch (Throwable $e) {
                $fetchNote = 'Target did not respond to live HTTP probe (analyzed via offline URL/heuristic checks).';
                break;
            }
        }

        $finalParts = parse_url($currentUrl);
        $finalScheme = strtolower((string) ($finalParts['scheme'] ?? 'https'));
        $hasPasswordForm = (bool) preg_match('/<input[^>]+type=["\']?password["\']?/i', $bodySample);

        return [
            'reachable' => $reachable,
            'status_code' => $statusCode,
            'final_url' => $currentUrl,
            'final_scheme' => $finalScheme,
            'redirects' => $redirects,
            'headers' => $normalizedHeaders,
            'server_banner' => $normalizedHeaders['server'] ?? null,
            'powered_by' => $normalizedHeaders['x-powered-by'] ?? null,
            'access_control_allow_origin' => $normalizedHeaders['access-control-allow-origin'] ?? null,
            'has_password_form_over_http' => $hasPasswordForm && $finalScheme === 'http',
            'insecure_cookies_count' => $insecureCookiesCount,
            'fetch_note' => $fetchNote,
        ];
    }

    /**
     * Audit HTTP security headers.
     *
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    public function analyzeSecurityHeaders(array $headers, string $finalScheme): array
    {
        $checks = [
            'strict-transport-security' => [
                'label' => 'Strict-Transport-Security (HSTS)',
                'present' => ! empty($headers['strict-transport-security']),
                'value' => $headers['strict-transport-security'] ?? null,
            ],
            'content-security-policy' => [
                'label' => 'Content-Security-Policy (CSP)',
                'present' => ! empty($headers['content-security-policy']),
                'value' => $headers['content-security-policy'] ?? null,
            ],
            'x-frame-options' => [
                'label' => 'X-Frame-Options',
                'present' => ! empty($headers['x-frame-options']),
                'value' => $headers['x-frame-options'] ?? null,
            ],
            'x-content-type-options' => [
                'label' => 'X-Content-Type-Options',
                'present' => ! empty($headers['x-content-type-options']),
                'value' => $headers['x-content-type-options'] ?? null,
            ],
            'referrer-policy' => [
                'label' => 'Referrer-Policy',
                'present' => ! empty($headers['referrer-policy']),
                'value' => $headers['referrer-policy'] ?? null,
            ],
            'permissions-policy' => [
                'label' => 'Permissions-Policy',
                'present' => ! empty($headers['permissions-policy']),
                'value' => $headers['permissions-policy'] ?? null,
            ],
        ];

        $presentCount = 0;
        $missing = [];

        foreach ($checks as $key => $info) {
            if ($info['present']) {
                $presentCount++;
            } else {
                $missing[] = $info['label'];
            }
        }

        return [
            'final_scheme' => $finalScheme,
            'present_count' => $presentCount,
            'total_checked' => count($checks),
            'missing' => $missing,
            'headers' => $checks,
        ];
    }

    /**
     * Inspect SSL/TLS certificate on port 443.
     *
     * @return array<string, mixed>
     */
    public function analyzeSslCertificate(string $domain, bool $usesHttps, bool $resolveDns = true): array
    {
        if (! $usesHttps) {
            return [
                'uses_https' => false,
                'valid' => false,
                'issuer' => null,
                'subject' => null,
                'days_remaining' => null,
                'self_signed' => false,
                'note' => 'Target uses unencrypted HTTP transport.',
            ];
        }

        if (! $resolveDns) {
            return [
                'uses_https' => true,
                'valid' => true,
                'issuer' => 'TLS Inspection Skipped (Offline Test Mode)',
                'subject' => $domain,
                'days_remaining' => 90,
                'self_signed' => false,
                'note' => null,
            ];
        }

        try {
            $context = stream_context_create([
                'ssl' => [
                    'capture_peer_cert' => true,
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                ],
            ]);

            $client = @stream_socket_client(
                "ssl://{$domain}:443",
                $errno,
                $errstr,
                4,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (! $client) {
                return [
                    'uses_https' => true,
                    'valid' => false,
                    'issuer' => null,
                    'subject' => null,
                    'days_remaining' => null,
                    'self_signed' => false,
                    'note' => 'Could not establish TLS handshake on port 443.',
                ];
            }

            $params = stream_context_get_params($client);
            fclose($client);

            $certResource = $params['options']['ssl']['peer_certificate'] ?? null;
            $parsed = $certResource ? @openssl_x509_parse($certResource) : false;

            if (! is_array($parsed)) {
                return [
                    'uses_https' => true,
                    'valid' => false,
                    'issuer' => null,
                    'subject' => null,
                    'days_remaining' => null,
                    'self_signed' => false,
                    'note' => 'Unable to parse peer X.509 certificate.',
                ];
            }

            $validTo = (int) ($parsed['validTo_time_t'] ?? 0);
            $validFrom = (int) ($parsed['validFrom_time_t'] ?? 0);
            $nowTs = time();
            $daysRemaining = $validTo > 0 ? (int) floor(($validTo - $nowTs) / 86400) : null;
            $issuerCn = (string) ($parsed['issuer']['CN'] ?? $parsed['issuer']['O'] ?? 'Unknown Issuer');
            $subjectCn = (string) ($parsed['subject']['CN'] ?? $domain);
            $selfSigned = ($issuerCn !== '' && $issuerCn === $subjectCn);
            $isValid = ($nowTs >= $validFrom && $nowTs <= $validTo && ! $selfSigned);

            return [
                'uses_https' => true,
                'valid' => $isValid,
                'issuer' => $issuerCn,
                'subject' => $subjectCn,
                'days_remaining' => $daysRemaining,
                'self_signed' => $selfSigned,
                'note' => $isValid ? 'Valid TLS certificate.' : 'Certificate expired, not yet valid, or self-signed.',
            ];
        } catch (Throwable) {
            return [
                'uses_https' => true,
                'valid' => false,
                'issuer' => null,
                'subject' => null,
                'days_remaining' => null,
                'self_signed' => false,
                'note' => 'TLS inspection timed out or was refused.',
            ];
        }
    }

    /**
     * Query VirusTotal v3 URL Intelligence API when configured.
     *
     * @return array<string, mixed>
     */
    public function lookupVirusTotal(string $normalizedUrl): array
    {
        $apiKey = $this->resolveVirusTotalApiKey();

        if (! $apiKey) {
            return [
                'status' => 'not_configured',
                'malicious' => 0,
                'suspicious' => 0,
                'harmless' => 0,
                'undetected' => 0,
                'categories' => [],
                'note' => 'VirusTotal API key is not configured. Built-in passive analyzers completed normally.',
            ];
        }

        $urlId = rtrim(strtr(base64_encode($normalizedUrl), '+/', '-_'), '=');

        try {
            $response = Http::timeout(8)
                ->withHeaders([
                    'x-apikey' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get("https://www.virustotal.com/api/v3/urls/{$urlId}");

            if ($response->status() === 404) {
                return [
                    'status' => 'completed',
                    'malicious' => 0,
                    'suspicious' => 0,
                    'harmless' => 0,
                    'undetected' => 0,
                    'categories' => [],
                    'note' => 'URL has no prior malicious record in VirusTotal.',
                ];
            }

            if (! $response->successful()) {
                return [
                    'status' => 'error',
                    'malicious' => 0,
                    'suspicious' => 0,
                    'harmless' => 0,
                    'undetected' => 0,
                    'categories' => [],
                    'note' => 'VirusTotal API returned HTTP '.$response->status().'.',
                ];
            }

            $attributes = $response->json('data.attributes') ?? [];
            $stats = $attributes['last_analysis_stats'] ?? [];
            $categories = array_values((array) ($attributes['categories'] ?? []));

            return [
                'status' => 'completed',
                'malicious' => (int) ($stats['malicious'] ?? 0),
                'suspicious' => (int) ($stats['suspicious'] ?? 0),
                'harmless' => (int) ($stats['harmless'] ?? 0),
                'undetected' => (int) ($stats['undetected'] ?? 0),
                'categories' => array_slice(array_unique($categories), 0, 6),
                'note' => 'VirusTotal multi-engine URL lookup succeeded.',
            ];
        } catch (Throwable) {
            return [
                'status' => 'error',
                'malicious' => 0,
                'suspicious' => 0,
                'harmless' => 0,
                'undetected' => 0,
                'categories' => [],
                'note' => 'VirusTotal API request timed out or could not connect.',
            ];
        }
    }

    /**
     * Synthesize normalized Threat Finding definitions from all analyzers.
     *
     * @param  array<string, mixed>  $target
     * @param  array<string, mixed>  $heuristics
     * @param  array<string, mixed>  $dns
     * @param  array<string, mixed>  $http
     * @param  array<string, mixed>  $headersAudit
     * @param  array<string, mixed>  $ssl
     * @param  array<string, mixed>  $virusTotal
     * @return list<array{
     *     category: string,
     *     source: string,
     *     title: string,
     *     description: string,
     *     severity: string,
     *     likelihood: int,
     *     impact: int,
     *     risk_score?: float,
     *     risk_level?: string
     * }>
     */
    protected function buildFindingsList(
        array $target,
        array $heuristics,
        array $dns,
        array $http,
        array $headersAudit,
        array $ssl,
        array $virusTotal
    ): array {
        $issues = [];

        // 1. VirusTotal Phishing / Malware hits
        $vtMalicious = (int) ($virusTotal['malicious'] ?? 0);
        $vtSuspicious = (int) ($virusTotal['suspicious'] ?? 0);
        if ($vtMalicious > 0 || $vtSuspicious >= 2) {
            $vtCategories = strtolower(implode(' ', (array) ($virusTotal['categories'] ?? [])));
            $isPhish = str_contains($vtCategories, 'phish') || str_contains($vtCategories, 'deceptive');
            $issues[] = [
                'category' => $isPhish ? 'Phishing' : 'Malware',
                'source' => 'virustotal',
                'title' => sprintf(
                    'VirusTotal flagged URL (%d malicious, %d suspicious engines)',
                    $vtMalicious,
                    $vtSuspicious
                ),
                'description' => sprintf(
                    'VirusTotal multi-engine intelligence reported %d malicious and %d suspicious detections for %s.',
                    $vtMalicious,
                    $vtSuspicious,
                    $target['normalized_url']
                ),
                'severity' => $vtMalicious >= 3 ? 'critical' : 'high',
                'likelihood' => $vtMalicious >= 3 ? 5 : 4,
                'impact' => $vtMalicious >= 3 ? 5 : 4,
            ];
        }

        // 2. Phishing & URL Heuristics
        $flags = (array) ($heuristics['flags'] ?? []);
        if (count($flags) > 0) {
            $highRiskHeuristic = ! empty($heuristics['has_punycode'])
                || ! empty($heuristics['has_at_symbol'])
                || ! empty($heuristics['is_ip_host']);

            $issues[] = [
                'category' => 'Phishing',
                'source' => 'url_scanner',
                'title' => 'Suspicious URL structure or phishing heuristic indicators detected',
                'description' => "Built-in URL heuristics identified deceptive or high-risk patterns:\n- ".implode("\n- ", $flags),
                'severity' => $highRiskHeuristic ? 'high' : 'medium',
                'likelihood' => $highRiskHeuristic ? 4 : 3,
                'impact' => $highRiskHeuristic ? 4 : 3,
            ];
        }

        // 3. Unencrypted HTTP / SSL-TLS Vulnerabilities & Brute-Force / Data Exposure risks
        if (! ($ssl['uses_https'] ?? true)) {
            $issues[] = [
                'category' => 'Data Exposure',
                'source' => 'url_scanner',
                'title' => 'Website uses unencrypted HTTP transport without TLS encryption',
                'description' => sprintf(
                    'Target URL (%s) is served over plaintext HTTP without redirecting to HTTPS, exposing session traffic and user data in transit.',
                    $http['final_url'] ?? $target['normalized_url']
                ),
                'severity' => 'high',
                'likelihood' => 4,
                'impact' => 4,
            ];
        } elseif (($http['reachable'] ?? false) && ! ($ssl['valid'] ?? true)) {
            $issues[] = [
                'category' => 'Vulnerability',
                'source' => 'url_scanner',
                'title' => 'Invalid, expired, or self-signed SSL/TLS certificate on port 443',
                'description' => sprintf(
                    'SSL/TLS certificate inspection for %s reported: %s',
                    $target['domain'],
                    $ssl['note'] ?? 'Certificate validation failed.'
                ),
                'severity' => 'high',
                'likelihood' => 4,
                'impact' => 4,
            ];
        }

        // 4. Brute-Force / Authentication Surface Risk (Password form over HTTP or unprotected auth keywords over HTTP)
        if (! empty($http['has_password_form_over_http']) || (! ($ssl['uses_https'] ?? true) && count($heuristics['matched_keywords'] ?? []) > 0)) {
            $issues[] = [
                'category' => 'Brute Force',
                'source' => 'url_scanner',
                'title' => 'Unprotected authentication surface exposed over plaintext HTTP',
                'description' => 'An authentication or credential input endpoint is exposed over unencrypted HTTP without TLS or transport-layer session hardening.',
                'severity' => 'high',
                'likelihood' => 4,
                'impact' => 4,
            ];
        }

        // 5. Missing HTTP Security Headers (Vulnerability / Misconfiguration)
        $missingHeaders = (array) ($headersAudit['missing'] ?? []);
        if (($http['reachable'] ?? false) && count($missingHeaders) >= 2) {
            $missingCriticalHeaders = ! ($headersAudit['headers']['content-security-policy']['present'] ?? false)
                || ! ($headersAudit['headers']['strict-transport-security']['present'] ?? false);

            $issues[] = [
                'category' => 'Vulnerability',
                'source' => 'url_scanner',
                'title' => sprintf('Missing %d recommended HTTP security headers', count($missingHeaders)),
                'description' => sprintf(
                    'HTTP response from %s is missing key defensive headers: %s.',
                    $target['domain'],
                    implode(', ', $missingHeaders)
                ),
                'severity' => ($missingCriticalHeaders && count($missingHeaders) >= 4) ? 'medium' : 'low',
                'likelihood' => ($missingCriticalHeaders && count($missingHeaders) >= 4) ? 3 : 2,
                'impact' => 3,
            ];
        }

        // 6. Insecure Cookies / Exposed Server Metadata (Data Exposure)
        $insecureCookies = (int) ($http['insecure_cookies_count'] ?? 0);
        $poweredBy = $http['powered_by'] ?? null;
        if (($http['reachable'] ?? false) && ($insecureCookies > 0 || ! empty($poweredBy))) {
            $details = [];
            if ($insecureCookies > 0) {
                $details[] = sprintf('%d Set-Cookie header(s) missing Secure or HttpOnly flags', $insecureCookies);
            }
            if (! empty($poweredBy)) {
                $details[] = sprintf('X-Powered-By header exposes backend technology (%s)', $poweredBy);
            }

            $issues[] = [
                'category' => 'Data Exposure',
                'source' => 'url_scanner',
                'title' => 'Insecure cookie attributes or server technology disclosure',
                'description' => 'Passive response inspection identified: '.implode('; ', $details).'.',
                'severity' => $insecureCookies > 0 ? 'medium' : 'low',
                'likelihood' => $insecureCookies > 0 ? 3 : 2,
                'impact' => $insecureCookies > 0 ? 3 : 2,
            ];
        }

        return $issues;
    }

    protected function resolveOrCreateWebsiteAsset(
        string $domain,
        string $normalizedUrl,
        ?string $resolvedIp,
        string $criticality,
        ?int $userId
    ): Asset {
        $webAppType = AssetType::firstOrCreate(
            ['name' => 'Web Application'],
            ['description' => 'Public and internal websites, web services, APIs, and portals.']
        );

        $existing = Asset::query()
            ->where('hostname', $domain)
            ->orWhere('url', $normalizedUrl)
            ->first();

        if ($existing) {
            $existing->update([
                'url' => $existing->url ?: $normalizedUrl,
                'ip_address' => $resolvedIp ?: $existing->ip_address,
            ]);

            return $existing;
        }

        return Asset::create([
            'asset_type_id' => $webAppType->id,
            'asset_tag' => $this->generateUniqueCode('assets', 'asset_tag', 'WEB-'),
            'name' => $domain,
            'url' => $normalizedUrl,
            'hostname' => $domain,
            'ip_address' => $resolvedIp,
            'owner_user_id' => $userId,
            'criticality' => in_array($criticality, ['critical', 'high', 'medium', 'low'], true) ? $criticality : 'medium',
            'status' => 'active',
            'description' => 'Automatically registered website asset from ThreatRadar URL Scanner.',
        ]);
    }

    /**
     * Auto-propose correlation groups when a scan produces multiple findings on the same
     * domain/asset, repeats across scans of an asset, or shares a resolved IP with other domains.
     *
     * @param  list<int>  $newFindingIds
     */
    protected function autoProposeCorrelation(UrlScan $scan, Asset $asset, array $newFindingIds, ?int $userId): void
    {
        $creatorId = $userId ?? DB::table('users')->orderBy('id')->value('id');
        if ($creatorId === null) {
            return;
        }

        // 1. Same domain / asset correlation (single multi-finding scan OR repeated scans on same asset)
        $assetFindingIds = DB::table('finding_assets')
            ->where('asset_id', $asset->id)
            ->pluck('finding_id')
            ->all();

        $allDomainFindingIds = array_values(array_unique(array_merge($assetFindingIds, $newFindingIds)));

        if (count($allDomainFindingIds) >= 2) {
            $this->upsertAutoCorrelationGroup(
                groupName: sprintf('Correlated Website Threats: %s', $scan->domain),
                description: sprintf(
                    'Automatically correlated findings targeting domain (%s) and asset (%s).',
                    $scan->domain,
                    $asset->asset_tag ?? $asset->name
                ),
                reason: sprintf('Shared target website domain (%s) across automated URL scans.', $scan->domain),
                findingIds: $allDomainFindingIds,
                creatorId: (int) $creatorId
            );
        }

        // 2. Shared resolved IP infrastructure correlation across distinct domains
        if ($scan->resolved_ip) {
            $sharedIpFindingIds = DB::table('threat_findings')
                ->join('url_scans', 'threat_findings.url_scan_id', '=', 'url_scans.id')
                ->where('url_scans.resolved_ip', $scan->resolved_ip)
                ->where('url_scans.domain', '!=', $scan->domain)
                ->pluck('threat_findings.id')
                ->all();

            if (count($sharedIpFindingIds) > 0) {
                $allIpFindingIds = array_values(array_unique(array_merge($sharedIpFindingIds, $newFindingIds)));
                $this->upsertAutoCorrelationGroup(
                    groupName: sprintf('Shared Infrastructure Threats: %s', $scan->resolved_ip),
                    description: sprintf(
                        'Automatically correlated findings across multiple domains resolving to shared IP address %s.',
                        $scan->resolved_ip
                    ),
                    reason: sprintf('Shared resolved infrastructure IP (%s) across distinct scanned domains.', $scan->resolved_ip),
                    findingIds: $allIpFindingIds,
                    creatorId: (int) $creatorId
                );
            }
        }
    }

    /**
     * @param  list<int>  $findingIds
     */
    protected function upsertAutoCorrelationGroup(
        string $groupName,
        string $description,
        string $reason,
        array $findingIds,
        int $creatorId
    ): void {
        $existingGroup = DB::table('correlation_groups')
            ->where('name', $groupName)
            ->first();

        if (! $existingGroup) {
            $groupNumber = $this->generateUniqueCode('correlation_groups', 'group_number', sprintf('CG-%d-', now()->year));

            $groupId = DB::table('correlation_groups')->insertGetId([
                'group_number' => $groupNumber,
                'created_by' => $creatorId,
                'name' => $groupName,
                'description' => $description,
                'status' => 'proposed',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $groupId = $existingGroup->id;
        }

        foreach ($findingIds as $findingId) {
            DB::table('correlation_findings')->updateOrInsert(
                [
                    'correlation_group_id' => $groupId,
                    'finding_id' => $findingId,
                ],
                [
                    'correlation_reason' => $reason,
                    'added_at' => now(),
                ]
            );
        }
    }

    protected function resolveVirusTotalApiKey(): ?string
    {
        $envKey = config('services.virustotal.key');
        if (is_string($envKey) && trim($envKey) !== '') {
            return trim($envKey);
        }

        $integration = Integration::query()
            ->where('provider', 'virustotal')
            ->where('status', 'active')
            ->whereNotNull('credentials')
            ->first();

        if (! $integration || ! $integration->credentials) {
            return null;
        }

        try {
            return Crypt::decryptString($integration->credentials);
        } catch (Throwable) {
            return $integration->credentials;
        }
    }

    /**
     * @param  array<string, int>  $categoriesByName
     */
    protected function resolveCategoryId(string $preferredName, array $categoriesByName): int
    {
        foreach ($categoriesByName as $name => $id) {
            if (strcasecmp($name, $preferredName) === 0 || str_contains(strtolower($name), strtolower($preferredName))) {
                return (int) $id;
            }
        }

        if (! empty($categoriesByName)) {
            return (int) reset($categoriesByName);
        }

        return ThreatCategory::firstOrCreate(
            ['name' => $preferredName],
            ['description' => 'Automated website threat detection category.']
        )->id;
    }

    protected function mapCriticalityToFactor(string $criticality): int
    {
        return match (strtolower($criticality)) {
            'critical' => 5,
            'high' => 4,
            'medium' => 3,
            'low' => 2,
            default => 3,
        };
    }

    protected function mapScoreToRiskLevel(float $score): string
    {
        if ($score >= 80.0) {
            return 'critical';
        }
        if ($score >= 60.0) {
            return 'high';
        }
        if ($score >= 40.0) {
            return 'medium';
        }

        return 'low';
    }

    protected function resolveRelativeUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return sprintf('%s://%s%s%s', $scheme, $host, $port, $location);
        }

        return sprintf('%s://%s%s/%s', $scheme, $host, $port, ltrim($location, '/'));
    }

    /**
     * Generate a gap-safe sequential code with an existence check to prevent collisions after deletions.
     */
    protected function generateUniqueCode(string $table, string $column, string $prefix): string
    {
        $latest = DB::table($table)
            ->where($column, 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value($column);

        $sequence = is_string($latest) && preg_match('/(\d+)$/', $latest, $matches)
            ? ((int) $matches[1]) + 1
            : (DB::table($table)->count() + 1);

        do {
            $candidate = sprintf('%s%04d', $prefix, $sequence);
            $sequence++;
        } while (DB::table($table)->where($column, $candidate)->exists());

        return $candidate;
    }
}
