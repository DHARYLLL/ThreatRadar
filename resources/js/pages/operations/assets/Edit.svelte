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
    import ArrowLeft from '@lucide/svelte/icons/arrow-left';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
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

<div class="tr-page">
    <PageHeader
        title={`Edit Asset · ${asset.asset_tag || asset.name}`}
        description="Modify asset metadata, network identifiers, and criticality"
    >
        {#snippet actions()}
            <Link href={show(asset.id)}>
                <Button variant="outline" size="sm">
                    <ArrowLeft class="size-3.5" />
                    <span>Back to Details</span>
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
                        <span>{assetTypes.find((t) => String(t.id) === assetTypeId)?.name || 'Select type'}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each assetTypes as t (t.id)}
                            <SelectItem value={String(t.id)}>{t.name}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label for="asset_tag" class="text-xs font-medium text-muted-foreground">Asset Tag</Label>
                <Input id="asset_tag" type="text" bind:value={assetTag} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <Label for="name" class="text-xs font-medium text-muted-foreground">Asset Name *</Label>
                <Input id="name" type="text" bind:value={name} required />
            </div>

            <div class="space-y-1.5">
                <Label for="hostname" class="text-xs font-medium text-muted-foreground">Hostname</Label>
                <Input id="hostname" type="text" bind:value={hostname} />
            </div>
        </div>

        <div class="space-y-1.5">
            <Label for="url" class="text-xs font-medium text-muted-foreground">Website URL (Optional)</Label>
            <Input id="url" type="url" bind:value={url} />
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <Label for="ip_address" class="text-xs font-medium text-muted-foreground">IP Address</Label>
                <Input id="ip_address" type="text" bind:value={ipAddress} />
            </div>

            <div class="space-y-1.5">
                <Label for="os" class="text-xs font-medium text-muted-foreground">Operating System</Label>
                <Input id="os" type="text" bind:value={operatingSystem} />
            </div>

            <div class="space-y-1.5">
                <Label for="location" class="text-xs font-medium text-muted-foreground">Location</Label>
                <Input id="location" type="text" bind:value={location} />
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Criticality *</Label>
                <Select type="single" bind:value={criticality}>
                    <SelectTrigger class="w-full">
                        <span>{criticalityOptions.find((o) => o.value === criticality)?.label ?? criticality}</span>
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
                        <span>{statusOptions.find((o) => o.value === status)?.label ?? status}</span>
                    </SelectTrigger>
                    <SelectContent>
                        {#each statusOptions as opt (opt.value)}
                            <SelectItem value={opt.value}>{opt.label}</SelectItem>
                        {/each}
                    </SelectContent>
                </Select>
            </div>

            <div class="space-y-1.5">
                <Label class="text-xs font-medium text-muted-foreground">Owner</Label>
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
                value={description}
                oninput={(e: Event) => (description = (e.currentTarget as HTMLTextAreaElement).value)}
            />
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
            <Link href={show(asset.id)}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Updating...' : 'Update Asset'}
            </Button>
        </div>
    </form>
</div>
