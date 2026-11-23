<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Activity from '@lucide/svelte/icons/activity';
    import ChartBar from '@lucide/svelte/icons/chart-bar';
    import Cpu from '@lucide/svelte/icons/cpu';
    import Flame from '@lucide/svelte/icons/flame';
    import Gauge from '@lucide/svelte/icons/gauge';
    import GitMerge from '@lucide/svelte/icons/git-merge';
    import Globe from '@lucide/svelte/icons/globe';
    import KeyRound from '@lucide/svelte/icons/key-round';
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
                {
                    title: 'Link Scanner',
                    href: '/scans',
                    icon: Globe,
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

<Sidebar collapsible="icon" variant="inset" class="border-r border-white/[0.08] bg-[#0A0D16]">
    <SidebarHeader class="border-b border-white/[0.08] px-3 py-3">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild class="hover:bg-white/[0.05] rounded-lg transition-colors">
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

    <SidebarContent class="px-1.5 py-2">
        <NavMain groups={navigationGroups} />
    </SidebarContent>

    <SidebarFooter class="border-t border-white/[0.08] p-2.5">
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
