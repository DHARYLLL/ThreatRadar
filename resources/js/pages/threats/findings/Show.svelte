<script module lang="ts">
    import { index, show } from "@/routes/threats/findings";

    export const layout = {
        breadcrumbs: [
            {
                title: "Threat Operations",
                href: index(),
            },
            {
                title: "Threat Findings",
                href: index(),
            },
            {
                title: "Finding Details",
                href: show(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from "@inertiajs/svelte";
    import Copy from "@lucide/svelte/icons/copy";
    import { toast } from "svelte-sonner";
    import AppHead from "@/components/AppHead.svelte";
    import BentoTile from "@/components/threatradar/BentoTile.svelte";
    import FormFieldError from "@/components/threatradar/FormFieldError.svelte";
    import ThreatBadge from "@/components/threatradar/ThreatBadge.svelte";
    import { Button } from "@/components/ui/button";
    import { Label } from "@/components/ui/label";
    import {
        Select,
        SelectContent,
        SelectItem,
        SelectTrigger,
    } from "@/components/ui/select";
    import { Textarea } from "@/components/ui/textarea";
    import { can } from "@/lib/permissions";
    import { show as showAsset } from "@/routes/operations/assets";
    import { show as showScan } from "@/routes/scans";
    import { update as updateFinding } from "@/routes/threats/findings";
    import { store as storeRiskAssessment } from "@/routes/threats/findings/risk";

    const userPermissions = $derived(page.props.auth?.permissions ?? []);
    const canManageFindings = $derived(can(userPermissions, "findings.manage"));

    interface RiskAssessmentItem {
        id: number;
        risk_score: number | string;
        risk_level: "critical" | "high" | "medium" | "low";
        likelihood: number;
        impact: number;
        asset_criticality: number;
        justification: string | null;
        assessed_at: string;
        assessor: {
            name: string;
        } | null;
    }

    interface Finding {
        id: number;
        finding_number: string;
        url_scan_id?: number | null;
        url_scan?: {
            id: number;
            scan_number: string;
            normalized_url: string;
            domain: string;
            resolved_ip: string | null;
            verdict: string;
            risk_score: number | null;
        } | null;
        title: string;
        description: string;
        severity: "critical" | "high" | "medium" | "low";
        status: string;
        detected_at: string | null;
        created_at: string;
        updated_at: string;
        category: {
            id: number;
            name: string;
            description: string | null;
        } | null;
        security_event: {
            id: number;
            external_event_id?: string | null;
            event_type: string;
            raw_payload?: unknown;
            occurred_at: string | null;
            event_source: {
                name: string;
            } | null;
        } | null;
        creator: {
            id: number;
            name: string;
            email: string;
        } | null;
        assets: Array<{
            id: number;
            name: string;
            asset_tag: string | null;
        }>;
        risk_assessments: RiskAssessmentItem[];
    }

    interface FindingAssetOption {
        id: number;
        asset_id: number;
        relationship_type: string;
        asset_name: string;
        asset_tag: string | null;
        criticality: string;
    }

    interface RelatedScan {
        id: number;
        scan_number: string;
        domain: string;
        normalized_url: string;
        resolved_ip: string | null;
        verdict: string;
        risk_score: number | null;
        findings_count: number;
        completed_at: string | null;
        match_reason: string;
    }

    let {
        finding,
        findingAssets = [],
        relatedScans = [],
        errors = {},
    }: {
        finding: Finding;
        findingAssets?: FindingAssetOption[];
        relatedScans?: RelatedScan[];
        errors?: Record<string, string>;
    } = $props();

    const latestRiskAssessment = $derived(
        finding.risk_assessments.length > 0
            ? finding.risk_assessments[0]
            : null,
    );

    let showRawJson = $state(false);
    let showReassessForm = $state(false);
    let findingAssetId = $state("");
    let likelihood = $state("3");
    let impact = $state("3");
    let assetCriticality = $state("3");
    let justification = $state("");
    let riskProcessing = $state(false);

    $effect(() => {
        if (latestRiskAssessment) {
            likelihood = String(latestRiskAssessment.likelihood);
            impact = String(latestRiskAssessment.impact);
            assetCriticality = String(latestRiskAssessment.asset_criticality);
        }
    });

    const calculatedScore = $derived.by(() => {
        const l = Number(likelihood) || 1;
        const i = Number(impact) || 1;
        const a = Number(assetCriticality) || 1;
        return Number(((l * 0.4 + i * 0.4 + a * 0.2) * 20).toFixed(2));
    });

    const derivedLevel = $derived<"critical" | "high" | "medium" | "low">(
        calculatedScore >= 80
            ? "critical"
            : calculatedScore >= 60
              ? "high"
              : calculatedScore >= 40
                ? "medium"
                : "low",
    );

    const scaleOptions = [
        { value: "1", label: "1 — Very Low" },
        { value: "2", label: "2 — Low" },
        { value: "3", label: "3 — Moderate" },
        { value: "4", label: "4 — High" },
        { value: "5", label: "5 — Critical" },
    ];

    const prettyRawPayload = $derived.by(() => {
        const raw = finding.security_event?.raw_payload;
        if (raw === null || raw === undefined) return "{}";
        if (typeof raw === "string") {
            try {
                return JSON.stringify(JSON.parse(raw), null, 2);
            } catch {
                return raw;
            }
        }
        return JSON.stringify(raw, null, 2);
    });

    async function copyRawTelemetry() {
        try {
            await navigator.clipboard.writeText(prettyRawPayload);
            toast.success("Telemetry Copied", {
                description: "Raw JSONB payload copied to clipboard.",
            });
        } catch {
            toast.error("Copy Failed", {
                description: "Unable to access clipboard in this browser context.",
            });
        }
    }

    function handleRiskSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (riskProcessing) return;
        riskProcessing = true;
        router.post(
            storeRiskAssessment.url(finding.id),
            {
                finding_asset_id: findingAssetId ? Number(findingAssetId) : null,
                likelihood: Number(likelihood),
                impact: Number(impact),
                asset_criticality: Number(assetCriticality),
                justification: justification || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    justification = "";
                    showReassessForm = false;
                },
                onFinish: () => {
                    riskProcessing = false;
                },
            },
        );
    }

    function formatDate(iso: string | null): string {
        if (!iso) return "—";
        const d = new Date(iso);
        return Number.isNaN(d.getTime())
            ? iso
            : d.toLocaleString(undefined, {
                  month: "short",
                  day: "numeric",
                  year: "numeric",
                  hour: "2-digit",
                  minute: "2-digit",
              });
    }

    function formatStatus(status: string): string {
        return status
            .replace("_", " ")
            .replace(/\b\w/g, (l) => l.toUpperCase());
    }

    let triageStatus = $state(finding.status);
    let triageSeverity = $state<"critical" | "high" | "medium" | "low">(finding.severity);
    let triageProcessing = $state(false);

    const triageDirty = $derived(
        triageStatus !== finding.status || triageSeverity !== finding.severity,
    );

    function handleTriageSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (triageProcessing) return;
        triageProcessing = true;
        router.put(
            updateFinding.url(finding.id),
            {
                status: triageStatus,
                severity: triageSeverity,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    triageProcessing = false;
                },
            },
        );
    }

    function handleDelete() {
        if (
            confirm(
                "Are you sure you want to delete this finding? This action cannot be undone.",
            )
        ) {
            router.delete(`/threats/findings/${finding.id}`, {
                onSuccess: () => router.visit(index()),
            });
        }
    }
