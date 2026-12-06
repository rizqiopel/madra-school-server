import { Link, usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, school } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
            <div className="w-full max-w-sm">
                <div className="flex flex-col gap-8">
                    <div className="flex flex-col items-center gap-4">
                        <Link
                            href={home()}
                            className="flex flex-col items-center gap-2 font-medium"
                        >
                            {school?.logo_url ? (
                                <div className="mb-1 flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl border bg-background p-1.5 shadow-xs">
                                    <img
                                        src={school.logo_url}
                                        alt={name}
                                        className="h-full w-full object-contain"
                                    />
                                </div>
                            ) : (
                                <div className="mb-1 flex h-11 w-11 items-center justify-center rounded-md">
                                    <AppLogoIcon className="size-10 fill-current text-[var(--foreground)] dark:text-white" />
                                </div>
                            )}
                            <span className="text-center text-sm font-semibold text-foreground">
                                {school?.nama_sekolah ?? name}
                            </span>
                        </Link>

                        <div className="space-y-1.5 text-center">
                            <h1 className="text-xl font-medium">{title}</h1>
                            <p className="text-center text-sm text-muted-foreground">
                                {description}
                            </p>
                        </div>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
