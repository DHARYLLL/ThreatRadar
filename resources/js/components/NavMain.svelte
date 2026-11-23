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
                            class="group text-[#6B7280] hover:text-[#CBD5E1] hover:bg-white/[0.04] cursor-pointer transition-colors rounded-lg px-2.5 py-1.5"
                            onclick={(e: MouseEvent) => handlePlannedClick(e, item)}
                        >
                            {#if item.icon}
                                <item.icon class="size-4 shrink-0 text-[#6B7280] group-hover:text-[#98A2B3] transition-colors" />
                            {/if}
                            <span class="truncate text-[13px] font-medium">{item.title}</span>
                            <span
                                class="ml-auto text-[10px] font-mono uppercase px-1.5 py-0.5 rounded-md border border-white/[0.08] bg-white/[0.03] text-[#6B7280] shrink-0"
                            >
                                {item.phase ? item.phase.replace('Phase ', 'P') : (item.badge ?? 'PLANNED')}
                            </span>
                        </SidebarMenuButton>
                    {:else}
                        <SidebarMenuButton
                            asChild
                            isActive={url.isCurrentUrl(item.href, url.currentUrl)}
                            tooltip={item.title}
                            class="group relative text-[#98A2B3] hover:text-[#F4F6FB] hover:bg-white/[0.05] data-[active=true]:bg-[#38BDF8]/12 data-[active=true]:text-[#F4F6FB] data-[active=true]:font-semibold transition-colors rounded-lg px-2.5 py-1.5 border border-transparent data-[active=true]:border-[#38BDF8]/25"
                        >
                            {#snippet children(props)}
                                <Link
                                    {...props}
                                    href={toUrl(item.href)}
                                    aria-current={url.isCurrentUrl(item.href, url.currentUrl) ? 'page' : undefined}
                                    class={props.class}
                                >
                                    {#if url.isCurrentUrl(item.href, url.currentUrl)}
                                        <span
                                            aria-hidden="true"
                                            class="absolute left-0.5 top-1.5 bottom-1.5 w-0.5 rounded-full bg-[#38BDF8]"
                                        ></span>
                                    {/if}
                                    {#if item.icon}
                                        <item.icon class="size-4 shrink-0 text-[#6B7280] group-hover:text-[#CBD5E1] group-data-[active=true]:text-[#38BDF8] transition-colors" />
                                    {/if}
                                    <span class="truncate text-[13px]">{item.title}</span>
                                    {#if item.badge}
                                        <span class="ml-auto text-[10px] font-mono px-1.5 py-0.5 rounded-md bg-[#38BDF8]/12 text-[#38BDF8] border border-[#38BDF8]/25">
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
