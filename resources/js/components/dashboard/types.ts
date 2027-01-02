import type {
    AttendanceTrendPoint,
    CashflowPoint,
} from '@/components/dashboard/charts';

export type DashboardSchool = {
    nama_sekolah: string;
    nsm?: string | null;
    npsn: string;
    jenjang: string;
    akreditasi: string | null;
    timezone: string;
    logo_url?: string | null;
};

export type DashboardPeriod = {
    tahun_ajaran: string;
    semester: string;
    tanggal_mulai: string;
    tanggal_selesai: string;
};

export type DashboardStats = {
    teachers: number;
    students: number;
    classes: number;
    subjects: number;
    documents?: number;
    active_users: number;
};

export type StudentDemographics = {
    total: number;
    male: number;
    female: number;
    average_age: number | null;
    unassigned_count: number;
    by_grade: {
        tingkat: string;
        male: number;
        female: number;
        total: number;
    }[];
    by_class: {
        class_id: number;
        class_name: string;
        tingkat: string;
        male: number;
        female: number;
        total: number;
    }[];
    by_age: {
        age: number | null;
        label: string;
        male: number;
        female: number;
        total: number;
    }[];
};

export type DashboardCapabilities = {
    global_stats: boolean;
    master_actions: boolean;
    server_panel: boolean;
    approvals: boolean;
    administration: boolean;
    attendance_summary: boolean;
    finance: boolean;
    teacher_workspace: boolean;
    student_workspace: boolean;
    audit_logs: boolean;
};

export type ApprovalsSummary = {
    pending_leaves: number;
    pending_dispositions: number;
    pending_letter_requests: number;
};

export type TeacherSummary = {
    classes_count: number;
    subjects_count: number;
    students_count: number;
    homeroom_class: string | null;
};

export type TeacherWorkspace = {
    today_schedules: {
        id: number;
        period_number: number;
        start_time: string;
        end_time: string;
        class_name: string;
        subject_name: string;
        room: string | null;
    }[];
    active_exams: {
        id: number;
        title: string;
        status: string;
        class_name: string;
        subject_name: string;
        token: string | null;
        start_display: string | null;
    }[];
    pending_dispositions: number;
    pending_leaves: number;
};

export type StudentSummary = {
    class_name: string | null;
    attendance: {
        hadir: number;
        terlambat: number;
        sakit: number;
        izin: number;
        alpa: number;
    };
    unpaid_bills_count: number;
    unpaid_bills_amount: number;
};

export type StudentWorkspace = {
    today_schedules: {
        id: number;
        period_number: number;
        start_time: string;
        end_time: string;
        subject_name: string;
        teacher_name: string;
        room: string | null;
    }[];
    active_exams: {
        id: number;
        title: string;
        status: string;
        subject_name: string;
        duration_minutes: number;
        start_display: string | null;
    }[];
    upcoming_assignments: {
        id: number;
        title: string;
        subject_name: string;
        due_display: string | null;
        submitted: boolean;
    }[];
};

export type LanInfo = {
    running: boolean;
    binary_available: boolean;
    url: string;
    port: number;
};

export type BackupArchiveInfo = {
    filename: string;
    size: number;
    size_human: string;
    modified_at: string;
    type: string;
};

export type FinanceSummary = {
    total_balance: number;
    funds_count: number;
    unpaid_bills_count: number;
    unpaid_bills_amount: number;
    funds?: {
        id: number;
        code: string;
        name: string;
        balance: number;
    }[];
};

export type RecentTransaction = {
    id: number;
    type: string;
    category: string;
    fund_name: string;
    amount: number;
    date: string;
    description: string | null;
};

export type AttendanceToday = {
    students_present: number;
    students_late: number;
    teachers_present: number;
    teachers_late: number;
};

export type AdministrationStats = {
    incoming_month: number;
    outgoing_month: number;
    pending_dispositions: number;
    pending_requests: number;
};

export type UpcomingAgenda = {
    id: number;
    title: string;
    category: string;
    start_display: string;
    location: string | null;
};

export type RecentActivity = {
    id: number;
    action: string;
    module: string;
    user_name: string;
    created_at: string;
};

export type DashboardProps = {
    greeting: string;
    todayLabel: string;
    primaryRole: string;
    roleLabels: string[];
    school: DashboardSchool | null;
    activePeriod: DashboardPeriod | null;
    stats: DashboardStats | null;
    studentDemographics?: StudentDemographics | null;
    capabilities: DashboardCapabilities;
    approvalsSummary?: ApprovalsSummary | null;
    teacherSummary?: TeacherSummary | null;
    teacherWorkspace?: TeacherWorkspace | null;
    studentSummary?: StudentSummary | null;
    studentWorkspace?: StudentWorkspace | null;
    lan: LanInfo | null;
    latestBackup?: BackupArchiveInfo | null;
    financeSummary?: FinanceSummary | null;
    financeCashflow?: CashflowPoint[];
    recentTransactions?: RecentTransaction[];
    attendanceToday?: AttendanceToday | null;
    attendanceTrend?: AttendanceTrendPoint[];
    administrationStats?: AdministrationStats | null;
    upcomingAgendas?: UpcomingAgenda[];
    recentActivities?: RecentActivity[];
    status?: string;
};

export const formatIdr = (amount: number): string =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
