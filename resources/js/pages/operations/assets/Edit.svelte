<script module lang="ts">
    import { edit, index, show } from '@/routes/operations/assets';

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
                title: 'Edit Asset',
                href: edit(0),
            },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger } from '@/components/ui/select';
    import { Textarea } from '@/components/ui/textarea';
    import { update } from '@/routes/operations/assets';

    interface AssetRecord {
        id: number;
        asset_type_id: number;
        asset_tag: string | null;
        name: string;
        url?: string | null;
        hostname: string | null;
        ip_address: string | null;
        operating_system: string | null;
        location: string | null;
        owner_user_id: number | null;
        criticality: string;
        status: string;
        description: string | null;
    }

    interface AssetType {
        id: number;
        name: string;
    }

    interface UserOption {
        id: number;
        name: string;
    }

    let {
        asset,
        assetTypes = [],
        users = [],
        errors = {},
    }: {
        asset: AssetRecord;
        assetTypes: AssetType[];
        users: UserOption[];
        errors?: Record<string, string>;
    } = $props();

    let assetTypeId = $state(String(asset.asset_type_id));
    let assetTag = $state(asset.asset_tag ?? '');
    let name = $state(asset.name);
    let url = $state(asset.url ?? '');
    let hostname = $state(asset.hostname ?? '');
    let ipAddress = $state(asset.ip_address ?? '');
    let operatingSystem = $state(asset.operating_system ?? '');
    let location = $state(asset.location ?? '');
    let ownerUserId = $state(asset.owner_user_id ? String(asset.owner_user_id) : '');
    let criticality = $state(asset.criticality);
    let status = $state(asset.status);
    let description = $state(asset.description ?? '');
    let processing = $state(false);

    const criticalityOptions = [
        { value: 'critical', label: 'Critical' },
        { value: 'high', label: 'High' },
        { value: 'medium', label: 'Medium' },
        { value: 'low', label: 'Low' },
    ];

    const statusOptions = [
        { value: 'active', label: 'Active' },
        { value: 'inactive', label: 'Inactive' },
        { value: 'decommissioned', label: 'Decommissioned' },
    ];

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;
        router.put(
            update.url(asset.id),
            {
                asset_type_id: Number(assetTypeId),
                asset_tag: assetTag || null,
                name,
                url: url || null,
                hostname: hostname || null,
                ip_address: ipAddress || null,
                operating_system: operatingSystem || null,
                location: location || null,
                owner_user_id: ownerUserId ? Number(ownerUserId) : null,
                criticality,
                status,
                description: description || null,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            }
        );
    }
</script>

<AppHead title={`Edit ${asset.asset_tag || asset.name}`} />

<div class="edit-shell">
    <div class="edit-header">
        <div>
            <h1 class="edit-title">Edit Asset · {asset.asset_tag || asset.name}</h1>
            <p class="edit-subtitle">Modify asset metadata, network identifiers, and criticality</p>
        </div>
        <Link href={show(asset.id)}>
            <Button variant="outline" class="btn-back">Back to Details</Button>
        </Link>
    </div>

    {#if Object.keys(errors).length > 0}
        <div class="notice-banner" style="border-color: rgba(239,68,68,0.45); background: rgba(239,68,68,0.12); color: #fca5a5;">
            {Object.values(errors)[0]}
        </div>
    {/if}

    <form onsubmit={handleSubmit} class="form-card">
        <div class="form-grid-2">
            <div class="field">
                <Label>Asset Type *</Label>
                <Select bind:value={assetTypeId}>
                    <SelectTrigger class="field-input">
                        <span>{assetTypes.find((t) => String(t.id) === assetTypeId)?.name || 'Select type'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each assetTypes as t (t.id)}
                            <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label for="asset_tag">Asset Tag</Label>
                <Input id="asset_tag" type="text" bind:value={assetTag} class="field-input" />
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <Label for="name">Asset Name *</Label>
                <Input id="name" type="text" bind:value={name} required class="field-input" />
            </div>

            <div class="field">
                <Label for="hostname">Hostname</Label>
                <Input id="hostname" type="text" bind:value={hostname} class="field-input" />
            </div>
        </div>

        <div class="field">
            <Label for="url">Website URL (Optional)</Label>
            <Input id="url" type="url" bind:value={url} class="field-input" />
        </div>

        <div class="form-grid-3">
            <div class="field">
                <Label for="ip_address">IP Address</Label>
                <Input id="ip_address" type="text" bind:value={ipAddress} class="field-input" />
            </div>

            <div class="field">
                <Label for="os">Operating System</Label>
                <Input id="os" type="text" bind:value={operatingSystem} class="field-input" />
            </div>

            <div class="field">
                <Label for="location">Location</Label>
                <Input id="location" type="text" bind:value={location} class="field-input" />
            </div>
        </div>

        <div class="form-grid-3">
            <div class="field">
                <Label>Criticality *</Label>
                <Select bind:value={criticality}>
                    <SelectTrigger class="field-input">
                        <span>{criticalityOptions.find((o) => o.value === criticality)?.label ?? criticality}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each criticalityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label>Status *</Label>
                <Select bind:value={status}>
                    <SelectTrigger class="field-input">
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? status}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label>Owner</Label>
                <Select bind:value={ownerUserId}>
                    <SelectTrigger class="field-input">
                        <span>{users.find((u) => String(u.id) === ownerUserId)?.name || 'Unassigned'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="">Unassigned</SelectItem>
                        {#each users as u (u.id)}
                            <SelectItem value={String(u.id)}>{u.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>
        </div>

        <div class="field">
            <Label for="description">Description</Label>
            <Textarea
                id="description"
                rows={3}
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                class="field-input"
            />
        </div>

        <div class="form-actions">
            <Link href={show(asset.id)}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Asset'}
            </Button>
        </div>
    </form>
</div>

<style>
    .edit-shell {
        width: 100%;
        max-width: 1380px;
        margin: 0 auto;
        padding: 1.5rem 1.5rem 3rem;
    }

    .edit-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        flex-wrap: wrap;
        padding-bottom: 1.25rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        margin-bottom: 1.25rem;
    }

    .edit-title {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.25;
        color: #f4f6fb;
        margin-bottom: 0.25rem;
    }

    .edit-subtitle {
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

    .form-card {
        padding: 24px;
        border-radius: 12px;
        background: #0e131f;
        border: 1px solid rgba(255, 255, 255, 0.08);
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .form-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
    }

    .form-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
    }

    .field {
        display: flex;
        flex-direction: column;
        gap: 8px;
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

    @media (max-width: 720px) {
        .form-grid-2,
        .form-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
