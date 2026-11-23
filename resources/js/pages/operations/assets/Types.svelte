<script module lang="ts">
    import { index, types } from '@/routes/operations/assets';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Operations',
                href: index(),
            },
            {
                title: 'Assets',
                href: index(),
            },
            {
                title: 'Asset Types',
                href: types(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { store as storeType } from '@/routes/operations/assets/types';

    interface AssetTypeRow {
        id: number;
        name: string;
        description: string | null;
        created_at: string;
        assets_count: number;
    }

    let {
        types: assetTypes = [],
        errors = {},
    }: {
        types: AssetTypeRow[];
        errors?: Record<string, string>;
    } = $props();

    let newName = $state('');
    let newDescription = $state('');
    let processing = $state(false);

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (!newName.trim() || processing) return;
        processing = true;
        router.post(
            storeType.url(),
            {
                name: newName,
                description: newDescription || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    newName = '';
                    newDescription = '';
                },
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title="Asset Types" />

<div class="types-shell">
    <div class="types-header">
        <div>
            <h1 class="types-title">Asset Types</h1>
            <p class="types-subtitle">Classification categories for organizational hardware and software assets</p>
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Assets</Button>
        </Link>
    </div>

    <div class="types-grid">
        <div class="table-card">
            <table class="types-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Assets</th>
                    </tr>
                </thead>
                <tbody>
                    {#each assetTypes as t (t.id)}
                        <tr>
                            <td class="type-name">{t.name}</td>
                            <td class="muted-cell">{t.description ?? '—'}</td>
                            <td>
                                <ThreatBadge variant="system" size="sm">{t.assets_count}</ThreatBadge>
                            </td>
                        </tr>
                    {/each}
                </tbody>
            </table>
        </div>

        <form onsubmit={handleSubmit} class="form-card">
            <h2 class="form-title">Add Asset Type</h2>
            {#if errors?.name}
                <p style="color: #fca5a5; font-size: 0.85rem; margin-bottom: 10px;">{errors.name}</p>
            {/if}
            <div class="field">
                <Label for="type_name">Type Name *</Label>
                <Input id="type_name" type="text" placeholder="e.g. Container Cluster" bind:value={newName} required class="field-input" />
            </div>
            <div class="field">
                <Label for="type_desc">Description</Label>
                <Textarea
                    id="type_desc"
                    rows={3}
                    placeholder="Optional classification notes..."
                    value={newDescription}
                    oninput={(e: Event) => (newDescription = (e.currentTarget as HTMLTextAreaElement).value)}
                    class="field-input"
                />
            </div>
            <Button type="submit" class="btn-submit" disabled={processing}>
                {processing ? 'Adding...' : 'Add Asset Type'}
            </Button>
        </form>
    </div>
</div>

<style>
    .types-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .types-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .types-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .types-subtitle {
        font-size: 14px;
        color: #98a2b3;
        margin-top: 4px;
    }

    :global(.btn-back) {
        border-color: rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
        background: rgba(255, 255, 255, 0.04);
    }

    .types-grid {
        display: grid;
        grid-template-columns: 1.5fr 1fr;
        gap: 20px;
        align-items: start;
    }

    .table-card,
    .form-card {
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 12px;
    }

    .table-card {
        overflow-x: auto;
    }

    .types-table {
        width: 100%;
        border-collapse: collapse;
    }

    .types-table thead {
        background: #090d16;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .types-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #98a2b3;
        text-transform: uppercase;
    }

    .types-table tbody tr {
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    }

    .types-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f4f6fb;
    }

    .type-name {
        font-weight: 600;
        color: #38bdf8;
    }

    .muted-cell {
        color: #98a2b3;
        font-size: 13px;
    }

    .form-card {
        padding: 20px;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .form-title {
        font-size: 16px;
        font-weight: 700;
        color: #f4f6fb;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    :global(.field-input) {
        background: #090d16;
        border: 1px solid rgba(255, 255, 255, 0.14);
        color: #f4f6fb;
    }

    :global(.btn-submit) {
        background: #38bdf8;
        color: #031525;
        font-weight: 600;
        border-radius: 8px;
    }

    @media (max-width: 900px) {
        .types-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
