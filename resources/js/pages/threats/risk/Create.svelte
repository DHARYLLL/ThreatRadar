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

<div class="create-shell">
    <div class="create-header">
        <div>
            <h1 class="create-title">Analyst Risk Reassessment</h1>
            <p class="create-subtitle">
                Override an existing scan finding's Likelihood, Impact, or Asset Criticality (1–5 scale) while preserving prior automated scores in history
            </p>
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Assessments</Button>
        </Link>
    </div>

    {#if Object.keys(errors).length > 0}
        <div class="notice-banner" style="border-color: rgba(239,68,68,0.45); background: rgba(239,68,68,0.12); color: #fca5a5;">
            {Object.values(errors)[0]}
        </div>
    {/if}

    <div class="layout-grid">
        <form onsubmit={handleSubmit} class="form-card">
            <div class="field">
                <Label for="finding">Threat Finding *</Label>
                <Select bind:value={findingId}>
                    <SelectTrigger class="field-input">
                        <span>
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

            <div class="field">
                <Label for="finding_asset">Affected Asset Association (Optional)</Label>
                <Select bind:value={findingAssetId} disabled={!findingId || filteredAssets.length === 0}>
                    <SelectTrigger class="field-input">
                        <span>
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

            <div class="factors-grid">
                <div class="field">
                    <Label>Likelihood (L, 40%) *</Label>
                    <Select bind:value={likelihood}>
                        <SelectTrigger class="field-input">
                            <span>{scaleOptions.find((o) => o.value === likelihood)?.label}</span>
                        </SelectTrigger>
                        <SelectContent>
                            {#each scaleOptions as opt (opt.value)}
                                <SelectItem value={opt.value}>{opt.label}</SelectItem>
                            {/each}
                        </SelectContent>
                    </Select>
                </div>

                <div class="field">
                    <Label>Impact (I, 40%) *</Label>
                    <Select bind:value={impact}>
                        <SelectTrigger class="field-input">
                            <span>{scaleOptions.find((o) => o.value === impact)?.label}</span>
                        </SelectTrigger>
                        <SelectContent>
                            {#each scaleOptions as opt (opt.value)}
                                <SelectItem value={opt.value}>{opt.label}</SelectItem>
                            {/each}
                        </SelectContent>
                    </Select>
                </div>

                <div class="field">
                    <Label>Asset Criticality (A, 20%) *</Label>
                    <Select bind:value={assetCriticality}>
                        <SelectTrigger class="field-input">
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

            <div class="field">
                <Label for="justification">Assessment Justification</Label>
                <Textarea
                    id="justification"
                    rows={3}
                    placeholder="Document evidence and reasoning behind Likelihood, Impact, and Asset Criticality ratings..."
                    value={justification}
                    oninput={(e: Event) => (justification = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="field-input"
                />
            </div>

            <div class="form-actions">
                <Link href={index()}>
                    <Button type="button" variant="outline" class="btn-back">Cancel</Button>
                </Link>
                <Button type="submit" class="btn-submit" disabled={processing || !findingId}>
                    {processing ? 'Recording...' : 'Record Risk Assessment'}
                </Button>
            </div>
        </form>

        <!-- Derived Live Risk Preview Card -->
        <div class="preview-card">
            <div class="preview-label">Derived Risk Score (Read-Only)</div>
            <div class="preview-score">{calculatedScore.toFixed(2)}</div>
            <div class="preview-badge">
                <ThreatBadge variant={derivedLevel} size="lg">
                    {derivedLevel.toUpperCase()} RISK
                </ThreatBadge>
            </div>
            <div class="formula-box">
                <code>R = ({likelihood} × 0.40 + {impact} × 0.40 + {assetCriticality} × 0.20) × 20</code>
            </div>
            <div class="bands">
                <div class="band"><span>80.00 – 100.00</span><span class="crit">Critical</span></div>
                <div class="band"><span>60.00 – 79.99</span><span class="high">High</span></div>
                <div class="band"><span>40.00 – 59.99</span><span class="med">Medium</span></div>
                <div class="band"><span>20.00 – 39.99</span><span class="low">Low</span></div>
            </div>
        </div>
    </div>
</div>

<style>
    .create-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .create-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .create-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .create-subtitle {
        font-size: 14px;
        color: #98a2b3;
        margin-top: 4px;
    }

    .notice-banner {
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(56, 189, 248, 0.08);
        border: 1px solid rgba(56, 189, 248, 0.24);
        color: #98a2b3;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .notice-banner strong {
        color: #38bdf8;
    }

    .layout-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 20px;
        align-items: start;
    }

    .form-card,
    .preview-card {
        padding: 24px;
        border-radius: 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
    }

    .form-card {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }

    .factors-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    :global(.field-input) {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        padding-top: 8px;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-submit) {
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        border-radius: 8px;
        padding: 10px 22px;
    }

    .preview-card {
        text-align: center;
        display: flex;
        flex-direction: column;
        gap: 14px;
    }

    .preview-label {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.12em;
        color: #98a2b3;
    }

    .preview-score {
        font-size: 48px;
        font-weight: 800;
        color: #f4f6fb;
        line-height: 1;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    .formula-box {
        padding: 10px 12px;
        border-radius: 10px;
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 12px;
        color: #38bdf8;
    }

    .bands {
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding-top: 8px;
        border-top: 1px solid rgba(255, 255, 255, 0.08);
        font-size: 12.5px;
    }

    .band {
        display: flex;
        justify-content: space-between;
        color: #98a2b3;
    }

    .band .crit { color: #ef4444; font-weight: 600; }
    .band .high { color: #f97316; font-weight: 600; }
    .band .med { color: #f59e0b; font-weight: 600; }
    .band .low { color: #38bdf8; font-weight: 600; }

    @media (max-width: 900px) {
        .layout-grid,
        .factors-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
