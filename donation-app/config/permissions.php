<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Staff permission matrix — docs/srs.md §3.1
|--------------------------------------------------------------------------
| Single source of truth for who can do what. RolesAndPermissionsSeeder turns
| this into spatie/laravel-permission roles + permissions named "{area}.{ability}"
| (e.g. "donors.update"). Policies check those names. Change access here, in
| code, and re-run the seeder — not by clicking in the admin panel.
|
| Levels: F = full · C = view/create/update · CE = C + export · A = view/approve · V = view · VE = view + export · - = none
| super_admin bypasses every check (Gate::before), its column is informational.
*/

return [

    'abilities' => ['view_any', 'view', 'create', 'update', 'delete', 'approve', 'export'],

    'levels' => [
        'F' => ['view_any', 'view', 'create', 'update', 'delete', 'approve', 'export'],
        'C' => ['view_any', 'view', 'create', 'update'],
        'CE' => ['view_any', 'view', 'create', 'update', 'export'],
        'A' => ['view_any', 'view', 'approve'],
        'V' => ['view_any', 'view'],
        'VE' => ['view_any', 'view', 'export'],
        '-' => [],
    ],

    'roles' => ['super_admin', 'manager', 'finance', 'campaign_manager', 'field_officer', 'trustee', 'auditor'],

    // area => [super_admin, manager, finance, campaign_manager, field_officer, trustee, auditor]
    'matrix' => [
        'users' => ['F', 'V', '-', '-', '-', '-', 'V'], // users, roles & settings
        'donors' => ['F', 'C', 'C', 'V', '-', 'V', 'V'],
        'funds' => ['F', 'C', 'C', 'C', '-', 'V', 'V'], // funds (Finance manages them)
        'campaigns' => ['F', 'C', 'V', 'C', '-', 'V', 'V'], // campaigns & progress updates
        'donations' => ['F', 'V', 'CE', 'V', '-', 'V', 'V'], // donations & payments (Finance may export)
        'proof_verification' => ['F', '-', 'A', '-', '-', '-', 'V'],
        'receipts' => ['F', 'V', 'C', '-', '-', '-', 'V'], // receipts & certificates
        'beneficiaries' => ['F', 'C', 'V', '-', 'C', 'V', 'V'], // beneficiaries & applications
        'disbursements' => ['F', 'A', 'C', '-', 'C', 'A', 'V'],
        'projects' => ['F', 'C', 'V', 'C', 'V', 'V', 'V'], // projects & milestones (Week 10); spend comes from disbursements
        'qurbani' => ['F', 'C', 'C', 'C', 'C', 'V', 'V'], // qurbani & inventory
        'ledger' => ['F', 'V', 'C', '-', '-', 'V', 'V'], // ledger & reconciliation
        'reports' => ['F', 'VE', 'VE', 'V', 'V', 'VE', 'VE'], // reports & dashboard (Week 11: managers, finance, trustees, auditors export)
        'cms' => ['F', 'C', '-', 'C', '-', '-', '-'],
        'audit_log' => ['V', 'V', '-', '-', '-', 'V', 'V'],
        'blood' => ['F', 'C', '-', '-', 'V', '-', '-'], // blood donor register — health data, a few roles only
    ],

];
