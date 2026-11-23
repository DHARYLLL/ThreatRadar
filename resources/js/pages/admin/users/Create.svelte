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
                <h2 class="text-base font-semibold text-[#F4F6FB]">Operator Identity &amp; Credentials</h2>
                <p class="text-xs text-[#98A2B3] mt-0.5">Set initial login credentials and account status.</p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="name" class="text-xs font-medium text-[#CBD5E1]">Full Name *</Label>
                    <Input id="name" type="text" bind:value={name} required placeholder="e.g. Elena Vance" />
                    <FormFieldError message={errors.name} />
                </div>

                <div class="space-y-1.5">
                    <Label for="email" class="text-xs font-medium text-[#CBD5E1]">Email Address *</Label>
                    <Input id="email" type="email" bind:value={email} required placeholder="elena@organization.local" />
                    <FormFieldError message={errors.email} />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <Label for="password" class="text-xs font-medium text-[#CBD5E1]">Password *</Label>
                    <Input id="password" type="password" bind:value={password} required autocomplete="new-password" />
                    <FormFieldError message={errors.password} />
                </div>

                <div class="space-y-1.5">
                    <Label for="password_confirmation" class="text-xs font-medium text-[#CBD5E1]">Confirm Password *</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        bind:value={passwordConfirmation}
                        required
                        autocomplete="new-password"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 border-t border-white/[0.08] pt-4">
                <label class="flex items-start gap-3 rounded-lg border border-white/10 bg-[#090D16] p-3.5 cursor-pointer hover:border-white/20 transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={isActive}
                        class="mt-0.5 size-4 rounded border-white/25 bg-[#07090F] accent-[#38BDF8]"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-[#F4F6FB]">Account Active</span>
                        <span class="block text-xs text-[#98A2B3]">Allow user to sign in and access assigned modules.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 rounded-lg border border-white/10 bg-[#090D16] p-3.5 cursor-pointer hover:border-white/20 transition-colors">
                    <input
                        type="checkbox"
                        bind:checked={markVerified}
                        class="mt-0.5 size-4 rounded border-white/25 bg-[#07090F] accent-[#38BDF8]"
                    />
                    <span class="space-y-0.5">
                        <span class="block text-sm font-medium text-[#F4F6FB]">Mark Email Verified</span>
                        <span class="block text-xs text-[#98A2B3]">Permit immediate login without awaiting verification email.</span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2.5 border-t border-white/[0.08] pt-4">
                <Link href={index()}>
                    <Button type="button" variant="outline">Cancel</Button>
                </Link>
                <Button type="submit" disabled={processing}>
                    {processing ? 'Provisioning...' : 'Provision User'}
                </Button>
            </div>
        </div>

        <div class="tr-panel p-5 sm:p-6 space-y-4 lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-[#F4F6FB]">RBAC Role Assignment</h2>
                    <p class="text-xs text-[#98A2B3] mt-0.5">Select one or more roles ({selectedRoleIds.length} selected).</p>
                </div>
            </div>

            <FormFieldError message={errors.role_ids} />

            <div class="space-y-2.5">
                {#each roles as role (role.id)}
                    {@const checked = selectedRoleIds.includes(role.id)}
                    <button
                        type="button"
                        onclick={() => toggleRole(role.id)}
                        class="w-full text-left rounded-lg border p-3.5 transition-colors cursor-pointer {checked
                            ? 'border-[#38BDF8]/45 bg-[#38BDF8]/[0.08]'
                            : 'border-white/10 bg-[#090D16] hover:border-white/20'}"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <input
                                    type="checkbox"
                                    checked={checked}
                                    tabindex={-1}
                                    readonly
                                    class="pointer-events-none mt-0.5 size-4 rounded border-white/25 accent-[#38BDF8]"
                                />
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-[#F4F6FB]">
                                            {formatRoleName(role.name)}
                                        </span>
                                        <ThreatBadge variant={role.is_system_role ? 'system' : 'default'} size="sm">
                                            {role.is_system_role ? 'System' : 'Custom'}
                                        </ThreatBadge>
                                    </div>
                                    {#if role.description}
                                        <p class="text-xs text-[#98A2B3] leading-relaxed">{role.description}</p>
                                    {/if}
                                </div>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] text-[#7DD3FC] tr-tabular">
                                {role.permissions_count} perms
                            </span>
                        </div>
                    </button>
                {/each}
            </div>
        </div>
    </form>
</div>
