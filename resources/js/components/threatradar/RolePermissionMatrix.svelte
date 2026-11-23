<script lang="ts">
    import Lock from '@lucide/svelte/icons/lock';
    import FormFieldError from '@/components/threatradar/FormFieldError.svelte';
    import ThreatBadge from '@/components/threatradar/ThreatBadge.svelte';

    export interface PermissionItem {
        id: number;
        name: string;
        description: string | null;
    }

    export interface PermissionGroup {
        module: string;
        label: string;
        permissions: PermissionItem[];
    }

    let {
        permissionGroups = [],
        selectedIds = $bindable([]),
        lockedPermissionNames = [],
        errorMessage,
    }: {
        permissionGroups: PermissionGroup[];
        selectedIds: number[];
        lockedPermissionNames?: string[];
        errorMessage?: string;
    } = $props();

    const totalPermissions = $derived(
        permissionGroups.reduce((acc, g) => acc + g.permissions.length, 0),
    );

    function isLocked(permName: string): boolean {
        return lockedPermissionNames.includes(permName);
    }

    function togglePermission(perm: PermissionItem) {
        if (isLocked(perm.name)) return;
        if (selectedIds.includes(perm.id)) {
            selectedIds = selectedIds.filter((id) => id !== perm.id);
        } else {
            selectedIds = [...selectedIds, perm.id];
        }
    }

    function toggleModule(group: PermissionGroup) {
        const selectable = group.permissions.filter((p) => !isLocked(p.name));
        if (selectable.length === 0) return;

        const allSelected = selectable.every((p) => selectedIds.includes(p.id));
        if (allSelected) {
            const removeIds = new Set(selectable.map((p) => p.id));
            selectedIds = selectedIds.filter((id) => !removeIds.has(id));
        } else {
            const next = new Set(selectedIds);
            for (const p of selectable) {
                next.add(p.id);
            }
            selectedIds = Array.from(next);
        }
    }
</script>

<div class="tr-panel p-5 sm:p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base font-semibold text-[#F4F6FB]">Module Permission Matrix</h2>
            <p class="text-xs text-[#98A2B3] mt-0.5">
                Configure backend-enforced permissions for each ThreatRadar module ({selectedIds.length} of {totalPermissions} enabled).
            </p>
        </div>
        <ThreatBadge variant="system" size="sm">
            {selectedIds.length} / {totalPermissions} Active
        </ThreatBadge>
    </div>

    <FormFieldError message={errorMessage} />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        {#each permissionGroups as group (group.module)}
            {@const selectedCount = group.permissions.filter((p) => selectedIds.includes(p.id)).length}
            {@const allUnlockedSelected = group.permissions
                .filter((p) => !isLocked(p.name))
                .every((p) => selectedIds.includes(p.id))}
            <div class="rounded-lg border border-white/[0.08] bg-[#090D16] p-4 space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-white/[0.06] pb-2.5">
                    <div class="flex items-center gap-2">
                        <span class="font-mono text-xs font-semibold uppercase tracking-wider text-[#38BDF8]">
                            {group.label}
                        </span>
                        <span class="font-mono text-[11px] text-[#6B7280] tr-tabular">
                            {selectedCount}/{group.permissions.length}
                        </span>
                    </div>
                    {#if group.permissions.some((p) => !isLocked(p.name))}
                        <button
                            type="button"
                            onclick={() => toggleModule(group)}
                            class="text-[11px] font-medium text-[#7DD3FC] hover:text-[#38BDF8] cursor-pointer"
                        >
                            {allUnlockedSelected ? 'Clear Module' : 'Select All'}
                        </button>
                    {/if}
                </div>

                <div class="space-y-2">
                    {#each group.permissions as perm (perm.id)}
                        {@const checked = selectedIds.includes(perm.id)}
                        {@const locked = isLocked(perm.name)}
                        <button
                            type="button"
                            disabled={locked}
                            onclick={() => togglePermission(perm)}
                            class="w-full text-left flex items-start gap-2.5 rounded-md border px-3 py-2 transition-colors {locked
                                ? 'border-[#38BDF8]/25 bg-[#38BDF8]/[0.05] cursor-not-allowed opacity-85'
                                : checked
                                  ? 'border-[#38BDF8]/40 bg-[#38BDF8]/[0.08] cursor-pointer'
                                  : 'border-white/[0.06] bg-[#0E131F]/60 hover:border-white/15 cursor-pointer'}"
                        >
                            <input
                                type="checkbox"
                                checked={checked}
                                disabled={locked}
                                tabindex={-1}
                                readonly
                                class="pointer-events-none mt-0.5 size-4 rounded border-white/25 accent-[#38BDF8]"
                            />
                            <div class="min-w-0 flex-1 space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-medium text-[#F4F6FB]">{perm.name}</span>
                                    {#if locked}
                                        <span class="inline-flex items-center gap-1 text-[10px] font-mono uppercase text-[#7DD3FC]">
                                            <Lock class="size-3" /> Core
                                        </span>
                                    {/if}
                                </div>
                                {#if perm.description}
                                    <p class="text-[11px] text-[#98A2B3] leading-snug">{perm.description}</p>
                                {/if}
                            </div>
                        </button>
                    {/each}
                </div>
            </div>
        {/each}
    </div>
</div>
