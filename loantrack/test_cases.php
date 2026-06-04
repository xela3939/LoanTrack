<?php
session_start();
require_once __DIR__ . '/includes/db.php';
$pageTitle = 'Test Plan';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header page-header-row">
    <div>
        <h1 class="page-title">&#128203; LoanTrack &mdash; Test Plan</h1>
        <p class="page-subtitle">Collaborative Development &mdash; NCG Digital Technologies</p>
    </div>
</div>

<!-- Credentials -->
<div class="card" style="margin-bottom:24px;">
    <div class="card-title">&#128274; Credentials</div>
    <div style="font-family:var(--mono);font-size:13px;line-height:2.2;color:var(--text2)">
        <div><strong style="color:var(--text)">Admin:</strong> &nbsp; admin@ncg.ac.uk &nbsp;/&nbsp; Admin123</div>
        <div><strong style="color:var(--text)">Staff:</strong> &nbsp;&nbsp; alice@ncg.ac.uk &nbsp;/&nbsp; Staff123</div>
        <div><strong style="color:var(--text)">Staff:</strong> &nbsp;&nbsp; bob@ncg.ac.uk &nbsp;/&nbsp; Staff123</div>
        <div><strong style="color:var(--text)">Staff:</strong> &nbsp;&nbsp; david@ncg.ac.uk &nbsp;/&nbsp; Staff123</div>
    </div>
</div>
<div class="card" style="margin-bottom:24px;">
    <div class="card-title">&#127909; Demo Video</div>
    <div style="font-size:14px;color:var(--text2);line-height:1.8;">
        <a href="https://youtu.be/9XxgaUEgfSc" target="_blank" style="color:#3b82f6;text-decoration:none;">
            LoanTrack test cases video
        </a>
    </div>
</div>
<?php

