import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import type { NavItem } from '@/types';

export function NavMain({
    items,
    label = 'Platform',
    collapsible = true,
    defaultOpen = true,
}: {
    items: NavItem[];
    label?: string;
    collapsible?: boolean;
    defaultOpen?: boolean;
}) {
    const { isCurrentUrl } = useCurrentUrl();
    const hasActiveItem = items.some((item) => isCurrentUrl(item.href));
    const storageKey = `madra_sidebar_group_${label.toLowerCase().replace(/\s+/g, '_')}`;

    const [open, setOpen] = useState<boolean>(() => {
        if (!collapsible) return true;
        if (hasActiveItem) return true;
        if (typeof window !== 'undefined') {
            const saved = window.localStorage.getItem(storageKey);
            if (saved === 'true') return true;
            if (saved === 'false') return false;
        }
        return defaultOpen;
    });

    useEffect(() => {
        if (hasActiveItem && !open) {
            setOpen(true);
        }
    }, [hasActiveItem, open]);

    const handleOpenChange = (nextOpen: boolean) => {
        setOpen(nextOpen);
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(storageKey, String(nextOpen));
        }
    };

    if (items.length === 0) {
        return null;
    }

    const menuList = (
        <SidebarMenu>
            {items.map((item) => (
                <SidebarMenuItem key={item.title}>
                    <SidebarMenuButton
                        asChild
                        isActive={isCurrentUrl(item.href)}
                        tooltip={{ children: item.title }}
                    >
                        <Link href={item.href} prefetch>
                            {item.icon && <item.icon />}
                            <span>{item.title}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            ))}
        </SidebarMenu>
    );

    if (!collapsible) {
        return (
            <SidebarGroup className="px-2 py-1">
                <SidebarGroupLabel>{label}</SidebarGroupLabel>
                {menuList}
            </SidebarGroup>
        );
    }

    return (
        <Collapsible
            open={open}
            onOpenChange={handleOpenChange}
            className="group/collapsible"
        >
            <SidebarGroup className="px-2 py-1">
                <SidebarGroupLabel asChild>
                    <CollapsibleTrigger className="flex w-full cursor-pointer items-center justify-between rounded-md transition-colors hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                        <span>{label}</span>
                        <ChevronRight className="h-3.5 w-3.5 shrink-0 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                    </CollapsibleTrigger>
                </SidebarGroupLabel>
                <CollapsibleContent className="pt-0.5">
                    {menuList}
                </CollapsibleContent>
            </SidebarGroup>
        </Collapsible>
    );
}
