<?php

return [

    'saved_successfully' => 'Saved successfully',
    'updated_successfully' => 'Updated successfully',
    'deleted_successfully' => 'Deleted successfully',
    'error_occurred' => 'An error occurred, please try again',
    'no_permission' => 'You do not have permission to perform this action',
    'confirm_delete' => 'Are you sure you want to delete this record?',
    'confirm_action' => 'Are you sure you want to proceed?',
    'action_cannot_be_undone' => 'This action cannot be undone',

    'welcome_message' => 'Welcome to your panel',
    'trial_ending_soon' => 'Your trial period is ending soon',
    'subscription_expired' => 'Your subscription has expired',
    'payment_failed' => 'Payment could not be processed',
    'payment_successful' => 'Payment processed successfully',
    'limit_reached' => 'You have reached the limit of your current plan',
    'upgrade_plan_suggestion' => 'Consider upgrading your plan to continue',

    'invitation_sent' => 'Invitation sent successfully',
    'user_added' => 'User added to the company',
    'user_removed' => 'User removed from the company',
    'role_assigned' => 'Role assigned successfully',

    'empty_state_title' => 'No records yet',
    'empty_state_description' => 'When you add information, it will appear here',
    'empty_value' => 'Not recorded',

    'cannot_delete_title' => 'Cannot be deleted',
    'restrict_delete_body' => ":entity ':name' has associated records or dependencies.",
    'cannot_delete_active_subscription' => "Cannot delete subscription ':name' because it is currently active.",

    'attendance_marks' => [
        'on_time'     => 'On-time arrival',
        'late'        => 'Late arrival',
        'absent'      => 'Absence',
        'break_start' => 'Break start',
        'break_end'   => 'Break end',
        'check_out'   => 'Check-out',
    ],

    'attendance_widget' => [
        'heading'  => 'Today\'s Attendance History',
        'employee' => 'Employee',
        'mark'     => 'Mark',
        'time'     => 'Time',
        'search'   => 'Search by name or code...',
        'empty'    => 'No attendance records today.',
    ],
    'relative_time' => [
        'seconds_ago' => ':count second ago|:count seconds ago',
        'minutes_ago' => ':count minute ago|:count minutes ago',
        'hours_minutes_ago' => ':hours h :minutes m ago',
    ],
    'welcome' => [
        'greeting'      => 'Welcome',
        'logout'        => 'Sign out',
        'confirm_title' => 'Sign out?',
        'confirm_text'  => 'Your current session will be closed.',
        'cancel'        => 'Cancel',
    ],
    'logout_modal' => [
        'heading'     => 'Log out',
        'description' => 'Are you sure you want to log out?',
        'cancel'      => 'Cancel',
        'confirm'     => 'Log out',
    ],
];
