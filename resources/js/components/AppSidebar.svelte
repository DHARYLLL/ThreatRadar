<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ChartBar from '@lucide/svelte/icons/chart-bar';
    import Flame from '@lucide/svelte/icons/flame';
    import Globe from '@lucide/svelte/icons/globe';
    import KeyRound from '@lucide/svelte/icons/key-round';
    import LayoutDashboard from '@lucide/svelte/icons/layout-dashboard';
    import ScrollText from '@lucide/svelte/icons/scroll-text';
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
                    permission: 'workspace.view',
                },
                {
                    title: 'Link Scanner',
                    href: '/scans',
                    icon: Globe,
                    permission: 'workspace.view',
                },
            ],
        },
        {
            title: 'Threat Operations',
            items: [
                {
                    title: 'Threat Findings',
                    href: '/threats/findings',
                    icon: Shield,
                    permission: 'workspace.view',
                },
                {
                    title: 'Incidents',
                    href: '/operations/incidents',
                    icon: Flame,
                    permission: 'workspace.view',
                },
                {
                    title: 'Monitored Websites',
                    href: '/operations/assets',
                    icon: Globe,
                    permission: 'workspace.view',
                },
            ],
        },
        {
            title: 'Reporting',
            items: [
                {
                    title: 'Reports',
                    href: '/reports',
                    icon: ChartBar,
                    permission: 'reports.view',
                },
            ],
        },
        {
            title: 'Administration',
            items: [
                {
                    title: 'Audit Logs',
                    href: '/admin/audit-logs',
                    icon: ScrollText,
                    permission: 'audit.view',
                },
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
