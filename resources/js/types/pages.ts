/*
 * The exact data that the server sends to each page, and what each form sends back.
 *
 * Page data uses camelCase names and form fields use snake_case names, because the server
 * validates the fields with those names. Read GLOSSARY.md for the words.
 */

/** A moment with the offset of São Paulo, such as "2026-12-08T14:30:00-03:00". */
export type Moment = `${string}T${string}-03:00`;

/** A day without a time, such as "2026-12-08". */
export type Day = `${number}-${number}-${number}`;

/** A time of the day, such as "14:30". */
export type Time = `${number}:${number}`;

export type Role = 'student' | 'tutor' | 'admin';

export type EducationLevel = 'high_school' | 'undergraduate' | 'postgraduate' | '';

export type SchoolYear = '1º' | '2º' | '3º' | '4º' | '5º' | '';

export type Weekday = 'monday' | 'tuesday' | 'wednesday' | 'thursday' | 'friday' | 'saturday' | 'sunday';

export type LessonRequestStatus = 'pending' | 'accepted' | 'cancelled';

/* Every page */

export type SharedData = {
    auth: { user: { firstName: string; role: Role } | null };
};

export type FlashedData = {
    message?: { type: 'success' | 'error'; text: string };
};

/* Parts that several pages use */

export type Topic = { id: number; name: string };

export type SubjectName = { name: string; color: string };

export type Subject = SubjectName & { id: number; topics: Topic[] };

export type Education = {
    educationLevel: EducationLevel;
    schoolYear: SchoolYear;
    course: string | null;
};

export type Contact = { email: string; phone: string | null };

export type Numbers = { offeredNow: number; offeredEver: number; lessonsGiven: number };

export type SubjectNumbers = SubjectName & Numbers & { id: number; topics: (Topic & Numbers)[] };

export type TutorsOnDay = { day: Day; count: number };

/* Visitor and account pages */

export type HomeData = { studentCount: number };

export type ErrorData = { status: 403 | 404 | 419 | 429 | 500 | 503 };

export type LoginForm = { email: string; password: string };

export type AccountFields = {
    name: string;
    phone: string;
    state: string;
    city: string;
    education_level: EducationLevel;
    school_year: SchoolYear;
    course: string;
};

export type SignUpData = {
    /** The code of the referral link that the visitor opened. */
    referralCode: string | null;
    /** The address that received the confirmation email, after a sign-up. */
    sentTo: string | null;
};

export type SignUpForm = AccountFields & {
    email: string;
    password: string;
    referral_code: string;
    terms: boolean;
};

/** Whether the link that the person opened still works. It is empty without a link. */
export type LinkState = 'valid' | 'invalid' | null;

export type ConfirmEmailData = { link: LinkState };

export type ForgotPasswordForm = { email: string };

export type ResetPasswordData = { link: LinkState; email: string | null };

export type ResetPasswordForm = { password: string; password_confirmation: string };

export type MyDataData = {
    account: Education & { name: string; email: string; phone: string | null; state: string; city: string };
    /** Only a student has these numbers. */
    lessonNumbers: { lessons: number; subjects: number } | null;
};

export type MyDataForm = AccountFields;

export type PasswordForm = { current_password: string; password: string; password_confirmation: string };

/* Student */

export type StudentLesson = {
    id: number;
    tutorName: string;
    subject: SubjectName;
    topic: string | null;
    startsAt: Moment;
    endsAt: Moment;
    /** Only from 15 minutes before the start until the end. */
    meetLink: string | null;
    canCancel: boolean;
};

export type StudentLessonRequest = {
    id: number;
    subject: SubjectName;
    topic: string | null;
    weekday: Weekday | null;
    fromTime: Time | null;
    untilTime: Time | null;
    note: string | null;
    status: LessonRequestStatus;
    createdAt: Moment;
};

export type StudentData = {
    subjects: Subject[];
    chosenTopicId: number | null;
    /** The times with a free tutor for the chosen topic. It is empty before the student chooses one. */
    times: { startsAt: Moment; endsAt: Moment }[] | null;
    lessons: StudentLesson[];
    lessonRequests: StudentLessonRequest[];
    limits: { upcomingLessons: number; pendingRequests: number };
};

export type BookLessonForm = { topic_id: number | null; starts_at: Moment | ''; note: string };

export type LessonRequestForm = {
    subject_id: number | null;
    topic_id: number | null;
    weekday: Weekday | '';
    from_time: Time | '';
    until_time: Time | '';
    note: string;
};

