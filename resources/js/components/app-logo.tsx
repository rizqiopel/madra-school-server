import { usePage } from '@inertiajs/react';

import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name, school } = usePage().props;

    return (
        <>
            {school?.logo_url ? (
                <div className="flex aspect-square size-8 items-center justify-center overflow-hidden rounded-md border bg-background">
                    <img
                        src={school.logo_url}
                        alt={name}
                        className="size-8 object-contain"
                    />
                </div>
            ) : (
                <div className="flex aspect-square size-8 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                    <AppLogoIcon className="size-5 fill-current text-white dark:text-black" />
                </div>
            )}
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {name}
                </span>
                {school?.jenjang && (
                    <span className="truncate text-[11px] text-muted-foreground">
                        {school.jenjang}
                        {school.status_madrasah
                            ? ` • ${school.status_madrasah}`
                            : ''}
                    </span>
                )}
            </div>
        </>
    );
}
