import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    CalendarRange,
    DatabaseBackup,
    GraduationCap,
    LayoutGrid,
    School,
    Server,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as periodsIndex } from '@/routes/master/academic-periods';
import { index as classesIndex } from '@/routes/master/classes';
import { edit as institutionEdit } from '@/routes/master/institution';
import { index as studentsIndex } from '@/routes/master/students';
import { index as subjectsIndex } from '@/routes/master/subjects';
import { index as teachersIndex } from '@/routes/master/teachers';
import { index as backupsIndex } from '@/routes/system/backups';
import { index as serverIndex } from '@/routes/system/server';
import type { Auth, NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const role = auth?.user?.role;
    const isAdmin = role === 'admin';
    const canManageMaster = role === 'admin' || role === 'staf_tu';

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(canManageMaster
            ? [
                  {
                      title: 'Identitas Madrasah',
                      href: institutionEdit(),
                      icon: Building2,
                  },
                  {
                      title: 'Periode Akademik',
                      href: periodsIndex(),
                      icon: CalendarRange,
                  },
                  {
                      title: 'Mata Pelajaran',
                      href: subjectsIndex(),
                      icon: BookOpen,
                  },
                  {
                      title: 'Data Guru',
                      href: teachersIndex(),
                      icon: Users,
                  },
                  {
                      title: 'Data Siswa',
                      href: studentsIndex(),
                      icon: GraduationCap,
                  },
                  {
                      title: 'Kelas & Rombel',
                      href: classesIndex(),
                      icon: School,
                  },
              ]
            : []),
        ...(isAdmin
            ? [
                  {
                      title: 'Panel Server LAN',
                      href: serverIndex(),
                      icon: Server,
                  },
                  {
                      title: 'Backup & Restore',
                      href: backupsIndex(),
                      icon: DatabaseBackup,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
