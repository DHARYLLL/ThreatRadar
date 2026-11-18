<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Activity from '@lucide/svelte/icons/activity';
    import ChartBar from '@lucide/svelte/icons/chart-bar';
    import Cpu from '@lucide/svelte/icons/cpu';
    import Flame from '@lucide/svelte/icons/flame';
    import Gauge from '@lucide/svelte/icons/gauge';
    import GitMerge from '@lucide/svelte/icons/git-merge';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import Layers from '@lucide/svelte/icons/layers';
    import LayoutDashboard from '@lucide/svelte/icons/layout-dashboard';
    import Radio from '@lucide/svelte/icons/radio';
    import ScrollText from '@lucide/svelte/icons/scroll-text';
    import Server from '@lucide/svelte/icons/server';
    import Shield from '@lucide/svelte/icons/shield';
    import Users from '@lucide/svelte/icons/users';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { dashboard } from '@/routes';
    import type { NavGroup } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const navigationGroups: NavGroup[] = [
        {
            title: 'Platform',
            items: [
                {
                    title: 'Dashboard',
                    href: dashboard(),
                    icon: LayoutDashboard,
                },
            ],
        },
        {
            title: 'Threat Management',
            items: [
                {
                    title: 'Threat Findings',
                    href: '/threats/findings',
                    icon: Shield,
                },
                {
                    title: 'Security Events',
                    href: '/threats/events',
                    icon: Activity,
                },
                {
                    title: 'Event Correlation',
                    href: '/threats/correlation',
                    icon: GitMerge,
                },
                {
                    title: 'Risk Assessments',
                    href: '/threats/risk',
                    icon: Gauge,
                },
            ],
        },
        {
            title: 'Operations',
            items: [
                {
                    title: 'Incidents',
                    href: '/operations/incidents',
                    icon: Flame,
                },
                {
                    title: 'Assets',
                    href: '/operations/assets',
                    icon: Server,
                },
            ],
        },
        {
            title: 'Integrations',
            items: [
                {
                    title: 'Integrations',
                    href: '/integrations',
                    icon: Cpu,
                },
                {
                    title: 'Event Sources',
                    href: '/integrations/sources',
                    icon: Radio,
                },
                {
                    title: 'Wazuh Agents',
                    href: '/integrations/wazuh',
                    icon: Layers,
                },
            ],
        },
        {
            title: 'Analytics & Audit',
            items: [
                {
                    title: 'Reports',
                    href: '/reports',
                    icon: ChartBar,
                    isPlanned: true,
                    phase: 'Phase 9',
                },
                {
                    title: 'Audit Logs',
                    href: '/admin/audit-logs',
                    icon: ScrollText,
                    isPlanned: true,
                    phase: 'Phase 9',
                },
            ],
        },
        {
            title: 'Administration',
            items: [
                {
                    title: 'Users',
                    href: '/admin/users',
                    icon: Users,
                    isPlanned: true,
                    phase: 'Phase 2',
                },
                {
                    title: 'Roles & Permissions',
                    href: '/admin/roles',
                    icon: KeyRound,
                    isPlanned: true,
                    phase: 'Phase 2',
                },
            ],
        },
    ];
</script>

<Sidebar collapsible="icon" variant="inset" class="border-r border-[rgba(150,175,230,0.1)] bg-[#04060F]">
    <SidebarHeader class="border-b border-[rgba(150,175,230,0.1)] p-3">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild class="hover:bg-[rgba(16,24,48,0.5)] transition-colors">
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent class="scrollbar-thin scrollbar-thumb-[rgba(150,175,230,0.15)] scrollbar-track-transparent">
        <NavMain groups={navigationGroups} />
    </SidebarContent>

    <SidebarFooter class="border-t border-[rgba(150,175,230,0.1)] p-2 space-y-2">
        <div class="px-2.5 py-1.5 rounded-lg bg-[rgba(12,18,38,0.6)] border border-[rgba(150,175,230,0.12)] text-[10.5px] font-mono text-[#9AA6C4] flex items-center justify-between">
            <span class="flex items-center gap-1.5">
                <span class="size-1.5 rounded-full bg-[#5DF0A8] animate-pulse"></span>
                ThreatRadar SOC
            </span>
            <span class="text-[9px] uppercase px-1.5 py-0.5 rounded bg-[#5DF0A8]/10 text-[#5DF0A8] border border-[#5DF0A8]/25 font-mono font-medium">
                v1.0-dev
            </span>
        </div>
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
