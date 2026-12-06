<script module lang="ts">
    import { create, index } from '@/routes/admin/users';

    export const layout = {
        breadcrumbs: [
            { title: 'Administration', href: index() },
            { title: 'Users', href: index() },
            { title: 'Provision User', href: create() },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import PageHeader from '@/components/threatradar/PageHeader.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { store } from '@/routes/admin/users';

    interface RoleOption {
        id: number;
        name: string;
        description: string | null;
        is_system_role: boolean;
        permissions_count: number;
    }

    let {
        roles = [],
        errors = {},
    }: {
        roles: RoleOption[];
        errors?: Record<string, string>;
    } = $props();

    let name = $state('');
    let email = $state('');
    let password = $state('');
    let passwordConfirmation = $state('');
    let isActive = $state(true);
    let markVerified = $state(true);
    let selectedRoleIds = $state<number[]>([]);
    let processing = $state(false);

    function toggleRole(id: number) {
        if (selectedRoleIds.includes(id)) {
            selectedRoleIds = selectedRoleIds.filter((r) => r !== id);
        } else {
            selectedRoleIds = [...selectedRoleIds, id];
        }
    }

    function formatRoleName(raw: string): string {
        return raw.replace(/_/g, ' ').replace(/\b\w/g, (l) => l.toUpperCase());
    }

    function handleSubmit(e: SubmitEvent) {
        e.preventDefault();
        if (processing) return;
        processing = true;

        router.post(
            store.url(),
            {
                name,
                email,
                password,
                password_confirmation: passwordConfirmation,
                is_active: isActive,
                mark_verified: markVerified,
                role_ids: selectedRoleIds,
            },
            {
                onFinish: () => {
                    processing = false;
                },
            },
        );
    }
</script>

<AppHead title="Provision User" />

<div class="tr-page">
    <PageHeader
        title="Provision User Account"
        description="Create a new ThreatRadar operator account and assign role-based permissions."
    >
        {#snippet actions()}
            <Link href={index()}>
                <Button variant="outline">Back to Users</Button>
            </Link>
        {/snippet}
    </PageHeader>

    <form onsubmit={handleSubmit} class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
        <div class="tr-panel p-5 sm:p-6 space-y-5 lg:col-span-7">
            <div>
                <h2 class="text-base font-semibold text-foreground">Operator Identity &amp; Credentials</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Set initial login credentials and account status.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-foreground">Full Name *</Label>
                    <Input id="name" type="text" bind:value={name} required placeholder="e.g. Elena Vance" />
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="email" class="text-xs font-medium text-foreground">Email Address *</Label>
                    <Input id="email" type="email" bind:value={email} required placeholder="elena@organization.local" />
                    <FormFieldError message={errors.email} />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="password" class="text-xs font-medium text-foreground">Password *</Label>
                    <Input id="password" type="password" bind:value={password} required autocomplete="new-password" />
                    <FormFieldError message={errors.password} />
                </div>

                <div class="space-y-1.5">
                    <Label for="password_confirmation" class="text-xs font-medium text-foreground">Confirm Password *</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        bind:value={passwordConfirmation}
                        required
                        autocomplete="new-password"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:divide-x divide-border rounded-lg border border-border bg-[var(--tr-surface-subtle)] overflow-clip">
                <label class="flex items-start gap-3 p-3.5 cursor-pointer hover:bg-[var(--tr-row-hover)] transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={isActive}
                        class="mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-foreground">Account Active</span>
                        <span class="block text-xs text-muted-foreground">Allow user to sign in and access assigned modules.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 p-3.5 cursor-pointer hover:bg-[var(--tr-row-hover)] transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={markVerified}
                        class="mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-foreground">Mark Email Verified</span>
                        <span class="block text-xs text-muted-foreground">Permit immediate login without awaiting verification email.</span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-border pt-4">
                <Link href={index()}>
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
                <Button type="submit" disabled={processing}>
                    {processing ? 'Provisioning...' : 'Provision User'}
                </Button>
            </div>
        </div>

        <div class="tr-panel overflow-clip lg:col-span-5">
            <div class="border-b border-border px-5 py-4">
                <h2 class="text-base font-semibold text-foreground">RBAC Role Assignment</h2>
                <p class="text-xs text-muted-foreground mt-0.5">Select one or more roles ({selectedRoleIds.length} selected).</p>
                <FormFieldError class="mt-2" message={errors.role_ids} />
            </div>

            <div class="divide-y divide-border">
                {#each roles as role (role.id)}
                    {@const checked = selectedRoleIds.includes(role.id)}
                    <button
                        type="button"
                        onclick={() => toggleRole(role.id)}
                        class="w-full text-left px-5 py-3.5 transition-colors cursor-pointer {checked
                            ? 'bg-primary/[0.08]'
                            : 'hover:bg-[var(--tr-row-hover)]'}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <input
                                    type="checkbox"
                                    checked={checked}
                                    tabindex={-1}
                                    readonly
                                    class="pointer-events-none mt-0.5 size-4 rounded border-input bg-[var(--tr-input-bg)] accent-primary"
                                />
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-foreground">
                                            {formatRoleName(role.name)}
                                        </span>
                                        <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                                            {role.is_system_role ? 'System' : 'Custom'}
                                        </ThreatBadge>
                                    </div>
                                    {#if role.description}
                                        <p class="text-xs text-muted-foreground leading-relaxed">{role.description}</p>
                                    {/if}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] text-primary tr-tabular">
                                {role.permissions_count} perms
                            </span>
                        </div>
                    </button>
                {/each}
            </div>
        </div>
    </form>
</div>
