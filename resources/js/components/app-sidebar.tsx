import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Building2,
    CalendarRange,
    DatabaseBackup,
    FileArchive,
    GraduationCap,
    History,
    LayoutGrid,
    School,
    Server,
    ShieldCheck,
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
import { index as documentsIndex } from '@/routes/archive/documents';
import { index as periodsIndex } from '@/routes/master/academic-periods';
import { index as classesIndex } from '@/routes/master/classes';
import { edit as institutionEdit } from '@/routes/master/institution';
import { index as studentsIndex } from '@/routes/master/students';
import { index as subjectsIndex } from '@/routes/master/subjects';
import { index as teachersIndex } from '@/routes/master/teachers';
import { index as auditLogsIndex } from '@/routes/system/audit-logs';
import { index as backupsIndex } from '@/routes/system/backups';
import { index as serverIndex } from '@/routes/system/server';
import { index as usersIndex } from '@/routes/system/users';
import type { Auth, NavItem } from '@/types';

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const roles = auth?.roles ?? (auth?.user?.role ? [auth.user.role] : []);
    const isSystemAdmin =
        roles.includes('super_admin') || roles.includes('operator');
    const canViewAudit = isSystemAdmin || roles.includes('headmaster');
    const canManageMaster =
        isSystemAdmin || roles.includes('head_of_administration');
    const isStaffMember = !roles.every((r) => r === 'siswa');

    const utamaItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    const masterItems: NavItem[] = canManageMaster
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
                  title: 'Data Guru & Tendik',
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
              {
                  title: 'Mata Pelajaran',
                  href: subjectsIndex(),
                  icon: BookOpen,
              },
          ]
        : [];

    const arsipItems: NavItem[] = isStaffMember
        ? [
              {
                  title: 'Arsip Digital',
                  href: documentsIndex(),
                  icon: FileArchive,
              },
          ]
        : [];

    const systemItems: NavItem[] = [
        ...(isSystemAdmin
            ? [
                  {
                      title: 'Pengguna & Peran',
                      href: usersIndex(),
                      icon: ShieldCheck,
                  },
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
        ...(canViewAudit
            ? [
                  {
                      title: 'Audit Log',
                      href: auditLogsIndex(),
                      icon: History,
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
                <NavMain label="Utama" items={utamaItems} />
                <NavMain label="Data Master" items={masterItems} />
                <NavMain label="Arsip & Dokumen" items={arsipItems} />
                <NavMain label="Sistem & Server" items={systemItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
