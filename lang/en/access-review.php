<?php

return [

    'title' => 'Access review :period: :app',

    'summary' => '{0} No users have access through the roles in this review.|{1} :count user has access. Review the access of this user.|[2,*] :count users have access. Review the access of each user.',

    'partial' => 'This review has only the roles that you review.',

    'steps' => [
        'needed' => 'Does the person still need access? Look for people who left or changed jobs.',
        'correct' => 'Is each role correct? Give the lowest access that the person needs.',
        'remove' => 'Remove the access that is not correct.',
        'record' => 'Write each decision in the attached file. Keep the file as a record of the review.',
    ],

    'action' => 'Manage users',

    'heading' => ':name (:count)',
    'no_users' => 'No users have this role.',
    'more_users' => 'and :count more. The attached file has all the users.',

    'direct_permissions' => 'Permissions given directly to a user',

    'unknown_roles' => 'These roles are in the configuration, but they do not exist: :roles. Correct the configuration.',
    'hidden_users' => '{1} :count more user has access, but is not in this review. The user is deleted or left out, for example because the user is inactive. Make sure that the user cannot sign in.|[2,*] :count more users have access, but are not in this review. The users are deleted or left out, for example because they are inactive. Make sure that they cannot sign in.',
    'excluded_roles' => 'This review does not include these roles: :roles.',

    'footer' => 'Sent from :app (:environment) on :date.',

    'columns' => [
        'type' => 'Type',
        'access' => 'Access',
        'user' => 'User',
        'user_id' => 'User ID',
        'name' => 'Name',
        'email' => 'E-mail',
        'permissions' => 'Permissions',
        'decision' => 'Decision',
        'comment' => 'Comment',
    ],

    'types' => [
        'role' => 'Role',
        'permission' => 'Permission',
    ],

    'command' => [
        'full_review' => 'Full review',
        'sent' => '{1} Sent ":title" with :count user.|[0,*] Sent ":title" with :count users.',
        'not_sent' => '{1} Did not send ":title" with :count user.|[0,*] Did not send ":title" with :count users.',
    ],

    'yes' => 'Yes',
    'no' => 'No',

];
