<?php
/**
 * Educational Center Management System
 * Centralized Multilingual Language File (English & Pashto)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Language Selection (Default to English)
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ps'])) {
    $_SESSION['language'] = $_GET['lang'];
    // Redirect to remove get query parameter if desired
    $url = strtok($_SERVER['REQUEST_URI'], '?');
    if (!empty($_SERVER['QUERY_STRING'])) {
        $queries = [];
        parse_str($_SERVER['QUERY_STRING'], $queries);
        unset($queries['lang']);
        if (!empty($queries)) {
            $url .= '?' . http_build_query($queries);
        }
    }
    header("Location: " . $url);
    exit;
}

if (!isset($_SESSION['language'])) {
    $_SESSION['language'] = 'en';
}

$current_lang = $_SESSION['language'];
$is_rtl = ($current_lang === 'ps');

// 2. Translation Dictionary
$TRANSLATIONS = [
    // Common / Global
    'app_name' => [
        'en' => 'Bright Future Educational Center',
        'ps' => 'د روښانه راتلونکي ښوونیز مرکز'
    ],
    'dashboard' => [
        'en' => 'Dashboard',
        'ps' => 'ډشبورډ'
    ],
    'academic' => [
        'en' => 'Academic',
        'ps' => 'اکاډمیک'
    ],
    'departments' => [
        'en' => 'Departments',
        'ps' => 'څانګې'
    ],
    'courses' => [
        'en' => 'Courses',
        'ps' => 'کورسونه'
    ],
    'classes' => [
        'en' => 'Classes',
        'ps' => 'ټولګي'
    ],
    'students' => [
        'en' => 'Students',
        'ps' => 'زده کوونکي'
    ],
    'teachers' => [
        'en' => 'Teachers',
        'ps' => 'ښوونکي'
    ],
    'employees' => [
        'en' => 'Employees',
        'ps' => 'کارکوونکي'
    ],
    'enrollments' => [
        'en' => 'Enrollments',
        'ps' => 'نوم لیکنې'
    ],
    'attendance' => [
        'en' => 'Attendance',
        'ps' => 'حاضري'
    ],
    'assessments' => [
        'en' => 'Assessments',
        'ps' => 'ارزونې'
    ],
    'exams_quizzes' => [
        'en' => 'Exams & Quizzes',
        'ps' => 'امتحانونه او کویزونه'
    ],
    'results' => [
        'en' => 'Results',
        'ps' => 'پایلې'
    ],
    'finance' => [
        'en' => 'Finance',
        'ps' => 'مالي چارې'
    ],
    'student_fees' => [
        'en' => 'Student Fees',
        'ps' => 'د زده کوونکو فیسونه'
    ],
    'teacher_salary' => [
        'en' => 'Teacher Salary',
        'ps' => 'د ښوونکو معاشونه'
    ],
    'employee_salary' => [
        'en' => 'Employee Salary',
        'ps' => 'د کارکوونکو معاشونه'
    ],
    'income' => [
        'en' => 'Income',
        'ps' => 'عواید'
    ],
    'expenses' => [
        'en' => 'Expenses',
        'ps' => 'لګښتونه'
    ],
    'cashbook' => [
        'en' => 'Cash Book',
        'ps' => 'کتابچه د نغدو پیسو'
    ],
    'profit_loss' => [
        'en' => 'Profit / Loss',
        'ps' => 'ګټه او تاوان'
    ],
    'reports' => [
        'en' => 'Reports',
        'ps' => 'راپورونه'
    ],
    'users' => [
        'en' => 'Users',
        'ps' => 'کاروونکي'
    ],
    'settings' => [
        'en' => 'Settings',
        'ps' => 'ترتیبات'
    ],
    'backup' => [
        'en' => 'Backup & Restore',
        'ps' => 'بک اپ او بیرته راګرځول'
    ],
    'logout' => [
        'en' => 'Logout',
        'ps' => 'وتل'
    ],
    'login' => [
        'en' => 'Login',
        'ps' => 'ننوتل'
    ],
    'profile' => [
        'en' => 'My Profile',
        'ps' => 'زما پروفایل'
    ],
    'change_password' => [
        'en' => 'Change Password',
        'ps' => 'پټنوم بدلول'
    ],
    'active' => [
        'en' => 'Active',
        'ps' => 'فعال'
    ],
    'inactive' => [
        'en' => 'Inactive',
        'ps' => 'غير فعال'
    ],
    'completed' => [
        'en' => 'Completed',
        'ps' => 'بشپړ شوی'
    ],
    'dropped' => [
        'en' => 'Dropped',
        'ps' => 'پرېښودل شوی'
    ],
    'cancelled' => [
        'en' => 'Cancelled',
        'ps' => 'لغوه شوی'
    ],
    'action' => [
        'en' => 'Action',
        'ps' => 'کړنه'
    ],
    'actions' => [
        'en' => 'Actions',
        'ps' => 'کړنې'
    ],
    'add_new' => [
        'en' => 'Add New',
        'ps' => 'نوی اضافه کړئ'
    ],
    'edit' => [
        'en' => 'Edit',
        'ps' => 'سمول'
    ],
    'delete' => [
        'en' => 'Delete',
        'ps' => 'ړنګول'
    ],
    'view' => [
        'en' => 'View',
        'ps' => 'لیدل'
    ],
    'search' => [
        'en' => 'Search',
        'ps' => 'پلټنه'
    ],
    'filter' => [
        'en' => 'Filter',
        'ps' => 'فلټر'
    ],
    'reset' => [
        'en' => 'Reset',
        'ps' => 'بیا تنظیمول'
    ],
    'save' => [
        'en' => 'Save',
        'ps' => 'خوندي کول'
    ],
    'cancel' => [
        'en' => 'Cancel',
        'ps' => 'لغوه کول'
    ],
    'print' => [
        'en' => 'Print',
        'ps' => 'چاپول'
    ],
    'unpaid' => [
        'en' => 'Unpaid',
        'ps' => 'ناسم خلاص شوی / نا تادیه شوی'
    ],
    'partial' => [
        'en' => 'Partially Paid',
        'ps' => 'بشپړ نه تادیه شوی'
    ],
    'paid' => [
        'en' => 'Paid',
        'ps' => 'تادیه شوی'
    ],
    'status' => [
        'en' => 'Status',
        'ps' => 'حالت'
    ],
    'remarks' => [
        'en' => 'Remarks',
        'ps' => 'یادونې'
    ],
    'notes' => [
        'en' => 'Notes',
        'ps' => 'نوټونه'
    ],
    'welcome' => [
        'en' => 'Welcome',
        'ps' => 'ښه راغلاست'
    ],
    'no_records' => [
        'en' => 'No records found.',
        'ps' => 'هیڅ ریکارډ ونه موندل شو.'
    ],

    // Login Page
    'username' => [
        'en' => 'Username',
        'ps' => 'کارن نوم'
    ],
    'password' => [
        'en' => 'Password',
        'ps' => 'پټنوم'
    ],
    'sign_in' => [
        'en' => 'Sign In',
        'ps' => 'ننوتل'
    ],
    'login_title' => [
        'en' => 'Educational Center Management System',
        'ps' => 'د ښوونیز مرکز د مدیریت سیسټم'
    ],
    'invalid_login' => [
        'en' => 'Invalid username or password.',
        'ps' => 'غلط کارن نوم یا پټنوم.'
    ],
    'account_inactive' => [
        'en' => 'Your account is inactive. Please contact the administrator.',
        'ps' => 'ستاسو حساب غیر فعال دی. مهرباني وکړئ د مدیر سره اړیکه ونیسئ.'
    ],

    // Attendance
    'present' => [
        'en' => 'Present',
        'ps' => 'حاضر'
    ],
    'absent' => [
        'en' => 'Absent',
        'ps' => 'غیر حاضر'
    ],
    'late' => [
        'en' => 'Late',
        'ps' => 'ناوخته'
    ],
    'excused' => [
        'en' => 'Excused',
        'ps' => 'رخصت'
    ],

    // Assessments / Marks
    'quiz' => [
        'en' => 'Quiz',
        'ps' => 'کویز'
    ],
    'exam' => [
        'en' => 'Exam',
        'ps' => 'امتحان'
    ],
    'percentage' => [
        'en' => 'Percentage',
        'ps' => 'سلنه'
    ],
    'grade' => [
        'en' => 'Grade',
        'ps' => 'درجه'
    ],
    'rank' => [
        'en' => 'Rank',
        'ps' => 'رتبه'
    ],

    // Sidebar & Navigation Titles
    'academic_mgmt' => [
        'en' => 'Academic Management',
        'ps' => 'اکاډمیک مدیریت'
    ],
    'financial_mgmt' => [
        'en' => 'Financial Management',
        'ps' => 'مالي مدیریت'
    ],
    'system_mgmt' => [
        'en' => 'System Management',
        'ps' => 'د سیسټم مدیریت'
    ],

    // Buttons & Operations
    'add_student' => [
        'en' => 'Add Student',
        'ps' => 'زده کوونکی اضافه کړئ'
    ],
    'add_teacher' => [
        'en' => 'Add Teacher',
        'ps' => 'ښوونکی اضافه کړئ'
    ],
    'add_employee' => [
        'en' => 'Add Employee',
        'ps' => 'نوی کارمند اضافه کړئ'
    ],
    'add_department' => [
        'en' => 'Add Department',
        'ps' => 'نوی څانګه اضافه کړه'
    ],
    'add_course' => [
        'en' => 'Add Course',
        'ps' => 'نوی کورس اضافه کړئ'
    ],
    'add_class' => [
        'en' => 'Add Class',
        'ps' => 'نوی ټولګی اضافه کړئ'
    ],
    'new_enrollment' => [
        'en' => 'New Enrollment',
        'ps' => 'نوی نوم لیکنه'
    ],
    'record_payment' => [
        'en' => 'Record Payment',
        'ps' => 'تادیه ثبت کړئ'
    ],
    'take_attendance' => [
        'en' => 'Take Attendance',
        'ps' => 'حاضري اخیستل'
    ],
    'create_assessment' => [
        'en' => 'Create Assessment',
        'ps' => 'ارزونه جوړه کړئ'
    ],
    'record_expense' => [
        'en' => 'Record Expense',
        'ps' => 'لګښت ثبت کړئ'
    ],
    'view_all' => [
        'en' => 'View All',
        'ps' => 'ټول ښودل'
    ],
    'delete_confirm' => [
        'en' => 'Are you sure you want to delete this record?',
        'ps' => 'ایا تاسو واقعیا غواړئ دا ریکارډ ړنګ کړئ؟'
    ],
    'delete_warning' => [
        'en' => 'This record has historical relations and cannot be safely deleted. It is recommended to deactivate or drop instead.',
        'ps' => 'دا ریکارډ تاریخي اړیکې لري او په خوندي ډول نشي ړنګیدلی. د دې پرځای د غیر فعالولو سپارښتنه کیږي.'
    ],

    // Forms / Inputs
    'name' => [
        'en' => 'Name',
        'ps' => 'نوم'
    ],
    'description' => [
        'en' => 'Description',
        'ps' => 'تفصیل'
    ],
    'duration' => [
        'en' => 'Duration',
        'ps' => 'موده'
    ],
    'fee' => [
        'en' => 'Fee',
        'ps' => 'فیس'
    ],
    'room' => [
        'en' => 'Room',
        'ps' => 'ټولګی / خونه'
    ],
    'start_date' => [
        'en' => 'Start Date',
        'ps' => 'د پیل نیټه'
    ],
    'end_date' => [
        'en' => 'End Date',
        'ps' => 'د پای نیټه'
    ],
    'days' => [
        'en' => 'Days',
        'ps' => 'ورځې'
    ],
    'time' => [
        'en' => 'Time',
        'ps' => 'وخت'
    ],
    'teacher' => [
        'en' => 'Teacher',
        'ps' => 'ښوونکی'
    ],
    'course' => [
        'en' => 'Course',
        'ps' => 'کورس'
    ],
    'department' => [
        'en' => 'Department',
        'ps' => 'څانګه'
    ],
    'father_name' => [
        'en' => 'Father\'s Name',
        'ps' => 'د پلار نوم'
    ],
    'gender' => [
        'en' => 'Gender',
        'ps' => 'جنسیت'
    ],
    'date_of_birth' => [
        'en' => 'Date of Birth',
        'ps' => 'د زیږون نیټه'
    ],
    'phone' => [
        'en' => 'Phone',
        'ps' => 'تلیفون'
    ],
    'address' => [
        'en' => 'Address',
        'ps' => 'پته'
    ],
    'qualification' => [
        'en' => 'Qualification',
        'ps' => 'تحصیلي کچه'
    ],
    'specialization' => [
        'en' => 'Specialization',
        'ps' => 'تخصص'
    ],
    'joining_date' => [
        'en' => 'Joining Date',
        'ps' => 'د دندې د پیل نیټه'
    ],
    'salary' => [
        'en' => 'Salary',
        'ps' => 'معاش'
    ],
    'photo' => [
        'en' => 'Photo',
        'ps' => 'عکس'
    ],
    'guardian_name' => [
        'en' => 'Guardian\'s Name',
        'ps' => 'د سرپرست نوم'
    ],
    'guardian_phone' => [
        'en' => 'Guardian\'s Phone',
        'ps' => 'د سرپرست تلیفون'
    ],
    'registration_date' => [
        'en' => 'Registration Date',
        'ps' => 'د ثبت نیټه'
    ],
    'position' => [
        'en' => 'Position',
        'ps' => 'بست / دنده'
    ],
    'original_fee' => [
        'en' => 'Original Fee',
        'ps' => 'اصلي فیس'
    ],
    'discount' => [
        'en' => 'Discount',
        'ps' => 'تخفیف'
    ],
    'net_fee' => [
        'en' => 'Net Fee',
        'ps' => 'خالص فیس'
    ],
    'payment_method' => [
        'en' => 'Payment Method',
        'ps' => 'د تادیې طریقه'
    ],
    'amount' => [
        'en' => 'Amount',
        'ps' => 'مقدار'
    ],
    'payment_date' => [
        'en' => 'Payment Date',
        'ps' => 'د تادیې نیټه'
    ],
    'receipt_number' => [
        'en' => 'Receipt Number',
        'ps' => 'د رسید شمیره'
    ],
    'total_paid' => [
        'en' => 'Total Paid',
        'ps' => 'ټول تادیه شوي'
    ],
    'remaining_balance' => [
        'en' => 'Remaining Balance',
        'ps' => 'پاتې پیسې / بیلانس'
    ],
    'paid_by' => [
        'en' => 'Paid By',
        'ps' => 'تادیه کوونکی'
    ],
    'received_by' => [
        'en' => 'Received By',
        'ps' => 'ترلاسه کوونکی'
    ],
    'opening_balance' => [
        'en' => 'Opening Balance',
        'ps' => 'لومړنی بیلانس'
    ],

    // Messages / Alerts
    'success_save' => [
        'en' => 'Record successfully saved.',
        'ps' => 'ریکارډ په بریالیتوب سره خوندي شو.'
    ],
    'success_update' => [
        'en' => 'Record successfully updated.',
        'ps' => 'ریکارډ په بریالیتوب سره نوی شو.'
    ],
    'success_delete' => [
        'en' => 'Record successfully deleted.',
        'ps' => 'ریکارډ په بریالیتوب سره ړنګ شو.'
    ],
    'error_save' => [
        'en' => 'An error occurred while saving the record.',
        'ps' => 'د ریکارډ د خوندي کولو پرمهال تېروتنه رامنځته شوه.'
    ],
    'duplicate_record' => [
        'en' => 'A duplicate record already exists.',
        'ps' => 'یو ورته ریکارډ دمخه شتون لري.'
    ],
    'invalid_input' => [
        'en' => 'Please correct the invalid fields and try again.',
        'ps' => 'مهرباني وکړئ غلط بکسونه سم کړئ او بیا هڅه وکړئ.'
    ],
    'access_denied' => [
        'en' => 'Access Denied: You do not have permission to view this page.',
        'ps' => 'لاسرسی رد شو: تاسو د دې پاڼې د لیدلو اجازه نه لرئ.'
    ],
    'not_found' => [
        'en' => 'Page or record not found.',
        'ps' => 'پاڼه یا ریکارډ ونه موندل شو.'
    ],
    'overpayment_error' => [
        'en' => 'Payment cannot exceed the remaining balance.',
        'ps' => 'تادیه نشي کولی د پاتې بیلانس څخه زیاته شي.'
    ],
    'discount_error' => [
        'en' => 'Discount cannot exceed the original fee.',
        'ps' => 'تخفیف نشي کولی د اصلي فیس څخه زیات شي.'
    ],
];

// 3. Translation Helper Function
if (!function_exists('__')) {
    function __($key) {
        global $TRANSLATIONS, $current_lang;
        if (isset($TRANSLATIONS[$key][$current_lang])) {
            return htmlspecialchars($TRANSLATIONS[$key][$current_lang], ENT_QUOTES, 'UTF-8');
        }
        return htmlspecialchars($key, ENT_QUOTES, 'UTF-8');
    }
}
