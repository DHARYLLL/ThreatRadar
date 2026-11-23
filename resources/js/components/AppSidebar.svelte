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
                    permission: 'dashboard.view',
                },
                {
                    title: 'Link Scanner',
                    href: '/scans',
                    icon: Globe,
                    permission: 'threats.view',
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
                    permission: 'threats.view',
                },
                {
                    title: 'Security Events',
                    href: '/threats/events',
                    icon: Activity,
                    permission: 'threats.view',
                },
                {
                    title: 'Event Correlation',
                    href: '/threats/correlation',
                    icon: GitMerge,
                    permission: 'correlation.view',
                },
                {
                    title: 'Risk Assessments',
                    href: '/threats/risk',
                    icon: Gauge,
                    permission: 'risk.view',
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
                    permission: 'incidents.view',
                },
                {
                    title: 'Assets',
                    href: '/operations/assets',
                    icon: Server,
                    permission: 'assets.view',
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
                    permission: 'integrations.view',
                },
                {
                    title: 'Event Sources',
                    href: '/integrations/sources',
                    icon: Radio,
                    permission: 'integrations.view',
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
                    permission: 'reports.view',
                },
                {
                    title: 'Audit Logs',
                    href: '/admin/audit-logs',
                    icon: ScrollText,
                    isPlanned: true,
                    phase: 'Phase 9',
                    permission: 'audit.view',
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
                    permission: 'users.manage',
                },
                {
                    title: 'Roles & Permissions',
                    href: '/admin/roles',
                    icon: KeyRound,
                    permission: 'roles.manage',
                },
            ],
        },
    ];
</script>

<Sidebar collapsible="icon" variant="inset" class="border-r border-sidebar-border bg-sidebar">
    <SidebarHeader class="border-b border-sidebar-border px-3 py-3">
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild class="hover:bg-accent rounded-lg transition-colors">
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

    <SidebarFooter class="border-t border-sidebar-border p-2.5">
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