</script>

<AppHead title={`${finding.finding_number} - ${finding.title}`} />

<div class="tr-page">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-5">
        <div class="min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-mono text-xs font-semibold text-primary">{finding.finding_number}</span>
                <ThreatBadge variant={finding.severity} size="sm">{finding.severity}</ThreatBadge>
                <span class="rounded-md border border-border bg-muted px-2 py-0.5 font-mono text-[11px] uppercase text-muted-foreground">
                    {formatStatus(finding.status)}
                </span>
                {#if finding.url_scan}
                    <Link
                        href={showScan({ scan: finding.url_scan.id })}
                        class="rounded-md border border-primary/30 bg-primary/10 px-2 py-0.5 font-mono text-[11px] text-primary transition-colors hover:bg-primary/15"
                    >
                        Source Scan: {finding.url_scan.scan_number}
                    </Link>
                {/if}
            </div>
            <h1 class="text-xl sm:text-2xl font-semibold tracking-tight text-foreground">{finding.title}</h1>
            <div class="flex flex-wrap items-center gap-4 text-xs text-muted-foreground tr-tabular">
                <span>{finding.creator?.name || "System"}</span>
                <span>Detected {formatDate(finding.detected_at)}</span>
            </div>
        </div>
        {#if canManageFindings}
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <Button variant="destructive" size="sm" onclick={handleDelete}>Delete</Button>
            </div>
        {/if}
    </div>

    {#if canManageFindings}
        <form
            onsubmit={handleTriageSubmit}
            class="tr-panel flex flex-wrap items-end justify-between gap-4 px-5 py-3.5"
        >
            <div class="flex flex-wrap items-end gap-4">
                <div class="space-y-1.5 min-w-44">
                    <Label class="text-xs font-medium text-muted-foreground">Triage Status</Label>
                    <Select type="single" bind:value={triageStatus}>
                        <SelectTrigger class="w-full h-9">
                            <span>{formatStatus(triageStatus)}</span>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="new">New</SelectItem>
                            <SelectItem value="investigating">Investigating</SelectItem>
                            <SelectItem value="confirmed">Confirmed</SelectItem>
                            <SelectItem value="false_positive">False Positive</SelectItem>
                            <SelectItem value="resolved">Resolved</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="space-y-1.5 min-w-36">
                    <Label class="text-xs font-medium text-muted-foreground">Severity</Label>
                    <Select type="single" bind:value={triageSeverity}>
                        <SelectTrigger class="w-full h-9">
                            <span class="capitalize">{triageSeverity}</span>
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="critical">Critical</SelectItem>
                            <SelectItem value="high">High</SelectItem>
                            <SelectItem value="medium">Medium</SelectItem>
                            <SelectItem value="low">Low</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs text-muted-foreground hidden sm:inline">
                    Scanner-generated title, description, and category are immutable.
                </span>
                <Button type="submit" size="sm" disabled={triageProcessing || !triageDirty}>
                    {triageProcessing ? "Saving..." : "Save Triage"}
                </Button>
            </div>
        </form>
    {/if}

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <div class="tr-bento items-start">
        <div class="col-span-12 lg:col-span-8 space-y-4">
            <BentoTile title="Description">
                <p class="text-sm leading-relaxed text-foreground whitespace-pre-wrap">{finding.description}</p>
            </BentoTile>

            {#if finding.security_event}
                <BentoTile title="Raw Telemetry Evidence (Read-Only)" bodyClass="p-0">
                    {#snippet headerAction()}
                        <div class="flex items-center gap-2">
                            <Button variant="outline" size="sm" onclick={copyRawTelemetry}>
                                <Copy class="size-3.5" />
                                <span>Copy JSON</span>
                            </Button>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-primary"
                                onclick={() => (showRawJson = !showRawJson)}
                            >
                                {showRawJson ? "Hide JSONB" : "Inspect JSONB"}
                            </Button>
                        </div>
                    {/snippet}

                    <dl class="divide-y divide-border text-sm">
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Event Type</dt>
                            <dd class="font-mono text-xs font-medium text-foreground text-right">{finding.security_event.event_type}</dd>
                        </div>
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Source</dt>
                            <dd class="font-medium text-foreground text-right">
                                {finding.security_event.event_source?.name || "Built-In Scanner"}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 px-5 py-3">
                            <dt class="text-muted-foreground">Occurred</dt>
                            <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                                {formatDate(finding.security_event.occurred_at)}
                            </dd>
                        </div>
                    </dl>

                    {#if showRawJson}
                        <div class="border-t border-border p-5">
                            <pre class="max-h-96 overflow-auto rounded-lg border border-border bg-[var(--tr-input-bg)] p-4 font-mono text-xs leading-relaxed text-foreground"><code>{prettyRawPayload}</code></pre>
                        </div>
                    {/if}
                </BentoTile>
            {/if}

            {#if finding.assets.length > 0}
                <BentoTile title={`Affected Websites (${finding.assets.length})`} bodyClass="p-0">
                    <div class="divide-y divide-border">
                        {#each finding.assets as asset}
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="text-sm font-medium text-foreground truncate">{asset.name}</div>
                                    {#if asset.asset_tag}
                                        <div class="font-mono text-xs text-muted-foreground">{asset.asset_tag}</div>
                                    {/if}
                                </div>
                                <Link href={showAsset(asset.id)}>
                                    <Button variant="ghost" size="sm" class="text-primary">Inspect</Button>
                                </Link>
                            </div>
                        {/each}
                    </div>
                </BentoTile>
            {/if}

            {#if relatedScans.length > 0}
                <BentoTile title={`Related Scans — Same Domain / Shared IP (${relatedScans.length})`} bodyClass="p-0">
                    <div class="divide-y divide-border">
                        {#each relatedScans as rel (rel.id)}
                            <div class="flex items-center justify-between gap-3 px-5 py-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-primary">{rel.scan_number}</span>
                                        <span class="rounded border border-border bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                                            {rel.match_reason}
                                        </span>
                                    </div>
                                    <div class="truncate text-sm font-medium text-foreground">{rel.normalized_url}</div>
                                    <div class="text-xs text-muted-foreground tr-tabular">
                                        {rel.findings_count} finding(s) · {formatDate(rel.completed_at)}
                                    </div>
                                </div>
                                <Link href={showScan({ scan: rel.id })}>
                                    <Button variant="ghost" size="sm" class="text-primary">Report</Button>
                                </Link>
                            </div>
                        {/each}
                    </div>
                </BentoTile>
            {/if}

            <!-- Historical Risk Assessments + Inline Reassessment -->
            <BentoTile title={`Risk Assessment History (${finding.risk_assessments.length})`} bodyClass="p-0">
                {#snippet headerAction()}
                    {#if canManageFindings}
                        <Button
                            variant="outline"
                            size="sm"
                            onclick={() => (showReassessForm = !showReassessForm)}
                        >
                            {showReassessForm ? "Close Form" : "Reassess Risk"}
                        </Button>
                    {/if}
                {/snippet}

                {#if canManageFindings && showReassessForm}
                    <form onsubmit={handleRiskSubmit} class="space-y-4 border-b border-border bg-[var(--tr-surface-subtle)] p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs font-medium text-muted-foreground">
                                Live Score: <strong class="font-mono text-foreground">{calculatedScore.toFixed(2)}</strong>
                            </div>
                            <ThreatBadge variant={derivedLevel} size="sm">
                                {derivedLevel} risk
                            </ThreatBadge>
                        </div>

                        {#if findingAssets.length > 0}
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium text-muted-foreground">Affected Website Scope (Optional)</Label>
                                <Select type="single" bind:value={findingAssetId}>
                                    <SelectTrigger class="w-full">
                                        <span class="truncate">
                                            {findingAssetId
                                                ? findingAssets.find((fa) => String(fa.id) === findingAssetId)?.asset_name
                                                : "Finding-level (all affected websites)"}
                                        </span>
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">Finding-level (no specific website)</SelectItem>
                                        {#each findingAssets as fa (fa.id)}
                                            <SelectItem value={String(fa.id)}>
                                                {fa.asset_tag || `WEB-${fa.asset_id}`} · {fa.asset_name}
                                            </SelectItem>
                                        {/each}
                                    </SelectContent>
                                </Select>
                            </div>
                        {/if}

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium text-muted-foreground">Likelihood (40%)</Label>
                                <Select type="single" bind:value={likelihood}>
                                    <SelectTrigger class="w-full">
                                        <span>{scaleOptions.find((o) => o.value === likelihood)?.label}</span>
                                    </SelectTrigger>
                                    <SelectContent>
                                        {#each scaleOptions as opt (opt.value)}
                                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                        {/each}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium text-muted-foreground">Impact (40%)</Label>
                                <Select type="single" bind:value={impact}>
                                    <SelectTrigger class="w-full">
                                        <span>{scaleOptions.find((o) => o.value === impact)?.label}</span>
                                    </SelectTrigger>
                                    <SelectContent>
                                        {#each scaleOptions as opt (opt.value)}
                                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                        {/each}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="space-y-1.5">
                                <Label class="text-xs font-medium text-muted-foreground">Criticality (20%)</Label>
                                <Select type="single" bind:value={assetCriticality}>
                                    <SelectTrigger class="w-full">
                                        <span>{scaleOptions.find((o) => o.value === assetCriticality)?.label}</span>
                                    </SelectTrigger>
                                    <SelectContent>
                                        {#each scaleOptions as opt (opt.value)}
                                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                                        {/each}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="risk-justification" class="text-xs font-medium text-muted-foreground">Reassessment Justification</Label>
                            <Textarea
                                id="risk-justification"
                                rows={2}
                                placeholder="Explain why Likelihood, Impact, or Asset Criticality changed..."
                                value={justification}
                                oninput={(e: Event) => (justification = (e.currentTarget as HTMLTextAreaElement).value)}
                            />
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <code class="font-mono text-[11px] text-muted-foreground">
                                R = (0.40×{likelihood} + 0.40×{impact} + 0.20×{assetCriticality}) × 20
                            </code>
                            <Button type="submit" size="sm" disabled={riskProcessing}>
                                {riskProcessing ? "Saving..." : "Record Reassessment"}
                            </Button>
                        </div>
                    </form>
                {/if}

                {#if finding.risk_assessments.length > 0}
                    <div class="divide-y divide-border">
                        {#each finding.risk_assessments as ra (ra.id)}
                            <div class="px-5 py-3.5 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-sm font-semibold text-foreground tr-tabular">
                                            {Number(ra.risk_score).toFixed(2)}
                                        </span>
                                        <ThreatBadge variant={ra.risk_level} size="sm">{ra.risk_level}</ThreatBadge>
                                        <span class="font-mono text-[11px] text-muted-foreground">
                                            L:{ra.likelihood} · I:{ra.impact} · A:{ra.asset_criticality}
                                        </span>
                                    </div>
                                    <span class="text-xs text-muted-foreground tr-tabular">
                                        {ra.assessor?.name || "System"} · {formatDate(ra.assessed_at)}
                                    </span>
                                </div>
                                {#if ra.justification}
                                    <p class="text-xs text-muted-foreground leading-relaxed">{ra.justification}</p>
                                {/if}
                            </div>
                        {/each}
                    </div>
                {:else}
                    <p class="p-6 text-center text-sm text-muted-foreground">No risk assessments recorded yet.</p>
                {/if}
            </BentoTile>
        </div>

        <div class="col-span-12 lg:col-span-4 space-y-4">
            <BentoTile title="Classification" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Category</dt>
                        <dd class="font-medium text-foreground text-right">{finding.category?.name || "—"}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Severity</dt>
                        <dd><ThreatBadge variant={finding.severity} size="sm">{finding.severity}</ThreatBadge></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Status</dt>
                        <dd class="font-medium text-foreground text-right">{formatStatus(finding.status)}</dd>
                    </div>
                </dl>
            </BentoTile>

            {#if latestRiskAssessment}
                <BentoTile title="Current Risk Score" bodyClass="p-0">
                    <div class="border-b border-border bg-[var(--tr-surface-subtle)] p-5 text-center space-y-1">
                        <div class="tr-kpi-value text-3xl text-primary">
                            {Number(latestRiskAssessment.risk_score).toFixed(2)}
                        </div>
                        <div class="font-mono text-xs font-semibold uppercase tracking-wider text-primary">
                            {latestRiskAssessment.risk_level}
                        </div>
                    </div>
                    <div class="grid grid-cols-3 divide-x divide-border">
                        <div class="p-4 text-center space-y-0.5">
                            <div class="text-xs text-muted-foreground">Likelihood</div>
                            <div class="tr-kpi-value text-lg text-foreground">{latestRiskAssessment.likelihood}/5</div>
                        </div>
                        <div class="p-4 text-center space-y-0.5">
                            <div class="text-xs text-muted-foreground">Impact</div>
                            <div class="tr-kpi-value text-lg text-foreground">{latestRiskAssessment.impact}/5</div>
                        </div>
                        <div class="p-4 text-center space-y-0.5">
                            <div class="text-xs text-muted-foreground">Criticality</div>
                            <div class="tr-kpi-value text-lg text-foreground">{latestRiskAssessment.asset_criticality}/5</div>
                        </div>
                    </div>
                    {#snippet footer()}
                        <div class="flex flex-col gap-0.5 text-center text-xs text-muted-foreground tr-tabular">
                            <span>Assessed by {latestRiskAssessment.assessor?.name || "System"}</span>
                            <span>{formatDate(latestRiskAssessment.assessed_at)}</span>
                        </div>
                    {/snippet}
                </BentoTile>
            {/if}

            <BentoTile title="Timeline" bodyClass="p-0">
                <dl class="divide-y divide-border text-sm">
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Created</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(finding.created_at)}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 px-5 py-3">
                        <dt class="text-muted-foreground">Last Updated</dt>
                        <dd class="font-mono text-xs text-foreground text-right tr-tabular">
                            {formatDate(finding.updated_at)}
                        </dd>
                    </div>
                </dl>
            </BentoTile>
        </div>
    </div>
</div>
