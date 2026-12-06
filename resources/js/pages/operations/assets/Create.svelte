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
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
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

<div class="tr-page">
    <PageHeader
        title="Register Organizational Asset"
        description="Add a server, application, or endpoint to track criticality and threat associations"
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Assets</span>
                </Button>
            </Link>
        {/snippet}
    </PageHeader>

    {#if Object.keys(errors).length > 0}
        <FormFieldError message={Object.values(errors)[0]} />
    {/if}

    <form onsubmit={handleSubmit} class="tr-panel p-6 space-y-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Asset Type *</Label>
                <Select type="single" bind:value={assetTypeId}>
                    <SelectTrigger class="w-full">
                        <span>{assetTypes.find((t) => String(t.id) === assetTypeId)?.name || 'Select asset type...'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each assetTypes as t (t.id)}
                            <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label for="asset_tag" class="text-xs font-medium text-muted-foreground">Asset Tag (Optional, Unique)</Label>
                <Input id="asset_tag" type="text" placeholder="e.g. AST-004" bind:value={assetTag} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Asset Name *</Label>
                <Input id="name" type="text" placeholder="e.g. Core Identity Gateway" bind:value={name} required />
            </div>

            <div class="space-y-1.5">
                <Label for="hostname" class="text-xs font-medium text-muted-foreground">Hostname</Label>
                <Input id="hostname" type="text" placeholder="e.g. idp-gw-01.internal" bind:value={hostname} />
            </div>
        </div>

        <div class="space-y-1.5">
            <Label for="url" class="text-xs font-medium text-muted-foreground">Website URL (Optional)</Label>
            <Input id="url" type="url" placeholder="https://example.com" bind:value={url} />
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <Label for="ip_address" class="text-xs font-medium text-muted-foreground">IP Address (IPv4/IPv6)</Label>
                <Input id="ip_address" type="text" placeholder="e.g. 10.24.10.15" bind:value={ipAddress} />
            </div>

            <div class="space-y-1.5">
                <Label for="operating_system" class="text-xs font-medium text-muted-foreground">Operating System</Label>
                <Input id="operating_system" type="text" placeholder="e.g. Ubuntu 24.04 LTS" bind:value={operatingSystem} />
            </div>

            <div class="space-y-1.5">
                <Label for="location" class="text-xs font-medium text-muted-foreground">Location</Label>
                <Input id="location" type="text" placeholder="e.g. Primary DC - Rack A2" bind:value={location} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Criticality *</Label>
                <Select type="single" bind:value={criticality}>
                    <SelectTrigger class="w-full">
                        <span>{criticalityOptions.find((o) => o.value === criticality)?.label ?? 'Medium'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each criticalityOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Status *</Label>
                <Select type="single" bind:value={status}>
                    <SelectTrigger class="w-full">
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? 'Active'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Asset Owner (Optional)</Label>
                <Select type="single" bind:value={ownerUserId}>
                    <SelectTrigger class="w-full">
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

        <div class="space-y-1.5">
            <Label for="description" class="text-xs font-medium text-muted-foreground">Description</Label>
            <Textarea
                id="description"
                rows={3}
                placeholder="Role, network zone, or business purpose..."
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
            />
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
            <Link href={index()}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing || !assetTypeId}>
                {processing ? 'Registering...' : 'Register Asset'}
            </Button>
        </div>
    </form>
</div>
