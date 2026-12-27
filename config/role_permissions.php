<?php

/*
| How permissions are presented in the role editor and viewer. The texts are translated when shown.
| 'requires' lists what is granted along with a permission. A new permission belongs in a group here.
*/

return [

    'groups' => [
        'find' => [
            'label' => 'Finding and using test data',
            'permissions' => [
                'dataobject.search' => [
                    'label' => 'Search data',
                    'description' => 'Find objects. Masked values stay hidden.',
                ],
                'dataobject.claim' => [
                    'label' => 'Claim an object',
                    'description' => 'Reserve an object and see its values.',
                ],
                'dataobject.bulk_claim' => [
                    'label' => 'Claim several at once',
                    'description' => 'Claim all ticked objects in one go.',
                    'requires' => ['dataobject.claim', 'dataobject.read'],
                ],
                'dataobject.view_values' => [
                    'label' => 'See all values without claiming',
                    'description' => 'Show masked values on object pages and in the API.',
                    'requires' => ['dataobject.read'],
                    'sensitive' => true,
                ],
            ],
        ],
        'objects' => [
            'label' => 'Managing test data',
            'permissions' => [
                'dataobject.read' => [
                    'label' => 'Browse objects',
                    'description' => 'Open object lists and details.',
                ],
                'dataobject.create' => [
                    'label' => 'Add and import objects',
                    'description' => 'Create objects and import CSV files.',
                    'requires' => ['dataobject.read'],
                ],
                'dataobject.update' => [
                    'label' => 'Edit objects',
                    'description' => 'Change the values of objects.',
                    'requires' => ['dataobject.read'],
                    'hint' => 'Without “See all values without claiming”, only claimed objects can be edited.',
                ],
                'dataobject.delete' => [
                    'label' => 'Delete objects',
                    'description' => 'Remove one object at a time.',
                    'requires' => ['dataobject.read'],
                ],
                'dataobject.bulk_delete' => [
                    'label' => 'Delete several at once',
                    'description' => 'Remove all ticked objects or a whole import.',
                    'requires' => ['dataobject.read'],
                ],
            ],
        ],
        'types' => [
            'label' => 'Data types',
            'permissions' => [
                'datatype.read' => [
                    'label' => 'View data types',
                    'description' => 'See the types and their properties.',
                ],
                'datatype.create' => [
                    'label' => 'Create data types',
                    'description' => 'Add new types.',
                    'requires' => ['datatype.read'],
                ],
                'datatype.update' => [
                    'label' => 'Edit data types',
                    'description' => 'Change types and their properties.',
                    'requires' => ['datatype.read'],
                ],
                'datatype.delete' => [
                    'label' => 'Delete data types',
                    'description' => 'Remove a type with all its objects.',
                    'requires' => ['datatype.read'],
                ],
            ],
        ],
        'generators' => [
            'label' => 'Generators',
            'permissions' => [
                'generators.read' => [
                    'label' => 'View generators',
                    'description' => 'Open the generators and their history.',
                ],
                'generators.create' => [
                    'label' => 'Generate data',
                    'description' => 'Run a generator.',
                    'requires' => ['generators.read'],
                ],
                'generators.update' => [
                    'label' => 'Edit generators',
                    'description' => 'Not used by the application yet.',
                    'requires' => ['generators.read'],
                ],
                'generators.delete' => [
                    'label' => 'Delete generator history',
                    'description' => 'Remove generated results.',
                    'requires' => ['generators.read'],
                ],
            ],
        ],
        'access' => [
            'label' => 'Users and roles',
            'permissions' => [
                'user.read' => [
                    'label' => 'View users',
                    'description' => 'See the accounts and their roles.',
                ],
                'user.create' => [
                    'label' => 'Create users',
                    'description' => 'Add new accounts.',
                    'requires' => ['user.read'],
                ],
                'user.update' => [
                    'label' => 'Edit users',
                    'description' => 'Change accounts and give them roles.',
                    'requires' => ['user.read'],
                    'sensitive' => true,
                ],
                'user.delete' => [
                    'label' => 'Delete users',
                    'description' => 'Remove accounts.',
                    'requires' => ['user.read'],
                ],
                'role.read' => [
                    'label' => 'View roles',
                    'description' => 'See what each role may do.',
                ],
                'role.create' => [
                    'label' => 'Create roles',
                    'description' => 'Add roles with any permission.',
                    'requires' => ['role.read'],
                    'sensitive' => true,
                ],
                'role.update' => [
                    'label' => 'Edit roles',
                    'description' => 'Change what roles may do.',
                    'requires' => ['role.read'],
                    'sensitive' => true,
                ],
                'role.delete' => [
                    'label' => 'Delete roles',
                    'description' => 'Remove roles.',
                    'requires' => ['role.read'],
                ],
            ],
        ],
        'oversight' => [
            'label' => 'Oversight',
            'permissions' => [
                'admin.claim.read' => [
                    'label' => 'View all claims',
                    'description' => 'See who has claimed what.',
                ],
                'admin.claim.delete' => [
                    'label' => 'Release other people’s claims',
                    'description' => 'Unclaim objects held by others.',
                    'requires' => ['admin.claim.read'],
                ],
                'admin.import.read' => [
                    'label' => 'View all imports',
                    'description' => 'See the imports of every user.',
                ],
                'admin.import.manage' => [
                    'label' => 'Manage all imports',
                    'description' => 'Resume or remove other people’s imports.',
                    'requires' => ['admin.import.read'],
                ],
                'audit.read' => [
                    'label' => 'View the audit log',
                    'description' => 'See who did what, including changed values.',
                ],
            ],
        ],
    ],

    // A preset only ticks boxes in the editor; '*' stands for every permission.
    'presets' => [
        'viewer' => ['label' => 'Viewer', 'permissions' => ['datatype.read', 'dataobject.read', 'dataobject.search', 'generators.read']],
        'tester' => ['label' => 'Tester', 'permissions' => ['datatype.read', 'dataobject.read', 'dataobject.search', 'dataobject.claim', 'generators.read', 'generators.create']],
        'manager' => ['label' => 'Data manager', 'permissions' => ['datatype.read', 'dataobject.read', 'dataobject.search', 'dataobject.claim', 'generators.read', 'generators.create', 'dataobject.create', 'dataobject.update', 'dataobject.delete', 'dataobject.bulk_claim', 'dataobject.bulk_delete', 'dataobject.view_values']],
        'all' => ['label' => 'Everything', 'permissions' => '*'],
    ],

    // Named under "Cannot" on the role page when the role does not have them.
    'highlights' => ['dataobject.search', 'dataobject.claim', 'dataobject.view_values', 'dataobject.create', 'user.update', 'role.update'],

];
