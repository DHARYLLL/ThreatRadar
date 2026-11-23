import type { LinkComponentBaseProps } from '@inertiajs/core';
import type { Component, SvelteComponent } from 'svelte';

type NavIcon =
    | Component<{ class?: string }>
    | (new (...args: any[]) => SvelteComponent<{ class?: string }>);

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<LinkComponentBaseProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<LinkComponentBaseProps['href']>;
    icon?: NavIcon;
    isActive?: boolean;
    badge?: string;
    badgeVariant?:
        | 'default'
        | 'critical'
        | 'high'
        | 'medium'
        | 'low'
        | 'planned';
    isPlanned?: boolean;
    phase?: string;
    permission?: string;
};

export type NavGroup = {
    title: string;
    items: NavItem[];
};