$sections = [

    // ── 1. AUTHENTICATION ──────────────────────────────────
    '1. Authentication' => [
        'headers' => ['T#', 'Test Case', 'Precondition', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','14%','14%','25%','30%','12%'],
        'rows' => [
            ['T-01', 'Valid admin login',        'Admin account exists',    'Enter admin@ncg.ac.uk / admin123. Click Sign In.',                        'Redirected to admin dashboard.',                              'Y'],
            ['T-02', 'Valid staff login',         'Staff account exists',    'Enter alice@ncg.ac.uk / Alex12345. Click Sign In.',                       'Redirected to staff dashboard.',                              ''],
            ['T-03', 'Invalid password',          'Any account exists',      'Enter correct email, wrong password. Click Sign In.',                     "Error: 'Invalid email or password.'",                         ''],
            ['T-04', 'Empty fields',              'Login page open',         'Leave both fields empty. Click Sign In.',                                 'Browser validation prevents submission.',                     ''],
            ['T-05', 'Session protection',        'Not logged in',           'Navigate directly to admin/dashboard.php.',                               'Redirected to login page.',                                   ''],
            ['T-06', 'Role protection',           'Logged in as staff',      'Navigate directly to admin/approvals.php.',                               'Redirected to login page.',                                   ''],
            ['T-07', 'Logout',                    'Logged in as any user',   'Click logout button.',                                                    'Session destroyed. Redirected to login.',                     ''],
            ['T-08', 'Forced password change',    'Admin resets a staff password', 'Staff logs in with temp password.',                                 'Redirected to change_password.php before dashboard.',         ''],
        ],
    ],

    // ── 2. PASSWORD SECURITY ───────────────────────────────
    '2. Password Security' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-09', 'Password too short',               'Set a new password: "Abc1"',                            'Error: must be at least 8 characters.',                ''],
            ['T-10', 'Missing uppercase',                "Set new password: 'abcdef123'",                         'Error: must contain uppercase letter.',                ''],
            ['T-11', 'Missing lowercase',                "Set new password: 'ABCDEF123'",                         'Error: must contain lowercase letter.',                ''],
            ['T-12', 'Missing number',                   "Set new password: 'Abcdefgh'",                          'Error: must contain a number.',                        ''],
            ['T-13', 'Valid strong password',            "Set new password: 'Secure1Pass'",                       'Password accepted. User redirected to dashboard.',      ''],
            ['T-14', 'Passwords do not match',           'Enter different values in new/confirm fields',          "Error: 'Passwords do not match.'",                     ''],
            ['T-15', 'Wrong current password on profile','Staff profile: enter incorrect current password',       "Error: 'Current password is incorrect.'",              ''],
            ['T-16', 'Strength-bar display',             'Type password',                                         'Strength bar: Weak &gt; Fair &gt; Good &gt; Strong',   ''],
        ],
    ],

    // ── 3. EQUIPMENT MANAGEMENT ───────────────────────────
    '3. Equipment Management' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-17', 'Add new equipment',    'Admin: Equipment &gt; + Add Equipment. Fill all fields. Submit.',  'Equipment appears in table with correct details.',              ''],
            ['T-18', 'Edit equipment',       'Click Edit on any row. Change name. Save.',                        'Changes reflected in table.',                                   ''],
            ['T-19', 'Delete equipment',     'Click Delete. Confirm dialog.',                                    'Equipment removed from table.',                                 ''],
            ['T-20', 'Search by keyword',    "Type 'laptop' in search box.",                                     'Only laptop items shown (live, no page reload).',               ''],
            ['T-21', 'Filter by category',  "Select 'Projector' from dropdown.",                                 'Only projectors shown.',                                        ''],
            ['T-22', 'Filter by status',    "Select 'Available' from status dropdown.",                          'Only available items shown.',                                   ''],
        ],
    ],

    // ── 4. BOOKING ────────────────────────────────────────
    '4. Booking' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-23', 'Book available item',             'Staff: Browse Equipment &gt; Request Booking on available item. Set date, duration=1. Submit.',  'Booking created. Equipment &gt; Pending Approval.',                            ''],
            ['T-24', 'Book for 14 days (max)',          'Set duration=14. Submit.',                                                                       'Booking accepted. End date = start + 13 days.',                               ''],
            ['T-25', 'Duration = 0 (invalid)',          'Set duration=0. Submit.',                                                                        'Validation error: minimum 1 day.',                                            ''],
            ['T-26', 'Duration &gt; 14 (invalid)',      'Set duration=15. Submit.',                                                                       'Validation error: maximum 14 days.',                                          ''],
            ['T-27', 'Past start date',                 'Set start date to yesterday. Submit.',                                                           'Validation error: cannot be in the past.',                                    ''],
            ['T-28', 'Future booking on booked item',   "Find Booked item. Click 'Book from [date]'.",                                                    'Booking form opens with min date = next available date.',                      ''],
            ['T-29', 'End date auto-calculated',        'Set start date and duration on booking form.',                                                   'End date display updates automatically without page reload.',                  ''],
            ['T-30', 'Cancel pending booking',          'My Bookings &rarr; Cancel on Pending booking. Confirm.',                                        'Booking &rarr; Cancelled. Equipment &rarr; Available.',                       ''],
            ['T-31', 'Cancel approved booking',         'My Bookings &rarr; Cancel on Approved booking. Confirm.',                                       'Booking &rarr; Cancelled. Equipment &rarr; Available.',                       ''],
        ],
    ],

    // ── 5. ADMIN APPROVAL AND COLLECTION ─────────────────
    '5. Admin Approval and Collection' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-32', 'Approve booking',              'Approvals &gt; Approve on Pending. Add note. Confirm.',              'Booking &gt; Approved. Equipment &gt; Booked. Collect button appears.',    ''],
            ['T-33', 'Reject booking',               'Approvals &gt; Reject on Pending. Add reason. Confirm.',             'Booking &gt; Rejected. Equipment &gt; Available. Staff sees reason.',      ''],
            ['T-34', 'Correct barcode scan',         "Click Collect. Enter barcode '1'. Confirm.",                         'Booking &gt; Collected. Collected timestamp recorded.',                     ''],
            ['T-35', 'Wrong barcode scan',           "Click Collect. Enter barcode '999'. Confirm.",                       "Error: 'Wrong barcode'. Cannot proceed.",                                   ''],
            ['T-36', 'Search bookings',              'Type staff name in search box on Approvals page.',                   'Matching rows shown only.',                                                 ''],
            ['T-37', 'Filter by status tab',         "Click 'Rejected' tab.",                                              'Only rejected bookings shown.',                                             ''],
            ['T-38', 'Admin cancel approved booking','Approvals &gt; Cancel on Approved (not collected). Confirm.',        'Booking &gt; Cancelled. Equipment &gt; Available.',                         ''],
        ],
    ],

    // ── 6. RETURNS AND DISINFECTION ───────────────────────
    '6. Returns and Disinfection' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-39', 'Mark returned on due date',    'Returns &gt; Mark Returned. Leave date as today. Confirm.',          'Booking &gt; Returned. Equipment &gt; In Disinfection.',                           ''],
            ['T-40', 'Early return',                 'Mark Returned with date before end date.',                           'actual_return_date saved. Equipment &gt; In Disinfection. Next available date = actual + 1 day.', ''],
            ['T-41', 'Mark cleaned',                 'Returns &gt; Mark Cleaned on In Disinfection item.',                 'Equipment &gt; Available. Item no longer in Returns list.',                        ''],
            ['T-42', 'Overdue item highlighted',     'View Returns page with overdue item.',                               'Row highlighted in red. Days overdue shown.',                                       ''],
            ['T-43', 'Cannot return uncollected item','Navigate to returns &mdash; uncollected items must not appear.',    'Only Collected booking items appear on Returns page.',                             ''],
        ],
    ],

    // ── 7. NOTIFICATIONS ──────────────────────────────────
    '7. Notifications' => [
        'headers' => ['T#', 'Test Case', 'Steps', 'Expected Result', 'Pass/Fail'],
        'widths'  => ['5%','18%','30%','35%','12%'],
        'rows' => [
            ['T-44', 'Approval notification',               'Admin approves the booking. Staff logs in.',            "Staff sees 'Your booking has been approved' notification.",              ''],
            ['T-45', 'Rejection notification',              'Admin rejects a booking. Staff logs in.',               "Staff sees 'Your booking was rejected' with reason.",                    ''],
            ['T-46', 'Due soon notification',               'Staff has item due in 2 days.',                         'Staff sees reminder notification on login.',                            ''],
            ['T-47', 'Overdue notification',                'Staff has item past due date.',                         'Staff sees OVERDUE notification on login.',                             ''],
            ['T-48', 'Admin overdue notification',          'Items overdue exist in system.',                        'Admin sees overdue notification in bell.',                              ''],
            ['T-49', 'Mark single notification read',       'Click tick (&#10003;) on a notification.',              'Notification moved to read section.',                                   ''],
            ['T-50', 'Mark all read',                       'Click Mark All Read.',                                  'All notifications marked read. Badge count = 0.',                      ''],
            ['T-51', 'Clear read notifications',            'Click Clear Read. Confirm.',                            'All read notifications deleted.',                                       ''],
            ['T-52', 'No duplicate notifications same day', 'Load notifications page multiple times.',               'No duplicate notifications created for same event on same day.',        ''],
            ['T-53', 'Go to link',                          "Click 'My Bookings &gt;' on a staff notification.",     'Navigates to My Bookings page.',                                        ''],
        ],
    ],
];

