import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import {
    AdministrationSection,
    AgendaCard,
    AttendanceSection,
    DashboardHeader,
    FinanceSection,
    LeaderApprovalsCard,
    MasterStatsSection,
    RecentActivitiesCard,
    ServerAndMasterRow,
} from '@/components/dashboard/operations-sections';
import {
    StudentQuickEmptyNotice,
    StudentWorkspaceSection,
    TeacherWorkspaceSection,
} from '@/components/dashboard/role-workspaces';
import { StudentDemographicsCard } from '@/components/dashboard/student-demographics-card';
import type { DashboardProps } from '@/components/dashboard/types';
import { dashboard } from '@/routes';
import type { Auth, BreadcrumbItem } from '@/types';

type SectionKey =
    | 'approvals'
    | 'stats'
    | 'server_master'
    | 'student'
    | 'teacher'
    | 'finance'
    | 'administration'
    | 'attendance';

function orderedSections(primaryRole: string): SectionKey[] {
    switch (primaryRole) {
        case 'siswa':
            return [
                'student',
                'teacher',
                'finance',
                'administration',
                'attendance',
                'stats',
                'server_master',
                'approvals',
            ];
        case 'teacher':
            return [
                'teacher',
                'student',
                'finance',
                'administration',
                'attendance',
                'approvals',
                'stats',
                'server_master',
            ];
        case 'treasurer':
            return [
                'finance',
                'teacher',
                'administration',
                'approvals',
                'stats',
                'server_master',
                'attendance',
                'student',
            ];
        case 'headmaster':
            return [
                'approvals',
                'stats',
                'attendance',
                'finance',
                'administration',
                'teacher',
                'server_master',
                'student',
            ];
        case 'head_of_administration':
        case 'staff':
            return [
                'administration',
                'approvals',
                'stats',
                'server_master',
                'attendance',
                'finance',
                'teacher',
                'student',
            ];
        default:
            // super_admin & operator
            return [
                'stats',
                'server_master',
                'approvals',
                'finance',
                'attendance',
                'administration',
                'teacher',
                'student',
            ];
    }
}

export default function Dashboard({
    greeting,
    todayLabel,
    primaryRole,
    roleLabels,
    school,
    activePeriod,
    stats,
    studentDemographics,
    capabilities,
    approvalsSummary,
    teacherSummary,
    teacherWorkspace,
    studentSummary,
    studentWorkspace,
    lan,
    latestBackup,
    financeSummary,
    financeCashflow = [],
    recentTransactions = [],
    attendanceToday,
    attendanceTrend = [],
    administrationStats,
    upcomingAgendas = [],
    recentActivities = [],
    status,
}: DashboardProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const isDetailedFinance =
        primaryRole === 'treasurer' ||
        (auth?.roles ?? []).includes('treasurer') ||
        primaryRole === 'headmaster';

    const sectionRenderers: Record<SectionKey, () => ReactNode> = {
        approvals: () =>
            approvalsSummary ? (
                <LeaderApprovalsCard approvals={approvalsSummary} />
            ) : null,
        stats: () =>
            stats ? (
                <div className="space-y-6">
                    <MasterStatsSection
                        stats={stats}
                        activePeriod={activePeriod}
                    />
                    {studentDemographics && (
                        <StudentDemographicsCard
                            demographics={studentDemographics}
                        />
                    )}
                </div>
            ) : null,
        server_master: () => (
            <ServerAndMasterRow
                canManageMaster={capabilities.master_actions}
                lan={lan}
                latestBackup={latestBackup}
            />
        ),
        student: () =>
            capabilities.student_workspace ? (
                studentSummary ? (
                    <StudentWorkspaceSection
                        summary={studentSummary}
                        workspace={studentWorkspace}
                    />
                ) : (
                    <StudentQuickEmptyNotice />
                )
            ) : null,
        teacher: () =>
            teacherSummary ? (
                <TeacherWorkspaceSection
                    summary={teacherSummary}
                    workspace={teacherWorkspace}
                />
            ) : null,
        finance: () =>
            financeSummary ? (
                <FinanceSection
                    summary={financeSummary}
                    cashflow={financeCashflow}
                    recentTransactions={recentTransactions}
                    detailed={isDetailedFinance}
                />
            ) : null,
        administration: () =>
            administrationStats ? (
                <AdministrationSection stats={administrationStats} />
            ) : null,
        attendance: () =>
            attendanceToday ? (
                <AttendanceSection
                    today={attendanceToday}
                    trend={attendanceTrend}
                />
            ) : null,
    };

    const ordered = orderedSections(primaryRole);

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Dashboard" />

            <DashboardHeader
                greeting={greeting}
                todayLabel={todayLabel}
                userName={auth?.user?.name}
                roleLabels={roleLabels}
                school={school}
                activePeriod={activePeriod}
            />

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            {ordered.map((key) => {
                const node = sectionRenderers[key]();
                if (!node) {
                    return null;
                }
                return <div key={key}>{node}</div>;
            })}

            <div
                className={
                    recentActivities.length > 0
                        ? 'grid gap-6 lg:grid-cols-2'
                        : undefined
                }
            >
                <AgendaCard agendas={upcomingAgendas} />
                <RecentActivitiesCard activities={recentActivities} />
            </div>
        </div>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ] satisfies BreadcrumbItem[],
};