/* Tutor */

export type TutorSlot = { id: number; startsAt: Moment; endsAt: Moment; booked: boolean };

export type TutorLesson = {
    id: number;
    student: Education & Contact & { name: string };
    subject: SubjectName;
    topic: string | null;
    note: string | null;
    startsAt: Moment;
    endsAt: Moment;
    canCancel: boolean;
};

export type TutorData = {
    /** The extension hours from the start of the project until the end of a day. */
    hours: { total: number; until: Day };
    subjects: Subject[];
    teaching: { topicIds: number[]; meetLink: string | null };
    /** The first and the last day on which a tutor can open availability slots. */
    slotWindow: { from: Day; until: Day };
    slotTimes: { startsAt: Time; endsAt: Time }[];
    slots: TutorSlot[];
    otherTutors: TutorsOnDay[];
    lessons: TutorLesson[];
    subjectNumbers: SubjectNumbers[];
};

export type TeachingForm = { topic_ids: number[]; meet_link: string };

export type OpenSlotsForm = { day: Day | ''; times: Time[] };

/** A pending request never has contact details. Only the tutor who accepts it receives them. */
export type PendingLessonRequest = {
    id: number;
    student: Education & { name: string };
    subject: SubjectName;
    topic: string | null;
    weekday: Weekday | null;
    fromTime: Time | null;
    untilTime: Time | null;
    note: string | null;
    createdAt: Moment;
    canAccept: boolean;
};

export type LessonRequestsData = {
    requests: PendingLessonRequest[];
    /** The slots with which the tutor can accept a request. An admin has none and can't accept. */
    freeSlots: { id: number; startsAt: Moment; endsAt: Moment }[] | null;
};

export type AcceptLessonRequestForm = { availability_slot_id: number | null };

/* Admin */

export type DashboardData = {
    numbers: { upcomingLessons: number; availableTutors: number; tutors: number; students: number };
    availableTutors: TutorsOnDay[];
    subjectNumbers: SubjectNumbers[];
};

export type AdminLesson = {
    id: number;
    startsAt: Moment;
    endsAt: Moment;
    subject: SubjectName;
    topic: string | null;
    cancelledAt: Moment | null;
    tutor: Contact & { name: string };
    /** Empty when the account of the student was removed. */
    student: (Education & Contact & { name: string }) | null;
};

export type LessonsData = { day: Day; lessons: AdminLesson[] };

export type Account = Education &
    Contact & {
        id: number;
        name: string;
        role: Role;
        state: string;
        city: string;
        confirmed: boolean;
        suspendedUntil: Moment | null;
        /** The account of the admin who sees the page. */
        isSelf: boolean;
    };

export type AccountsData = {
    search: string;
    /** Empty before a search. */
    accounts: Account[] | null;
    /** Whether more accounts match than the page shows. */
    more: boolean;
};

/** This name appears in the address of the page. */
export type AccountSearchForm = { busca: string };

export type NewPasswordForm = { password: string };

export type SuspendForm = { days: string };

/** The server can also refuse the account itself, such as a tutor with past slots. */
export type RemoveAccountForm = { email: string; account?: never };

export type NewTutorForm = AccountFields & { email: string };

export type TutorHours = { lessons: number; unusedSlots: number; hours: number };

/** These names appear in the address of the page. */
export type PeriodForm = { inicio: Day | ''; fim: Day | '' };

export type HoursReportData = {
    /** The period includes the first day and excludes the last one. */
    from: Day;
    until: Day;
    tutors: (TutorHours & { id: number; name: string; email: string })[];
};

export type Period = '7' | '30' | '365' | 'inicio';

/** Only a slot that the tutor cancelled, or that someone cancelled after it started, counts nothing. */
export type SlotState = 'given' | 'unused' | 'cancelled';

export type TutorDetailsData = {
    tutor: Education &
        Contact & {
            id: number;
            name: string;
            state: string;
            city: string;
            meetLink: string | null;
            teaching: (SubjectName & { topics: string[] })[];
        };
    period: Period;
    /** Empty for the period since the start of the project. */
    from: Day | null;
    until: Day;
    hours: TutorHours;
    slots: { id: number; startsAt: Moment; endsAt: Moment; state: SlotState; hours: number }[];
    lessons: {
        id: number;
        student: string | null;
        subject: SubjectName;
        topic: string | null;
        startsAt: Moment;
        endsAt: Moment;
        cancelledAt: Moment | null;
    }[];
};
