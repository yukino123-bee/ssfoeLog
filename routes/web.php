<?php
/**
 * Route Definitions
 */

return [
    '/' => ['handler' => 'RequestController@landing', 'middleware' => []],
    '/login' => ['handler' => 'AuthController@login', 'middleware' => ['rate_limit', 'csrf']],
    '/login/mfa' => ['handler' => 'AuthController@mfa', 'middleware' => ['rate_limit', 'csrf']],
    '/logout' => ['handler' => 'AuthController@logout', 'middleware' => ['csrf']],

    // Admin routes
    '/admin/dashboard' => ['handler' => 'AdminController@dashboard', 'middleware' => ['admin_only']],
    '/admin/requests' => ['handler' => 'AdminController@requests', 'middleware' => ['admin_only']],
    '/admin/requests/view' => ['handler' => 'AdminController@viewRequest', 'middleware' => ['admin_only']],
    '/admin/requests/update' => ['handler' => 'AdminController@updateStatus', 'middleware' => ['admin_only', 'csrf']],
    '/admin/requests/pdf-builder' => ['handler' => 'AdminController@pdfBuilder', 'middleware' => ['admin_only']],
    '/admin/requests/export-residents-pdf' => ['handler' => 'AdminController@exportResidentsPdf', 'middleware' => ['admin_only', 'csrf']],
    '/admin/programs' => ['handler' => 'AdminController@programs', 'middleware' => ['admin_only']],
    '/admin/programs/create' => ['handler' => 'AdminController@createProgram', 'middleware' => ['admin_only', 'csrf']],
    '/admin/programs/edit' => ['handler' => 'AdminController@editProgram', 'middleware' => ['admin_only']],
    '/admin/programs/update' => ['handler' => 'AdminController@updateProgram', 'middleware' => ['admin_only', 'csrf']],
    '/admin/programs/delete' => ['handler' => 'AdminController@deleteProgram', 'middleware' => ['admin_only', 'csrf']],
    '/admin/system-status' => ['handler' => 'AdminController@systemStatus', 'middleware' => ['admin_only', 'csrf']],
    '/admin/reports' => ['handler' => 'AdminController@reports', 'middleware' => ['admin_only']],
    '/admin/reports/export' => ['handler' => 'AdminController@exportReport', 'middleware' => ['admin_only']],
    '/admin/export/csv' => ['handler' => 'AdminController@exportCSV', 'middleware' => ['admin_only']],
    '/admin/export/logs' => ['handler' => 'AdminController@exportLogsCSV', 'middleware' => ['admin_only']],
    '/admin/profile' => ['handler' => 'AdminController@profile', 'middleware' => ['admin_only']],
    '/admin/profile/update' => ['handler' => 'AdminController@updateProfile', 'middleware' => ['admin_only', 'csrf']],

    // Account security (two-step sign-in)
    '/admin/security' => ['handler' => 'SecurityController@index', 'middleware' => ['admin_only', 'csrf']],

    // Database backup & recovery
    '/admin/backups' => ['handler' => 'AdminController@backups', 'middleware' => ['admin_only']],
    '/admin/backups/create' => ['handler' => 'AdminController@createBackup', 'middleware' => ['admin_only', 'csrf']],
    '/admin/backups/download' => ['handler' => 'AdminController@downloadBackup', 'middleware' => ['admin_only']],
    '/admin/backups/delete' => ['handler' => 'AdminController@deleteBackup', 'middleware' => ['admin_only', 'csrf']],
    '/admin/backups/restore' => ['handler' => 'AdminController@restoreBackup', 'middleware' => ['admin_only', 'csrf']],
    '/admin/backups/upload' => ['handler' => 'AdminController@uploadBackup', 'middleware' => ['admin_only', 'csrf']],

    // Announcements
    '/admin/announcements' => ['handler' => 'AdminController@announcements', 'middleware' => ['admin_only']],
    '/admin/announcements/edit' => ['handler' => 'AdminController@editAnnouncement', 'middleware' => ['admin_only']],
    '/admin/announcements/update' => ['handler' => 'AdminController@updateAnnouncement', 'middleware' => ['admin_only', 'csrf']],
    '/admin/announcements/delete' => ['handler' => 'AdminController@announcements', 'middleware' => ['admin_only', 'csrf']],

    // Notifications
    '/admin/notifications' => ['handler' => 'AdminController@notifications', 'middleware' => ['admin_only', 'csrf']],
    '/admin/notifications/ajax' => ['handler' => 'AdminController@notificationsAjax', 'middleware' => ['admin_only']],
    '/admin/notifications/read' => ['handler' => 'AdminController@markNotificationRead', 'middleware' => ['admin_only', 'csrf']],

    // Inquiries / Inbox
    '/admin/inquiries' => ['handler' => 'AdminController@inquiries', 'middleware' => ['admin_only', 'csrf']],
    '/admin/inquiries/read' => ['handler' => 'AdminController@markInquiryRead', 'middleware' => ['admin_only', 'csrf']],

    // Client routes
    '/client' => ['handler' => 'RequestController@landing', 'middleware' => []],
    '/client/verify' => ['handler' => 'RequestController@verify', 'middleware' => ['rate_limit', 'csrf']],
    '/client/verify/send' => ['handler' => 'RequestController@sendOtp', 'middleware' => ['rate_limit', 'csrf']],
    '/client/verify/reset' => ['handler' => 'RequestController@resetOtp', 'middleware' => ['csrf']],
    '/client/track' => ['handler' => 'RequestController@track', 'middleware' => ['rate_limit', 'csrf']],
    '/client/details' => ['handler' => 'RequestController@viewDetails', 'middleware' => ['rate_limit', 'csrf']],
    '/client/submit' => ['handler' => 'RequestController@submit', 'middleware' => ['rate_limit', 'csrf']],
    '/client/contact' => ['handler' => 'RequestController@contact', 'middleware' => []],
    '/client/contact/submit' => ['handler' => 'RequestController@submitContact', 'middleware' => ['rate_limit', 'csrf']],
    '/client/educational' => ['handler' => 'RequestController@educational', 'middleware' => []],
    '/client/medical' => ['handler' => 'RequestController@medical', 'middleware' => []],
    '/client/burial' => ['handler' => 'RequestController@burial', 'middleware' => []],
    '/client/employment' => ['handler' => 'RequestController@employment', 'middleware' => []],
    '/client/transportation' => ['handler' => 'RequestController@transportation', 'middleware' => []],
    '/client/proof' => ['handler' => 'RequestController@proof', 'middleware' => []],
    '/client/application-pdf' => ['handler' => 'RequestController@applicationPdf', 'middleware' => ['rate_limit']],
    '/client/document' => ['handler' => 'RequestController@document', 'middleware' => ['rate_limit']],
    '/client/announcements/ajax' => ['handler' => 'RequestController@announcementsAjax', 'middleware' => []],
];
