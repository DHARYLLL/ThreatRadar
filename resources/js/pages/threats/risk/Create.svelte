<script module lang="ts">
    import { create, index } from '@/routes/threats/risk';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Threat Management',
                href: index(),
            },
            {
                title: 'Risk Assessments',
                href: index(),
            },
            {
                title: 'Create Assessment',
                href: create(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BentoTile from '@/components/threatradar/BentoTile.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { store } from '@/routes/threats/risk';

    interface FindingOption {
        id: number;
        finding_number: string;
        title: string;
        severity: string;
    }

    interface FindingAssetOption {
        id: number;
        finding_id: number;
        relationship_type: string;
        asset_name: string;
        asset_tag: string;
        criticality: string;
    }

    let {
        findings = [],
        findingAssets = [],
        initialFindingId = null,
        errors = {},
    }: {
        findings: FindingOption[];
        findingAssets: FindingAssetOption[];
        initialFindingId?: string | number | null;
        errors?: Record<string, string>;
    } = $props();

    let findingId = $state(initialFindingId ? String(initialFindingId) : '');
    let findingAssetId = $state('');
    let likelihood = $state('3');
    let impact = $state('3');
    let assetCriticality = $state('3');
    let justification = $state('');
    let processing = $state(false);

    const filteredAssets = $derived(
        findingId
            ? findingAssets.filter((fa) => String(fa.finding_id) === findingId)
            : [],
    );

    const calculatedScore = $derived.by(() => {
        const l = Number(likelihood) || 1;
        const i = Number(impact) || 1;
        const a = Number(assetCriticality) || 1;
        return Number(((l * 0.4 + i * 0.4 + a * 0.2) * 20).toFixed(2));
    });

    const derivedLevel = $derived<'critical' | 'high' | 'medium' | 'low'>(
        calculatedScore >= 80
            ? 'critical'
            : calculatedScore >= 60
              ? 'high'
              : calculatedScore >= 40
                ? 'medium'
                : 'low',
    );

    const scaleOptions = [
        { value: '1', label: '1 — Very Low' },
        { value: '2', label: '2 — Low' },
        { value: '3', label: '3 — Moderate' },
        { value: '4', label: '4 — High' },
        { value: '5', label: '5 — Critical' },
    ];

    $effect(() => {
        if (
            findingAssetId &&
            !filteredAssets.some((fa) => String(fa.id) === findingAssetId)
        ) {
            findingAssetId = '';
        }
    });

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!findingId || processing) return;
        processing = true;
        router.post(
            store.url(),
            {
                finding_id: Number(findingId),
                finding_asset_id: findingAssetId ? Number(findingAssetId) : null,
                likelihood: Number(likelihood),
                impact: Number(impact),
                asset_criticality: Number(assetCriticality),
                justification: justification || null,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title="Analyst Risk Reassessment" />

<div class="tr-page">
    <PageHeader
        title="Analyst Risk Reassessment"
        description="Override an existing scan finding's Likelihood, Impact, or Asset Criticality (1–5 scale) while preserving prior automated scores in history"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">Back to Assessments</Button>
            </Link>
        {/snippet}
    </PageHeader>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <div class="tr-bento items-start">
        <form onsubmit={handleSubmit} class="tr-panel col-span-12 lg:col-span-7 p-6 space-y-5">
            <div class="space-y-1.5">
                <Label for="finding" class="text-xs font-medium text-muted-foreground">Threat Finding *</Label>
                <Select bind:value={findingId}>
                    <SelectTrigger class="w-full">
                        <span class="truncate">
                            {#if findingId}
                                {findings.find((f) => String(f.id) === findingId)?.finding_number} · {findings.find((f) => String(f.id) === findingId)?.title}
                            {:else}
                                Select a threat finding...
                            {/if}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each findings as f (f.id)}
                            <SelectItem value={String(f.id)}>
                                {f.finding_number} — {f.title}
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label for="finding_asset" class="text-xs font-medium text-muted-foreground">Affected Asset Association (Optional)</Label>
                <Select bind:value={findingAssetId} disabled={!findingId || filteredAssets.length === 0}>
                    <SelectTrigger class="w-full">
                        <span class="truncate">
                            {#if !findingId}
                                Select a finding first
                            {:else if filteredAssets.length === 0}
                                No assets linked to selected finding (Finding-level)
                            {:else if findingAssetId}
                                {filteredAssets.find((fa) => String(fa.id) === findingAssetId)?.asset_name}
                            {:else}
                                Finding-level assessment (optional asset scope)
                            {/if}
                        </span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">Finding-level (no specific asset)</SelectItem>
                        {#each filteredAssets as fa (fa.id)}
                            <SelectItem value={String(fa.id)}>
                                {fa.asset_tag} · {fa.asset_name} ({fa.relationship_type})
                            </SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="space-y-1.5">
                    <Label class="text-xs font-medium text-muted-foreground">Likelihood (L, 40%) *</Label>
                    <Select bind:value={likelihood}>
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
                    <Label class="text-xs font-medium text-muted-foreground">Impact (I, 40%) *</Label>
                    <Select bind:value={impact}>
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
                    <Label class="text-xs font-medium text-muted-foreground">Asset Criticality (A, 20%) *</Label>
                    <Select bind:value={assetCriticality}>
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
                <Label for="justification" class="text-xs font-medium text-muted-foreground">Assessment Justification</Label>
                <Textarea
                    id="justification"
                    rows={3}
                    placeholder="Document evidence and reasoning behind Likelihood, Impact, and Asset Criticality ratings..."
                    value={justification}
                    oninput={(e: Event) => (justification = (e.currentTarget as HTMLTextAreaElement).value)}
                />
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-border pt-4">
                <Link href={index()}>
                    <Button type="button" variant="outline" class="w-full sm:w-auto">Cancel</Button>
                </Link>
                <Button type="submit" disabled={processing || !findingId}>
                    {processing ? 'Recording...' : 'Record Risk Assessment'}
                </Button>
            </div>
        </form>

        <!-- Derived Live Risk Preview Card -->
        <BentoTile
            title="Derived Risk Score (Read-Only)"
            class="col-span-12 lg:col-span-5"
            bodyClass="p-0"
        >
            <div class="p-6 text-center space-y-3 border-b border-border">
                <div
                    class="tr-kpi-value text-5xl {derivedLevel === 'critical'
                        ? 'text-[var(--tr-signal-critical)]'
                        : derivedLevel === 'high'
                          ? 'text-[var(--tr-signal-high)]'
                          : derivedLevel === 'medium'
                            ? 'text-[var(--tr-signal-medium)]'
                            : 'text-[var(--tr-signal-low)]'}"
                >
                    {calculatedScore.toFixed(2)}
                </div>
                <div>
                    <ThreatBadge variant={derivedLevel} size="lg">
                        {derivedLevel.toUpperCase()} RISK
                    </ThreatBadge>
                </div>
                <div class="rounded-lg border border-border bg-[var(--tr-input-bg)] px-3 py-2 font-mono text-xs text-primary">
                    <code>R = ({likelihood} × 0.40 + {impact} × 0.40 + {assetCriticality} × 0.20) × 20</code>
                </div>
            </div>
            <dl class="divide-y divide-border text-xs">
                <div class="flex items-center justify-between px-5 py-2.5">
                    <dt class="font-mono text-muted-foreground tr-tabular">80.00 – 100.00</dt>
                    <dd class="font-semibold text-[var(--tr-signal-critical)]">Critical</dd>
                </div>
                <div class="flex items-center justify-between px-5 py-2.5">
                    <dt class="font-mono text-muted-foreground tr-tabular">60.00 – 79.99</dt>
                    <dd class="font-semibold text-[var(--tr-signal-high)]">High</dd>
                </div>
                <div class="flex items-center justify-between px-5 py-2.5">
                    <dt class="font-mono text-muted-foreground tr-tabular">40.00 – 59.99</dt>
                    <dd class="font-semibold text-[var(--tr-signal-medium)]">Medium</dd>
                </div>
                <div class="flex items-center justify-between px-5 py-2.5">
                    <dt class="font-mono text-muted-foreground tr-tabular">20.00 – 39.99</dt>
                    <dd class="font-semibold text-[var(--tr-signal-low)]">Low</dd>
                </div>
            </dl>
        </BentoTile>
    </div>
</div>