foreach ($sections as $title => $section):
    $hasPrecon = count($section['headers']) === 6;
?>

<div class="card" style="margin-bottom:24px;">
    <div class="card-title">&#128203; <?= htmlspecialchars($title) ?></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php foreach ($section['headers'] as $i => $h): ?>
                        <th style="width:<?= $section['widths'][$i] ?>"><?= htmlspecialchars($h) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($section['rows'] as $row): ?>
                <tr>
                    <?php foreach ($row as $i => $cell): ?>
                        <td style="<?= ($i === count($row) - 1) ? 'text-align:center' : '' ?>">
                            <?php if ($i === count($row) - 1): ?>
                                <?php if ($cell === 'Y'): ?>
                                    <span style="color:var(--green);font-weight:700">&#10003; Pass</span>
                                <?php elseif ($cell === 'N'): ?>
                                    <span style="color:var(--red);font-weight:700">&#10007; Fail</span>
                                <?php else: ?>
                                    <select style="padding:3px 8px;font-size:12px;width:auto;border-radius:4px">
                                        <option value="">&#8212; Mark &#8212;</option>
                                        <option value="pass">&#10003; Pass</option>
                                        <option value="fail">&#10007; Fail</option>
                                        <option value="skip">&#8854; Skip</option>
                                    </select>
                                <?php endif; ?>
                            <?php else: ?>
                                <?= $cell ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endforeach; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
