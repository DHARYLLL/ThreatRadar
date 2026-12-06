<script module lang="ts">
    import { index } from '@/routes/admin/roles';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Roles & Permissions', href: index() },
            { title: 'Edit Role Matrix', href: index() },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import RolePermissionMatrix, { type PermissionGroup } from '@/components/threatradar/RolePermissionMatrix.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Textarea } from '@/components/ui/textarea';
    import { show, update } from '@/routes/admin/roles';

    interface EditableRole {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        permission_ids: number[];
    }

    let {
        role,
        permissionGroups = [],
        lockedPermissionNames = [],
        errors = {},
    }: {
        role: EditableRole;
        permissionGroups: PermissionGroup[];
        lockedPermissionNames?: string[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state(role.name);
    let description = $state(role.description ?? '');
    let permissionIds = $state<number[]>([...role.permission_ids]);
    let processing = $state(false);

    function formatRoleName(raw: string): string {
        return raw.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;

        router.put(
            update.url(role.id),
            {
                name: role.is_system_role ? role.name : name,
                description: description || null,
                permission_ids: permissionIds,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }
</script>

<AppHead title={`Edit Role · ${formatRoleName(role.name)}`} />

<div class="tr-page">
    <PageHeader
        title={`Edit Role: ${formatRoleName(role.name)}`}
        description="Adjust module permissions granted by this role. Changes apply immediately to assigned operators."
    >
        {#snippet actions()}
            <Link href={show(role.id)}>
                <Button variant="outline">Cancel</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <form onsubmit={handleSubmit} class="space-y-5">
        <div class="tr-panel p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-foreground">Role Identity</h2>
                <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                    {role.is_system_role ? 'Built-in System Role' : 'Custom Role'}
                </ThreatBadge>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-foreground">Role Identifier</Label>
                    <Input
                        id="name"
                        type="text"
                        bind:value={name}
                        disabled={role.is_system_role}
                        required
                        class="font-mono"
                    />
                    {#if role.is_system_role}
                        <p class="text-[11px] text-muted-foreground">Built-in system role identifiers are locked to preserve platform integrity.</p>
                    {/if}
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="description" class="text-xs font-medium text-foreground">Description</Label>
                    <Textarea id="description" bind:value={description} rows={2} />
                    <FormFieldError message={errors.description} />
                </div>
            </div>
        </div>

        <RolePermissionMatrix
            {permissionGroups}
            bind:selectedIds={permissionIds}
            {lockedPermissionNames}
            errorMessage={errors.permission_ids}
        />

        <div class="flex items-center justify-end gap-2.5">
            <Link href={show(role.id)}>
                <Button type="button" variant="outline">Cancel</Button>
            </Link>
            <Button type="submit" disabled={processing}>
                {processing ? 'Saving Policy...' : 'Save Role Permissions'}
            </Button>
        </div>
    </form>
</div>
