<?php

return [
    'groups' => [
        'dashboard' => [
            'description' => 'Access to administrative overview metrics and activity.',
            'permissions' => [
                'view dashboard' => ['description' => 'View the administration dashboard.', 'scope' => 'read'],
            ],
        ],
        'users' => [
            'description' => 'Manage administrator and developer accounts.',
            'permissions' => [
                'manage users' => ['description' => 'Create, edit, suspend, and delete users.', 'scope' => 'critical'],
            ],
        ],
        'roles' => [
            'description' => 'Control roles and access permissions.',
            'permissions' => [
                'manage roles' => ['description' => 'Create roles and assign permissions.', 'scope' => 'critical'],
            ],
        ],
        'audit logs' => [
            'description' => 'Review changes made across the administration area.',
            'permissions' => [
                'view audit logs' => ['description' => 'View the audit history.', 'scope' => 'sensitive'],
            ],
        ],
    ],

    'roles' => [
        'superadmin' => '*',
        'developer' => [
            'view dashboard',
        ],
    ],
];
