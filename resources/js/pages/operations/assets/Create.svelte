<script module lang="ts">
    import { create, index } from '@/routes/operations/assets';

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
                title: 'Register Asset',
                href: create(),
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
    import { store } from '@/routes/operations/assets';

    interface AssetType {
        id: number;
        name: string;
    }

    interface UserOption {
        id: number;
        name: string;
        email: string;
    }

    let {
        assetTypes = [],
        users = [],
        errors = {},
    }: {
        assetTypes: AssetType[];
        users: UserOption[];
        errors?: Record<string, string>;
    } = $props();

    let assetTypeId = $state(assetTypes.length > 0 ? String(assetTypes[0].id) : '');
    let assetTag = $state('');
    let name = $state('');
    let url = $state('');
    let hostname = $state('');
    let ipAddress = $state('');
    let operatingSystem = $state('');
    let location = $state('');
    let ownerUserId = $state('');
    let criticality = $state('medium');
    let status = $state('active');
    let description = $state('');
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
        if (!assetTypeId || processing) return;
        processing = true;
        router.post(
            store.url(),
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

<AppHead title="Register Asset" />

<div class="create-shell">
    <div class="create-header">
        <div>
            <h1 class="create-title">Register Organizational Asset</h1>
            <p class="create-subtitle">
                Add a server, application, or endpoint to track criticality and threat associations
            </p>
        </div>
        <Link href={index()}>
            <Button variant="outline" class="btn-back">Back to Assets</Button>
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
                        <span>{assetTypes.find((t) => String(t.id) === assetTypeId)?.name || 'Select asset type...'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each assetTypes as t (t.id)}
                            <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label for="asset_tag">Asset Tag (Optional, Unique)</Label>
                <Input id="asset_tag" type="text" placeholder="e.g. AST-004" bind:value={assetTag} class="field-input" />
            </div>
        </div>

        <div class="form-grid-2">
            <div class="field">
                <Label for="name">Asset Name *</Label>
                <Input id="name" type="text" placeholder="e.g. Core Identity Gateway" bind:value={name} required class="field-input" />
            </div>

            <div class="field">
                <Label for="hostname">Hostname</Label>
                <Input id="hostname" type="text" placeholder="e.g. idp-gw-01.internal" bind:value={hostname} class="field-input" />
            </div>
        </div>

        <div class="field">
            <Label for="url">Website URL (Optional)</Label>
            <Input id="url" type="url" placeholder="https://example.com" bind:value={url} class="field-input" />
        </div>

        <div class="form-grid-3">
            <div class="field">
                <Label for="ip_address">IP Address (IPv4/IPv6)</Label>
                <Input id="ip_address" type="text" placeholder="e.g. 10.24.10.15" bind:value={ipAddress} class="field-input" />
            </div>

            <div class="field">
                <Label for="operating_system">Operating System</Label>
                <Input id="operating_system" type="text" placeholder="e.g. Ubuntu 24.04 LTS" bind:value={operatingSystem} class="field-input" />
            </div>

            <div class="field">
                <Label for="location">Location</Label>
                <Input id="location" type="text" placeholder="e.g. Primary DC - Rack A2" bind:value={location} class="field-input" />
            </div>
        </div>

        <div class="form-grid-3">
            <div class="field">
                <Label>Criticality *</Label>
                <Select bind:value={criticality}>
                    <SelectTrigger class="field-input">
                        <span>{criticalityOptions.find((o) => o.value === criticality)?.label ?? 'Medium'}</span>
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
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? 'Active'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="field">
                <Label>Asset Owner (Optional)</Label>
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
                placeholder="Role, network zone, or business purpose..."
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
                class="field-input"
            />
        </div>

        <div class="form-actions">
            <Link href={index()}>
                <Button type="button" variant="outline" class="btn-back">Cancel</Button>
            </Link>
            <Button type="submit" class="btn-submit" disabled={processing || !assetTypeId}>
                {processing ? 'Registering...' : 'Register Asset'}
            </Button>
        </div>
    </form>
</div>

<style>
    .create-shell {
        max-width: 960px;
        margin: 0 auto;
        padding: 24px;
    }

    .create-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
        flex-wrap: wrap;
    }

    .create-title {
        font-size: 28px;
        font-weight: 800;
        color: #f3f6ff;
    }

    .create-subtitle {
        font-size: 14px;
        color: #9aa6c4;
        margin-top: 4px;
    }

    .notice-banner {
        padding: 12px 16px;
        border-radius: 12px;
        background: rgba(93, 240, 168, 0.08);
        border: 1px solid rgba(93, 240, 168, 0.24);
        color: #9aa6c4;
        font-size: 13px;
        margin-bottom: 20px;
    }

    .notice-banner strong {
        color: #5df0a8;
    }

    .form-card {
        padding: 24px;
        border-radius: 16px;
        background: rgba(12, 18, 38, 0.55);
        border: 1px solid rgba(150, 175, 230, 0.12);
        backdrop-filter: blur(14px);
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
        background: rgba(6, 10, 24, 0.65);
        border: 1px solid rgba(150, 175, 230, 0.16);
        color: #f3f6ff;
    }

    .form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
    }

    :global(.btn-back) {
        border-color: rgba(150, 175, 230, 0.22);
        color: #f3f6ff;
        background: rgba(255, 255, 255, 0.04);
    }

    :global(.btn-submit) {
        background: linear-gradient(180deg, #5df0a8, #2fd38a);
        color: #032018;
        font-weight: 600;
        border-radius: 999px;
        padding: 10px 22px;
    }

    @media (max-width: 720px) {
        .form-grid-2,
        .form-grid-3 {
            grid-template-columns: 1fr;
        }
    }
</style>
