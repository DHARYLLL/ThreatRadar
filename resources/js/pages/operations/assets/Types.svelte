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
        max-width: 1180px;
        margin: 0 auto;
        padding: 24px;
    }

    .types-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }

    .types-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
    }

    .types-subtitle {
        font-size: 14px;
        color: #9aa6c4;
        margin-top: 4px;
    }

    :global(.btn-back) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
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
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        border-radius: 16px;
        backdrop-filter: blur(14px);
    }

    .table-card {
        overflow-x: auto;
    }

    .types-table {
        width: 100%;
        border-collapse: collapse;
    }

    .types-table thead {
        background: rgba(6, 10, 24, 0.6);
        border-bottom: 1px solid rgba(150, 175, 230, 0.12);
    }

    .types-table th {
        padding: 14px 16px;
        text-align: left;
        font-size: 12px;
        font-weight: 600;
        color: #9aa6c4;
        text-transform: uppercase;
    }

    .types-table tbody tr {
        border-bottom: 1px solid rgba(150, 175, 230, 0.08);
    }

    .types-table td {
        padding: 14px 16px;
        font-size: 14px;
        color: #f3f6ff;
    }

    .type-name {
        font-weight: 600;
        color: #5df0a8;
    }

    .muted-cell {
        color: #9aa6c4;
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
        color: #f3f6ff;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    :global(.field-input) {
        background: rgba(6, 10, 24, 0.65);
        border: 1px solid rgba(150, 175, 230, 0.16);
        color: #f3f6ff;
    }

    :global(.btn-submit) {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        border-radius: 999px;
    }

    @media (max-width: 900px) {
        .types-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
