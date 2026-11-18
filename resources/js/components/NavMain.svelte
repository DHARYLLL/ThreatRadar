<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { toast } from 'svelte-sonner';
    import {
        SidebarGroup,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import type { NavGroup, NavItem } from '@/types';

    let {
        groups = [],
        items = [],
    }: {
        groups?: NavGroup[];
        items?: NavItem[];
    } = $props();

    const url = currentUrlState();

    const effectiveGroups = $derived(
        groups.length > 0
            ? groups
            : items.length > 0
              ? [{ title: 'Platform', items }]
              : []
    );

    function handlePlannedClick(e: MouseEvent, item: NavItem) {
        if (item.isPlanned) {
            e.preventDefault();
            toast.info(item.title, {
                description: `${item.phase ?? 'Module'} is staged in the roadmap and will be active in its designated phase.`,
            });
        }
    }
</script>

{#each effectiveGroups as group (group.title)}
    <SidebarGroup class="px-2 py-1">
        <SidebarGroupLabel class="text-[9.5px] font-mono tracking-widest uppercase text-[#6B7796] px-2.5">
            {group.title}
        </SidebarGroupLabel>
        <SidebarMenu class="space-y-0.5">
            {#each group.items as item (item.title)}
                <SidebarMenuItem>
                    {#if item.isPlanned}
                        <SidebarMenuButton
                            tooltip={`${item.title} (${item.phase ?? item.badge ?? 'Planned'})`}
                            class="group text-[#9AA6C4] hover:text-[#F3F6FF] hover:bg-[rgba(16,24,48,0.45)] cursor-pointer transition-all rounded-md px-2.5 py-1.5"
                            onclick={(e: MouseEvent) => handlePlannedClick(e, item)}
                        >
                            {#if item.icon}
                                <item.icon class="size-4 shrink-0 text-[#6B7796] group-hover:text-[#9AA6C4] transition-colors" />
                            {/if}
                            <span class="truncate text-xs font-medium">{item.title}</span>
                            <span
                                class="ml-auto text-[9px] font-mono tracking-wider uppercase px-1.5 py-0.5 rounded border border-[rgba(150,175,230,0.12)] bg-[rgba(12,18,38,0.6)] text-[#6B7796] font-medium shrink-0 group-hover:text-[#9AA6C4]"
                            >
                                {item.phase ? item.phase.replace('Phase ', 'P') : (item.badge ?? 'PLANNED')}
                            </span>
                        </SidebarMenuButton>
                    {:else}
                        <SidebarMenuButton
                            asChild
                            isActive={url.isCurrentUrl(item.href, url.currentUrl)}
                            tooltip={item.title}
                            class="group text-[#9AA6C4] hover:text-[#F3F6FF] hover:bg-[rgba(16,24,48,0.5)] data-[active=true]:bg-[rgba(93,240,168,0.08)] data-[active=true]:text-[#5DF0A8] data-[active=true]:font-medium transition-all rounded-md px-2.5 py-1.5 border border-transparent data-[active=true]:border-[rgba(93,240,168,0.2)]"
                        >
                            {#snippet children(props)}
                                <Link
                                    {...props}
                                    href={toUrl(item.href)}
                                    class={props.class}
                                >
                                    {#if item.icon}
                                        <item.icon class="size-4 shrink-0 text-[#6B7796] group-hover:text-[#9AA6C4] group-data-[active=true]:text-[#5DF0A8] transition-colors" />
                                    {/if}
                                    <span class="truncate text-xs">{item.title}</span>
                                    {#if item.badge}
                                        <span class="ml-auto text-[9px] font-mono px-1.5 py-0.5 rounded bg-[#5DF0A8]/10 text-[#5DF0A8] border border-[#5DF0A8]/20">
                                            {item.badge}
                                        </span>
                                    {/if}
                                </Link>
                            {/snippet}
                        </SidebarMenuButton>
                    {/if}
                </SidebarMenuItem>
            {/each}
        </SidebarMenu>
    </SidebarGroup>
{/each}
