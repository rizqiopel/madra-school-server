import { Link, usePage } from '@inertiajs/react';
import {
    Award,
    BarChart3,
    BookMarked,
    BookOpen,
    BookOpenCheck,
    BookOpenText,
    Bot,
    Boxes,
    Building2,
    CalendarCheck2,
    CalendarClock,
    CalendarDays,
    CalendarRange,
    ClipboardCheck,
    ClipboardEdit,
    ClipboardList,
    DatabaseBackup,
    FileArchive,
    FileCheck2,
    FileText,
    GraduationCap,
    History,
    Laptop,
    LayoutGrid,
    Mail,
    QrCode,
    Receipt,
    School,
    Send,
    Server,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { SidebarAppMeta } from '@/components/sidebar-app-meta';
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
    const { auth, aiEnabled, enabledModules } = usePage<{
        auth: Auth;
        aiEnabled?: boolean;
        enabledModules?: Record<string, boolean>;
    }>().props;
    const isModuleEnabled = (key: string) => enabledModules?.[key] ?? true;
    const roles = auth?.roles ?? (auth?.user?.role ? [auth.user.role] : []);
    const isSuperAdmin = roles.includes('super_admin');
    const isSystemAdmin =
        roles.includes('super_admin') || roles.includes('operator');
    const canViewAudit = isSystemAdmin || roles.includes('headmaster');
    const canManageMaster =
        isSystemAdmin || roles.includes('head_of_administration');
    const canManageCorrespondence =
        canManageMaster ||
        roles.includes('headmaster') ||
        roles.includes('staff');
    const canManageFinance =
        canManageMaster ||
        roles.includes('headmaster') ||
        roles.includes('treasurer');
    const canManageInventory =
        isSystemAdmin ||
        roles.includes('head_of_administration') ||
        roles.includes('staff');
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

    const administrasiItems: NavItem[] = [
        ...(isModuleEnabled('administration')
            ? [
                  ...(canManageCorrespondence
                      ? [
                            {
                                title: 'Surat Masuk',
                                href: '/administration/incoming-letters',
                                icon: Mail,
                            },
                        ]
                      : []),
                  ...(isStaffMember
                      ? [
                            {
                                title: 'Disposisi',
                                href: '/administration/dispositions',
                                icon: ClipboardList,
                            },
                        ]
                      : []),
                  ...(canManageCorrespondence
                      ? [
                            {
                                title: 'Surat Keluar',
                                href: '/administration/outgoing-letters',
                                icon: Send,
                            },
                        ]
                      : []),
                  {
                      title: 'Layanan Surat',
                      href: '/administration/letter-requests',
                      icon: FileCheck2,
                  },
                  ...(canManageCorrespondence
                      ? [
                            {
                                title: 'Kop & Template Surat',
                                href: '/administration/templates',
                                icon: FileText,
                            },
                        ]
                      : []),
                  {
                      title: 'Agenda Kegiatan',
                      href: '/administration/agendas',
                      icon: CalendarDays,
                  },
              ]
            : []),
        ...(isModuleEnabled('hr') && isStaffMember
            ? [
                  {
                      title: 'Cuti & Izin GTK',
                      href: '/hr/leaves',
                      icon: CalendarCheck2,
                  },
              ]
            : []),
    ];

    const canManageAcademic =
        canManageMaster ||
        roles.includes('headmaster') ||
        roles.includes('teacher');
    const canScanAttendance = canManageAcademic || roles.includes('staff');

    const akademikItems: NavItem[] = [
        ...(isModuleEnabled('schedule')
            ? [
                  ...(canManageAcademic
                      ? [
                            {
                                title: 'Tugas Mengajar',
                                href: '/academic/teaching-assignments',
                                icon: BookOpenCheck,
                            },
                        ]
                      : []),
                  {
                      title: 'Jadwal Pelajaran',
                      href: '/academic/schedules',
                      icon: CalendarClock,
                  },
              ]
            : []),
        ...(isModuleEnabled('journals') && canManageAcademic
            ? [
                  {
                      title: 'Jurnal Harian Guru',
                      href: '/academic/teaching-journals',
                      icon: BookOpenText,
                  },
                  {
                      title: 'Administrasi Kelas',
                      href: '/academic/class-journals',
                      icon: ClipboardList,
                  },
              ]
            : []),
        ...(isModuleEnabled('attendance')
            ? [
                  ...(canScanAttendance
                      ? [
                            {
                                title: 'Scan Presensi QR',
                                href: '/attendance/scanner',
                                icon: QrCode,
                            },
                        ]
                      : []),
                  {
                      title: isStaffMember
                          ? 'Presensi Harian'
                          : 'Kehadiran Saya',
                      href: '/attendance/daily',
                      icon: ClipboardCheck,
                  },
                  ...(canScanAttendance
                      ? [
                            {
                                title: 'Rekap Kehadiran',
                                href: '/attendance/recap',
                                icon: BarChart3,
                            },
                        ]
                      : []),
                  {
                      title: isStaffMember
                          ? 'Kartu QR & Aturan'
                          : 'Kartu QR Saya',
                      href: '/attendance/settings',
                      icon: QrCode,
                  },
              ]
            : []),
        ...(isModuleEnabled('grading')
            ? [
                  ...(canManageAcademic
                      ? [
                            {
                                title: 'Penilaian',
                                href: '/academic/grades',
                                icon: Award,
                            },
                        ]
                      : []),
                  {
                      title: isStaffMember ? 'Rapor PDF' : 'Rapor Saya',
                      href: '/academic/report-cards',
                      icon: FileText,
                  },
                  ...(canManageMaster || roles.includes('headmaster')
                      ? [
                            {
                                title: 'Kenaikan Kelas',
                                href: '/academic/promotions',
                                icon: GraduationCap,
                            },
                        ]
                      : []),
              ]
            : []),
    ];

    const cbtLmsItems: NavItem[] = [
        ...(isModuleEnabled('cbt')
            ? [
                  ...(canManageAcademic
                      ? [
                            {
                                title: 'Bank Soal',
                                href: '/cbt/question-banks',
                                icon: BookMarked,
                            },
                        ]
                      : []),
                  {
                      title: 'Ujian CBT',
                      href: '/cbt/exams',
                      icon: Laptop,
                  },
              ]
            : []),
        ...(isModuleEnabled('lms')
            ? [
                  {
                      title: 'Materi Pembelajaran',
                      href: '/lms/materials',
                      icon: BookOpen,
                  },
                  {
                      title: 'Tugas Siswa',
                      href: '/lms/assignments',
                      icon: ClipboardEdit,
                  },
              ]
            : []),
    ];

    const keuanganItems: NavItem[] = isModuleEnabled('finance')
        ? [
              ...(canManageFinance
                  ? [
                        {
                            title: 'Kas & Anggaran',
                            href: '/finance/cashbook',
                            icon: Wallet,
                        },
                    ]
                  : []),
              {
                  title: isStaffMember ? 'Tagihan & SPP' : 'Tagihan & SPP Saya',
                  href: '/finance/bills',
                  icon: Receipt,
              },
          ]
        : [];

    const sarprasItems: NavItem[] =
        isModuleEnabled('inventory') && canManageInventory
            ? [
                  {
                      title: 'Inventaris Sarpras',
                      href: '/inventory/items',
                      icon: Boxes,
                  },
              ]
            : [];

    const arsipItems: NavItem[] =
        isModuleEnabled('archive') && isStaffMember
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
        ...(isSuperAdmin
            ? [
                  {
                      title: 'Kelola Modul',
                      href: '/system/modules',
                      icon: SlidersHorizontal,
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

    const aiItems: NavItem[] = isModuleEnabled('ai')
        ? [
              ...(isStaffMember && (aiEnabled || isSystemAdmin)
                  ? [
                        {
                            title: 'Asisten AI',
                            href: '/ai/assistant',
                            icon: Sparkles,
                        },
                    ]
                  : []),
              ...(isSystemAdmin
                  ? [
                        {
                            title: 'Pengaturan AI',
                            href: '/system/ai',
                            icon: Bot,
                        },
                    ]
                  : []),
          ]
        : [];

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
                <NavMain label="Utama" items={utamaItems} collapsible={false} />
                <NavMain
                    label="Data Master"
                    items={masterItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Akademik & Presensi"
                    items={akademikItems}
                    defaultOpen
                />
                <NavMain
                    label="CBT & LMS"
                    items={cbtLmsItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Administrasi TU"
                    items={administrasiItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Keuangan"
                    items={keuanganItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Sarpras"
                    items={sarprasItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Arsip & Dokumen"
                    items={arsipItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Sistem & Server"
                    items={systemItems}
                    defaultOpen={false}
                />
                <NavMain
                    label="Asisten AI"
                    items={aiItems}
                    defaultOpen={false}
                />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
                <SidebarAppMeta />
            </SidebarFooter>
        </Sidebar>
    );
}
